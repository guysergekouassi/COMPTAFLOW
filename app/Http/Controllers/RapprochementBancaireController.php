<?php

namespace App\Http\Controllers;

use App\Models\LigneReleveBancaire;
use App\Models\RapprochementBancaire;
use App\Models\RapprochementMapping;
use App\Services\Rapprochement\RapprochementBancaireService;
use App\Services\Rapprochement\RapprochementMatcher;
use App\Services\Rapprochement\ReleveBancaireLecteur;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Rapprochement bancaire en une page :
 * banque (journal de trésorerie) → relevé (Excel/CSV) → colonnes → résultat.
 */
class RapprochementBancaireController extends Controller
{
    public function __construct(
        private RapprochementBancaireService $service,
        private ReleveBancaireLecteur $lecteur,
    ) {}

    /**
     * Les tables du rapprochement simplifié (migration 2026_12_09_100001) sont-elles
     * en place ? Sans elles, la page s'affiche sans colonnes mémorisées et le
     * lancement est refusé proprement.
     */
    public static function schemaAJour(): bool
    {
        return \App\Support\SchemaDisponible::table('rapprochement_mappings')
            && \App\Support\SchemaDisponible::colonne('rapprochements_bancaires', 'tolerance_jours');
    }

    private function companyId(): int
    {
        return (int) session('current_company_id', Auth::user()->company_id);
    }

    private function rapprochement(int $id): RapprochementBancaire
    {
        return RapprochementBancaire::withoutGlobalScopes()
            ->where('company_id', $this->companyId())
            ->with(['codeJournal', 'exercice'])
            ->findOrFail($id);
    }

    public function index(Request $request)
    {
        $companyId = $this->companyId();
        $journaux  = $this->service->journauxBanque($companyId);
        $exercice  = $this->service->exerciceCourant($companyId);
        $memorises = self::schemaAJour()
            ? RapprochementMapping::withoutGlobalScopes()->where('company_id', $companyId)->pluck('code_journal_id')->all()
            : [];

        $historique = RapprochementBancaire::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->with('codeJournal')
            ->withCount(['lignesReleve', 'pointages'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('rapprochement.index', [
            'journaux'   => $journaux,
            'exercice'   => $exercice,
            'memorises'  => $memorises,
            'historique' => $historique,
            'journalChoisi' => (int) $request->query('journal', $journaux->first()['journal']->id ?? 0),
        ]);
    }

    // ── Étape 1 : réception du relevé ────────────────────────────────────────

    public function fichier(Request $request)
    {
        $request->validate([
            'journal_id' => 'required|integer',
            'fichier'    => 'required|file|max:10240|mimes:csv,txt,xlsx,xls,ods',
        ], [], ['fichier' => 'relevé bancaire', 'journal_id' => 'banque']);

        $companyId = $this->companyId();
        $banque = $this->service->journalBanque($companyId, (int) $request->journal_id);
        if (!$banque) {
            return response()->json(['message' => 'Cette banque n\'appartient pas à l\'entreprise.'], 422);
        }

        $fichier = $request->file('fichier');
        $ext     = strtolower($fichier->getClientOriginalExtension() ?: 'csv');
        $jeton   = (string) Str::uuid();
        Storage::disk('local')->putFileAs($this->dossier($companyId), $fichier, $jeton . '.' . $ext);

        try {
            $lignes = $this->lecteur->lireLignes(Storage::disk('local')->path($this->dossier($companyId) . '/' . $jeton . '.' . $ext), $ext);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Fichier illisible : ' . $e->getMessage()], 422);
        }
        if (count($lignes) < 2) {
            return response()->json(['message' => 'Le fichier ne contient aucune ligne exploitable.'], 422);
        }

        $memorise = self::schemaAJour()
            ? RapprochementMapping::withoutGlobalScopes()->where('company_id', $companyId)
                ->where('code_journal_id', $banque['journal']->id)->value('mapping')
            : null;
        $memorise = is_string($memorise) ? json_decode($memorise, true) : $memorise;
        $mapping  = $memorise ? $this->lecteur->appliquerMemorise($memorise, $lignes) : null;
        $reconnu  = $mapping !== null;
        if (!$mapping) {
            $entete  = $this->lecteur->detecterEntete($lignes);
            $mapping = $this->lecteur->proposerMapping($this->lecteur->colonnes($lignes, $entete), $entete);
        }

        session(['rapprochement_fichier.' . $jeton => ['nom' => $fichier->getClientOriginalName(), 'ext' => $ext, 'journal' => (int) $banque['journal']->id]]);

        return response()->json([
            'jeton'    => $jeton,
            'nom'      => $fichier->getClientOriginalName(),
            'mapping'  => $mapping,
            'memorise' => $reconnu,
            'brut'     => array_map(fn ($l) => array_map(fn ($v) => is_float($v) ? rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.') : (string) $v, $l), array_slice($lignes, 0, 40)),
            'apercu'   => $this->apercuDepuis($lignes, $mapping),
        ]);
    }

    /** Aperçu (nombre de lignes, période, solde) pour un mapping donné. */
    public function apercu(Request $request)
    {
        [$lignes] = $this->lignesDuJeton((string) $request->input('jeton'));
        $mapping  = $this->mappingDepuis($request->input('mapping', []));

        return response()->json(['mapping' => $mapping, 'apercu' => $this->apercuDepuis($lignes, $mapping)]);
    }

    private function apercuDepuis(array $lignes, array $mapping): array
    {
        $colonnes = $this->lecteur->colonnes($lignes, (int) $mapping['entete']);
        if (!$this->lecteur->mappingValide($mapping)) {
            return ['valide' => false, 'colonnes' => $colonnes, 'message' => 'Indiquez au moins la date, le libellé et les montants.'];
        }
        $x = $this->lecteur->extraire($lignes, $mapping);
        $companyId = $this->companyId();
        $exercice = $this->service->exerciceCourant($companyId);
        [$du, $au] = $this->periodeProposee($x['date_min'], $x['date_max'], $exercice);

        return [
            'valide'      => count($x['lignes']) > 0,
            'colonnes'    => $colonnes,
            'nb'          => count($x['lignes']),
            'date_min'    => $x['date_min'],
            'date_max'    => $x['date_max'],
            'du'          => $du,
            'au'          => $au,
            'entrees'     => round(array_sum(array_column($x['lignes'], 'credit')), 2),
            'sorties'     => round(array_sum(array_column($x['lignes'], 'debit')), 2),
            'solde_final' => $x['solde_final'],
            'erreurs'     => array_slice($x['erreurs'], 0, 5),
            'nb_erreurs'  => count($x['erreurs']),
            'lignes'      => array_slice($x['lignes'], 0, 6),
            'message'     => count($x['lignes']) ? null : 'Aucune opération reconnue avec ces colonnes.',
        ];
    }

    /** Période devinée : dates extrêmes du relevé, bornées à l'exercice courant. */
    private function periodeProposee(?string $min, ?string $max, $exercice): array
    {
        $debutEx = $exercice ? Carbon::parse($exercice->date_debut)->format('Y-m-d') : null;
        $finEx   = $exercice ? Carbon::parse($exercice->date_fin)->format('Y-m-d') : null;
        $du = $min ?? $debutEx;
        $au = $max ?? $finEx;
        if ($debutEx && $du < $debutEx) {
            $du = $debutEx;
        }
        if ($finEx && $au > $finEx) {
            $au = $finEx;
        }

        return [$du, $au];
    }

    // ── Étape 2 : lancement ─────────────────────────────────────────────────

    public function lancer(Request $request)
    {
        // Base pas encore mise à jour (migration du 09/12/2026 non lancée) :
        // le rapprochement ne peut pas être enregistré. Message clair plutôt
        // qu'une erreur serveur.
        if (!self::schemaAJour()) {
            return back()->with('error', "Le rapprochement bancaire attend une mise à jour de la base de données. Contactez l'assistance DC-KNOWING.");
        }

        $data = $request->validate([
            'jeton'        => 'required|string',
            'date_debut'   => 'required|date',
            'date_fin'     => 'required|date|after_or_equal:date_debut',
            'solde_banque' => 'nullable|string|max:40',
            'tolerance'    => 'nullable|integer|min:0|max:31',
            'mapping'      => 'required|array',
        ], [], ['date_debut' => 'début de période', 'date_fin' => 'fin de période']);

        $companyId = $this->companyId();
        [$lignes, $info] = $this->lignesDuJeton($data['jeton']);
        $banque = $this->service->journalBanque($companyId, (int) $info['journal']);
        abort_unless($banque, 404);
        $exercice = $this->service->exerciceCourant($companyId);
        abort_unless($exercice, 422, 'Aucun exercice comptable sélectionné.');

        $mapping = $this->mappingDepuis($data['mapping']);
        if (!$this->lecteur->mappingValide($mapping)) {
            return back()->with('error', 'Colonnes incomplètes : indiquez la date, le libellé et les montants.');
        }
        $x = $this->lecteur->extraire($lignes, $mapping);
        $du = $data['date_debut'];
        $au = $data['date_fin'];
        $releve = array_values(array_filter($x['lignes'], fn ($l) => $l['date_operation'] >= $du && $l['date_operation'] <= $au));
        if (!$releve) {
            return back()->with('error', 'Aucune opération du relevé dans la période choisie.');
        }

        $solde = trim((string) ($data['solde_banque'] ?? '')) !== ''
            ? $this->lecteur->montant($data['solde_banque'])
            : $this->lecteur->soldeFinal($x['lignes'], $au);

        $r = DB::transaction(function () use ($companyId, $banque, $exercice, $du, $au, $solde, $info, $data, $releve, $mapping, $lignes) {
            RapprochementMapping::withoutGlobalScopes()->updateOrCreate(
                ['company_id' => $companyId, 'code_journal_id' => $banque['journal']->id],
                ['mapping' => $this->lecteur->aMemoriser($mapping, $this->lecteur->colonnes($lignes, (int) $mapping['entete'])), 'created_by' => Auth::id()]
            );

            $r = RapprochementBancaire::create([
                'company_id'         => $companyId,
                'code_journal_id'    => $banque['journal']->id,
                'exercice_id'        => $exercice->id,
                'date_debut'         => $du,
                'date_fin'           => $au,
                'solde_final_banque' => (float) ($solde ?? 0),
                'nom_fichier_releve' => mb_substr($info['nom'], 0, 255),
                'statut'             => 'en_cours',
                'tolerance_jours'    => (int) ($data['tolerance'] ?? RapprochementMatcher::TOLERANCE_DEFAUT),
                'created_by'         => Auth::id(),
            ]);
            $now = now();
            foreach (array_chunk($releve, 200) as $paquet) {
                LigneReleveBancaire::insert(array_map(fn ($l) => $l + [
                    'rapprochement_id' => $r->id, 'date_valeur' => null, 'statut' => 'non_pointe',
                    'created_at' => $now, 'updated_at' => $now,
                ], $paquet));
            }

            return $r;
        });

        $n = $this->service->rapprocherAutomatiquement($r);
        $this->majStatut($r);
        Storage::disk('local')->delete($this->dossier($companyId) . '/' . $data['jeton'] . '.' . $info['ext']);
        session()->forget('rapprochement_fichier.' . $data['jeton']);

        $msg = "$n opération(s) rapprochée(s) automatiquement.";
        if ($solde === null) {
            $msg .= ' Le relevé n\'indique pas de solde : saisissez le solde bancaire de fin de période.';
        }

        return redirect()->route('rapprochement.show', $r->id)->with('success', $msg);
    }

    // ── Résultat ────────────────────────────────────────────────────────────

    public function show(int $id)
    {
        $r = $this->rapprochement($id);

        return view('rapprochement.show', ['r' => $r, 'etat' => $this->service->etat($r)]);
    }

    public function pointer(Request $request, int $id)
    {
        $data = $request->validate(['ligne_id' => 'required|integer', 'ecriture_id' => 'required|integer']);
        $r = $this->rapprochement($id);
        $this->service->pointer($r, (int) $data['ligne_id'], (int) $data['ecriture_id']);
        $this->majStatut($r);

        return redirect()->route('rapprochement.show', $r->id)->with('success', 'Lignes rapprochées manuellement.');
    }

    public function depointer(int $id, int $pointage)
    {
        $r = $this->rapprochement($id);
        $this->service->depointer($r, $pointage);
        $this->majStatut($r);

        return redirect()->route('rapprochement.show', $r->id)->with('success', 'Rapprochement annulé pour ces deux lignes.');
    }

    public function relancer(int $id)
    {
        $r = $this->rapprochement($id);
        $n = $this->service->rapprocherAutomatiquement($r);
        $this->majStatut($r);

        return redirect()->route('rapprochement.show', $r->id)
            ->with('success', "Rapprochement automatique relancé : $n paire(s) trouvée(s) (les pointages manuels sont conservés).");
    }

    public function solde(Request $request, int $id)
    {
        $data = $request->validate(['solde_banque' => 'required|string|max:40']);
        $r = $this->rapprochement($id);
        $solde = $this->lecteur->montant($data['solde_banque']);
        if ($solde === null) {
            return back()->with('error', 'Montant de solde illisible.');
        }
        $r->update(['solde_final_banque' => $solde]);
        $this->majStatut($r);

        return redirect()->route('rapprochement.show', $r->id)->with('success', 'Solde bancaire mis à jour.');
    }

    public function destroy(int $id)
    {
        $this->rapprochement($id)->delete();

        return redirect()->route('rapprochement.index')->with('success', 'Rapprochement supprimé.');
    }

    public function export(int $id, string $format)
    {
        $r = $this->rapprochement($id);
        $etat = $this->service->etat($r);
        $nom = 'rapprochement_' . ($r->codeJournal->code_journal ?? 'banque') . '_' . $r->date_fin->format('Y-m-d');
        $donnees = ['r' => $r, 'etat' => $etat, 'entreprise' => \App\Models\Company::find($r->company_id)];

        if ($format === 'excel') {
            return \Maatwebsite\Excel\Facades\Excel::download(
                new \App\Exports\RapprochementBancaireExport('rapprochement.export_table', $donnees),
                $nom . '.xlsx'
            );
        }
        abort_unless($format === 'pdf', 404);

        return \PDF::loadView('rapprochement.pdf', $donnees)->setPaper('a4', 'portrait')->download($nom . '.pdf');
    }

    // ── Outils ──────────────────────────────────────────────────────────────

    private function majStatut(RapprochementBancaire $r): void
    {
        $etat = $this->service->etat($r->fresh(['lignesReleve', 'pointages', 'codeJournal', 'exercice']));
        $r->update(['statut' => $etat['synthese']['equilibre'] ? 'valide' : 'en_cours']);
    }

    private function dossier(int $companyId): string
    {
        return 'rapprochement/' . $companyId;
    }

    private function lignesDuJeton(string $jeton): array
    {
        abort_unless(preg_match('/^[0-9a-f\-]{36}$/', $jeton), 422, 'Relevé introuvable, importez-le de nouveau.');
        $info = session('rapprochement_fichier.' . $jeton);
        abort_unless(is_array($info), 422, 'Relevé expiré, importez-le de nouveau.');
        $chemin = $this->dossier($this->companyId()) . '/' . $jeton . '.' . $info['ext'];
        abort_unless(Storage::disk('local')->exists($chemin), 422, 'Relevé introuvable, importez-le de nouveau.');

        return [$this->lecteur->lireLignes(Storage::disk('local')->path($chemin), $info['ext']), $info];
    }

    private function mappingDepuis(array $brut): array
    {
        $col = fn ($k) => isset($brut[$k]) && $brut[$k] !== '' && $brut[$k] !== null ? max(0, (int) $brut[$k]) : null;

        return [
            'entete'    => max(1, (int) ($brut['entete'] ?? 1)),
            'date'      => $col('date'),
            'libelle'   => $col('libelle'),
            'reference' => $col('reference'),
            'mode'      => ($brut['mode'] ?? '') === 'montant' ? 'montant' : 'debit_credit',
            'debit'     => $col('debit'),
            'credit'    => $col('credit'),
            'montant'   => $col('montant'),
            'signe'     => ($brut['signe'] ?? '') === 'positif_sortie' ? 'positif_sortie' : 'positif_entree',
            'solde'     => $col('solde'),
        ];
    }
}
