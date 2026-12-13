<?php

namespace App\Http\Controllers;

use App\Services\IA\ConfigurationIa;
use App\Services\IA\ExecuteurPropositions;
use App\Services\IA\OutilsComptables;
use App\Services\IA\PiecesProposees;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Imputation des factures par lot : chaque facture lue par l'IA donne une
 * écriture de facture et, si la facture montre qu'elle est payée, une écriture
 * de règlement. Rien n'est enregistré avant la validation de l'utilisateur.
 */
class ImputationLotController extends Controller
{
    private function societe(): int
    {
        return (int) session('current_company_id', Auth::user()->company_id);
    }

    public function index()
    {
        $companyId = $this->societe();
        $exercice = OutilsComptables::exerciceCourant($companyId);

        $journaux = DB::table('code_journals')->where('company_id', $companyId)->orderBy('code_journal')
            ->get(['code_journal', 'intitule', 'type', 'compte_de_tresorerie']);
        $comptesTresorerie = DB::table('plan_comptables')->where('company_id', $companyId)
            ->where(fn ($q) => $q->where('numero_de_compte', 'like', '52%')->orWhere('numero_de_compte', 'like', '57%')
                ->orWhere('numero_de_compte', 'like', '53%')->orWhere('numero_de_compte', 'like', '55%'))
            ->orderBy('numero_de_compte')->get(['numero_de_compte', 'intitule']);

        $journalReglement = $journaux->first(fn ($j) => $j->compte_de_tresorerie
            || preg_match('/tr[ée]so|banq|caisse/i', ($j->type ?? '') . ' ' . $j->intitule));

        return view('accounting.imputation_lot', [
            'exercice' => $exercice,
            'journaux' => $journaux,
            'comptesTresorerie' => $comptesTresorerie,
            'journalReglement' => $journalReglement->code_journal ?? '',
        ]);
    }

    /** Transforme la lecture IA d'une facture en pièces (facture + règlement éventuel), contrôlées. */
    public function preparer(Request $request)
    {
        $d = $request->validate([
            'donnees' => 'required|array',
            'journal' => 'nullable|string|max:20',
            'journal_reglement' => 'nullable|string|max:20',
            'compte_reglement' => 'nullable|string|max:30',
            'pieces' => 'nullable|array|max:5',
        ]);

        if (!empty($d['pieces'])) {
            // Recontrôle d'une saisie corrigée : complète seulement le règlement laissé vide.
            $pieces = array_map(function ($p) use ($d) {
                if (($p['type'] ?? '') === 'reglement') {
                    $p['journal'] = ($p['journal'] ?? '') ?: (string) ($d['journal_reglement'] ?? '');
                    if (isset($p['lignes'][1]) && empty($p['lignes'][1]['compte'])) {
                        $p['lignes'][1]['compte'] = (string) ($d['compte_reglement'] ?? '');
                    }
                }
                return $p;
            }, array_values($d['pieces']));
        } else {
            $pieces = self::piecesDepuisLecture($d['donnees'], $d['journal'] ?? null, $d['journal_reglement'] ?? null, $d['compte_reglement'] ?? null, $this->societe());
        }
        $controle = (new PiecesProposees($this->societe(), OutilsComptables::exerciceCourant($this->societe())))->normaliser($pieces);

        return response()->json([
            'success' => true,
            'pieces' => $pieces,
            'erreurs' => $controle['erreurs'],
            'paye' => (bool) ($d['donnees']['paiement']['paye'] ?? false),
        ]);
    }

    /** Enregistre les pièces validées d'une facture, comme une saisie manuelle. */
    public function enregistrer(Request $request, ConfigurationIa $configuration)
    {
        $d = $request->validate([
            'pieces' => 'required|array|min:1|max:5',
            'proposees' => 'nullable|array',
            'ia_log_id' => 'nullable|integer',
        ]);

        $companyId = $this->societe();
        $exercice = OutilsComptables::exerciceCourant($companyId);
        $service = new PiecesProposees($companyId, $exercice);
        $controle = $service->normaliser($d['pieces']);
        if ($controle['erreurs']) {
            return response()->json(['success' => false, 'message' => 'Corrigez les erreurs avant de valider.', 'erreurs' => $controle['erreurs']], 422);
        }

        $user = Auth::user();
        $lignes = $service->lignesPourEnregistrement($controle['pieces'], $user);

        DB::beginTransaction();
        try {
            $sousRequete = Request::create('/api/ecritures/multiple', 'POST', ['ecritures' => $lignes]);
            $sousRequete->setUserResolver(fn () => $user);
            $resultat = app(EcritureComptableController::class)->storeMultiple($sousRequete)->getData(true);
            if (empty($resultat['success'])) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => $resultat['error'] ?? "L'enregistrement a échoué."], 422);
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return response()->json(['success' => false, 'message' => "L'enregistrement a échoué. Aucune écriture n'a été créée."], 500);
        }

        $proposees = $service->normaliser($d['proposees'] ?? [])['pieces'];
        $nbProposees = array_sum(array_map(fn ($p) => count($p['lignes']), $proposees));
        ExecuteurPropositions::enregistrerCorrections($configuration, $companyId, $user->id, 'scan_lot', $d['ia_log_id'] ?? null,
            $nbProposees, PiecesProposees::lignesCorrigees($proposees, $controle['pieces']));

        return response()->json([
            'success' => true,
            'message' => $resultat['message'] ?? 'Écritures enregistrées.',
            'n_saisie' => collect($resultat['ecritures'] ?? [])->pluck('n_saisie')->unique()->values()->all(),
        ]);
    }

    /**
     * Lecture IA → pièces au format d'entrée (codes). Le règlement solde le
     * compte de tiers de la facture par un compte de trésorerie.
     */
    public static function piecesDepuisLecture(array $donnees, ?string $journal, ?string $journalReglement, ?string $compteReglement, int $companyId): array
    {
        $reference = mb_substr((string) ($donnees['reference'] ?? ''), 0, 50);
        $date = (string) ($donnees['date'] ?? '');
        $nomTiers = trim((string) ($donnees['tiers'] ?? ''));
        $tiers = $nomTiers !== '' ? DB::table('plan_tiers')->where('company_id', $companyId)
            ->whereRaw('LOWER(intitule) = ?', [mb_strtolower($nomTiers)])->first(['numero_de_tiers']) : null;

        $lignes = [];
        $ligneTiers = null;
        foreach ((array) ($donnees['ecriture'] ?? []) as $l) {
            $compte = (string) ($l['compte'] ?? '');
            $estTiers = (bool) preg_match('/^4[01]/', $compte);
            $ligne = [
                'compte' => $compte,
                'tiers' => $estTiers && $tiers ? $tiers->numero_de_tiers : null,
                'libelle' => (string) ($l['intitule'] ?? $l['libelle'] ?? ''),
                'debit' => round((float) ($l['debit'] ?? 0), 2),
                'credit' => round((float) ($l['credit'] ?? 0), 2),
            ];
            if ($estTiers && !$ligneTiers) {
                $ligneTiers = $ligne;
            }
            $lignes[] = $ligne;
        }

        $pieces = [[
            'type' => 'facture',
            'journal' => $journal ?: (string) ($donnees['journal'] ?? ''),
            'date' => $date,
            'reference' => $reference,
            'libelle' => trim($reference . ' ' . $nomTiers),
            'lignes' => $lignes,
        ]];

        $paiement = (array) ($donnees['paiement'] ?? []);
        if (!empty($paiement['paye']) && $ligneTiers) {
            $montant = round((float) ($paiement['montant'] ?? 0), 2) ?: max($ligneTiers['debit'], $ligneTiers['credit']);
            $fournisseur = $ligneTiers['credit'] > 0; // tiers crédité à la facture → débité au règlement
            $mode = trim((string) ($paiement['mode'] ?? ''));
            $libelle = mb_substr('Règlement ' . $reference . ($mode ? ' (' . $mode . ')' : ''), 0, 255);
            $pieces[] = [
                'type' => 'reglement',
                'journal' => (string) $journalReglement,
                'date' => (string) ($paiement['date'] ?? '') ?: $date,
                'reference' => $reference,
                'libelle' => $libelle,
                'lignes' => [
                    ['compte' => $ligneTiers['compte'], 'tiers' => $ligneTiers['tiers'], 'libelle' => $libelle,
                        'debit' => $fournisseur ? $montant : 0, 'credit' => $fournisseur ? 0 : $montant],
                    ['compte' => (string) $compteReglement, 'tiers' => null, 'libelle' => $libelle,
                        'debit' => $fournisseur ? 0 : $montant, 'credit' => $fournisseur ? $montant : 0],
                ],
            ];
        }

        return $pieces;
    }
}
