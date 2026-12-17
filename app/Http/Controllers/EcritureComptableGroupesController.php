<?php

namespace App\Http\Controllers;

use App\Models\PlanTiers;
use App\Support\PieceJustificative;
use App\Models\User;
use Illuminate\Http\Request;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use App\Models\PlanComptable;
use App\Models\CompteTresorerie;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class EcritureComptableGroupesController extends Controller
{
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
// RÉCUPÉRER L'ID DE LA COMPAGNIE ACTIVE
        $activeCompanyId = session('current_company_id', $user->company_id);

            $data = $request->all();
            
            $plansComptables = PlanComptable::where('company_id', $activeCompanyId)
                ->select('id', 'numero_de_compte', 'intitule')
                ->get();

            $plansTiers = PlanTiers::where('company_id', $activeCompanyId)
                ->select('id', 'numero_de_tiers', 'intitule')
                ->get();

            $comptesTresorerie = CompteTresorerie::where('company_id', $activeCompanyId) // Assurez-vous d'avoir une colonne 'company_id' si vous filtrez par entreprise
                ->select('id', 'name', 'type')
                ->get();

            $query = EcritureComptable::where('company_id', $activeCompanyId)
                ->orderBy('created_at', 'desc');

            if (!empty($data['n_saisie'])) {
                $query->where('n_saisie', $data['n_saisie']);
            }

            if (!empty($data['id_journal'])) {
                $query->where('journaux_saisis_id', $data['id_journal']);
            }

            $queryForSum = clone $query;

            // $ecritures = $query->with(['planComptable', 'planTiers', 'codeJournal'])->get();
            $ecritures = $query->with(['planComptable', 'planTiers', 'codeJournal', 'compteTresorerie'])->get();
            $totalDebit = $queryForSum->sum('debit');
            $totalCredit = $queryForSum->sum('credit');

            $lastSaisie = EcritureComptable::where('company_id', $user->company_id)
                ->max('n_saisie');

            $nextSaisieNumber = $lastSaisie ? str_pad((int) $lastSaisie + 1, 12, '0', STR_PAD_LEFT) : '000000000001';

            $exercice = ExerciceComptable::findOrFail($data['id_exercice']);

            return view('accounting_entry_real_goupes', compact(
                'plansComptables',
                'plansTiers',
                'data',
                'ecritures',
                'totalDebit',
                'totalCredit',
                'nextSaisieNumber',
                'exercice',
                'comptesTresorerie'
            ));
        } catch (\Throwable $e) {
            Log::error('Erreur dans index (EcritureComptableGroupesController) : ' . $e->getMessage());
            return redirect()->back()->with('error', 'Erreur lors du chargement des écritures comptables.');
        }
    }

    public function update(Request $request, $id)
    {
        // Ligne et comptes de la société consultée uniquement : une ligne d'un
        // autre dossier répond 404, un compte d'un autre dossier est refusé.
        $companyId = \App\Support\ReferentielSociete::courante();
        $entry = EcritureComptable::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'date' => 'required|date',
            'description_operation' => 'required|string|max:255',
            'reference_piece' => 'nullable|string|max:255',
            'compte_general' => ['required', 'integer', \App\Support\ReferentielSociete::compte($companyId)],
            'plan_tiers_id' => ['nullable', 'integer', \App\Support\ReferentielSociete::tiers($companyId)],
            'plan_analytique' => 'required|boolean',
            'debit' => 'nullable|numeric|min:0',
            'credit' => 'nullable|numeric|min:0',
            'piece_justificatif' => PieceJustificative::regle(),
        ], [
            'compte_general.exists' => "Ce compte n'appartient pas à la société.",
            'plan_tiers_id.exists' => "Ce tiers n'appartient pas à la société.",
        ] + PieceJustificative::messages());

        // Contrôle commun : exercice ouvert, 2 décimales, pièce équilibrée.
        $erreurControle = \App\Services\ControleEcriture::erreurModificationLigne($entry, [
            'date' => $validated['date'],
            'debit' => $request->input('debit'),
            'credit' => $request->input('credit'),
            'plan_comptable_id' => $request->input('compte_general'),
        ]);
        if ($erreurControle) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $erreurControle], 422)
                : redirect()->back()->withErrors(['ecriture' => $erreurControle])->with('error', $erreurControle)->withInput();
        }

        try {
            $entry->fill([
                'date' => $validated['date'],
                'description_operation' => $validated['description_operation'],
                'reference_piece' => $validated['reference_piece'] ?? null,
                'plan_comptable_id' => $validated['compte_general'],
                'plan_tiers_id' => $validated['plan_tiers_id'] ?? null,
                'plan_analytique' => $validated['plan_analytique'],
                'debit' => $validated['debit'] ?? 0,
                'credit' => $validated['credit'] ?? 0,
            ]);

            if ($request->hasFile('piece_justificatif')) {
                $file = $request->file('piece_justificatif');
                // Ancien fichier public : supprimé seulement si c'est un simple nom
                // de fichier (jamais un chemin, qui pourrait sortir du dossier).
                $ancien = (string) $entry->piece_justificatif;
                if ($ancien !== '' && basename($ancien) === $ancien) {
                    $ancienFichierPath = public_path('justificatifs/' . $ancien);
                    if (is_file($ancienFichierPath)) {
                        unlink($ancienFichierPath);
                    }
                }
                // Nouveau fichier : hors du dossier public, servi par la route authentifiée.
                $entry->piece_justificatif = PieceJustificative::ranger($file, (int) $entry->company_id);
            }

            $entry->save();

            return redirect()->back()->with('success', 'Écriture mise à jour avec succès');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e; // message de validation affiché tel quel (pièce refusée, etc.)
        } catch (\Throwable $e) {
            Log::error('Erreur lors de la mise à jour d’une écriture : ' . $e->getMessage());
            return redirect()->back()->with('error', 'Une erreur est survenue lors de la mise à jour.');
        }
    }

    public function miseAJourMassive(Request $request)
    {
        try {
            $user = Auth::user();
            $activeCompanyId = session('current_company_id', $user->company_id);
            $lignes = $request->input('lignes', []);

            if (empty($lignes) || !is_array($lignes)) {
                return response()->json(['success' => false, 'message' => 'Aucune ligne à mettre à jour.'], 400);
            }

            // ── Sécurité 1 : toutes les écritures doivent appartenir à la company courante ──
            $ids = array_column($lignes, 'id');
            $ecrituresExistantes = EcritureComptable::where('company_id', $activeCompanyId)
                ->whereIn('id', $ids)
                ->get()
                ->keyBy('id');

            if ($ecrituresExistantes->count() !== count(array_unique($ids))) {
                return response()->json([
                    'success' => false,
                    'message' => 'Une ou plusieurs écritures sont introuvables ou n\'appartiennent pas à votre société.'
                ], 403);
            }

            // ── Sécurité 2 : l'exercice des écritures ne doit pas être clôturé ──
            $premiere = $ecrituresExistantes->first();
            $exercice = ExerciceComptable::find($premiere->exercices_comptables_id);
            if (!$exercice || $exercice->cloturer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Impossible de modifier : l\'exercice comptable est clôturé ou introuvable.'
                ], 422);
            }

            // ── Sécurité 2 bis : aucune des lignes ne doit venir d'un exercice clôturé,
            // et les nouvelles dates restent dans l'exercice ──
            if ($erreurExercice = \App\Services\ControleEcriture::erreurExercicesDes(
                EcritureComptable::where('company_id', $activeCompanyId)->whereIn('id', $ids)
            )) {
                return response()->json(['success' => false, 'message' => $erreurExercice], 422);
            }
            foreach ($lignes as $ligne) {
                if ($erreurExercice = \App\Services\ControleEcriture::erreurExercice($exercice, $ligne['date'] ?? null)) {
                    return response()->json(['success' => false, 'message' => $erreurExercice], 422);
                }
            }

            // ── Sécurité 3 : le groupe doit rester équilibré, au centime, montants
            // à 2 décimales au plus (contrôle commun, même règle que storeMultiple) ──
            if ($erreurEquilibre = \App\Services\ControleEcriture::erreurEquilibre($lignes)) {
                return response()->json(['success' => false, 'message' => $erreurEquilibre], 422);
            }

            $anciennesPieces = $ecrituresExistantes->pluck('n_saisie');

            DB::beginTransaction();
            foreach ($lignes as $ligne) {
                $tiersBrut = $ligne['plan_tiers_id'] ?? $ligne['compte_tiers'] ?? null;
                $tiersId   = ($tiersBrut !== '' && $tiersBrut !== '0' && $tiersBrut !== 0) ? $tiersBrut : null;

                // Résoudre le nouveau journal (peut avoir changé dans l'en-tête)
                $newJournalId = isset($ligne['code_journal_id']) && $ligne['code_journal_id'] !== '' && $ligne['code_journal_id'] !== null
                    ? (int) $ligne['code_journal_id']
                    : $ecrituresExistantes[$ligne['id']]->code_journal_id;

                $ecrituresExistantes[$ligne['id']]->update([
                    'date'                  => $ligne['date'],
                    'n_saisie'              => $ligne['n_saisie'],
                    'code_journal_id'       => $newJournalId,
                    'reference_piece'       => $ligne['reference_piece'] ?? $ligne['reference'] ?? null,
                    'description_operation' => $ligne['description_operation'] ?? $ligne['description'] ?? '',
                    'plan_comptable_id'     => $ligne['plan_comptable_id'] ?? $ligne['compte_general'] ?? null,
                    'plan_tiers_id'         => $tiersId,
                    'poste_tresorerie_id'   => $ligne['poste_tresorerie_id'] ?? $ecrituresExistantes[$ligne['id']]->poste_tresorerie_id,
                    'plan_analytique'       => $ligne['plan_analytique'] ?? 0,
                    'debit'                 => $ligne['debit'] ?? 0,
                    'credit'                => $ligne['credit'] ?? 0,
                ]);
            }

            // ── Sécurité 4 : chaque pièce touchée reste équilibrée en base, y compris
            // ses lignes qui n'étaient pas dans la demande ──
            $erreurEquilibre = \App\Services\ControleEcriture::erreurPiecesEnBase(
                (int) $activeCompanyId,
                $exercice->id,
                collect($lignes)->pluck('n_saisie')->merge($anciennesPieces)
            );
            if ($erreurEquilibre) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => $erreurEquilibre], 422);
            }
            DB::commit();

            $updatedEcritures = EcritureComptable::with(['codeJournal', 'planComptable', 'planTiers', 'posteTresorerie'])
                ->whereIn('id', $ids)
                ->get()
                ->map(function ($e) {
                    return [
                        'id' => $e->id,
                        'date' => $e->date,
                        'n_saisie' => $e->n_saisie,
                        'n_saisie_user' => $e->n_saisie_user,
                        'statut' => $e->statut,
                        'code_journal_id' => $e->code_journal_id,
                        'code_journal' => $e->codeJournal->code_journal ?? '',
                        'code_journal_original' => $e->codeJournal->numero_original ?? null,
                        'description_operation' => $e->description_operation,
                        'reference_piece' => $e->reference_piece,
                        'compte_general' => $e->planComptable->numero_de_compte ?? '',
                        'compte_general_intitule' => $e->planComptable->intitule ?? '',
                        'compte_general_original' => $e->planComptable->numero_original ?? null,
                        'compte_tiers' => $e->planTiers->numero_de_tiers ?? '',
                        'compte_tiers_intitule' => $e->planTiers->intitule ?? '',
                        'compte_tiers_original' => $e->planTiers->numero_original ?? null,
                        'analytique' => (bool) $e->plan_analytique,
                        'debit' => $e->debit,
                        'credit' => $e->credit,
                        'poste_tresorerie' => $e->posteTresorerie->name ?? '',
                        'poste_tresorerie_id' => $e->poste_tresorerie_id ?? null,
                        'piece' => (bool) $e->piece_justificatif,
                        'piece_url' => $e->piece_justificatif ? (str_starts_with($e->piece_justificatif, 'private/justificatifs/') ? route('ecriture.justificatif', $e->id) : asset('justificatifs/' . $e->piece_justificatif)) : null,
                    ];
                });

            return response()->json([
                'success' => true,
                'message' => 'Mise à jour réussie',
                'ecritures' => $updatedEcritures
            ]);
        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            Log::error('Erreur dans miseAJourMassive : ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erreur lors de la mise à jour massive.'], 500);
        }
    }

    public function supprimerGroupe($nSaisie)
    {
        try {
            $user = Auth::user();
            $companyId = session('current_company_id', $user->company_id);

            $requete = EcritureComptable::where('company_id', $companyId)
                ->where('n_saisie', $nSaisie);

            // Exercice clôturé : on ne supprime rien.
            if ($erreurExercice = \App\Services\ControleEcriture::erreurExercicesDes($requete)) {
                return response()->json(['success' => false, 'message' => $erreurExercice], 422);
            }

            $deletedCount = $requete->delete();

            if ($deletedCount > 0) {
                return response()->json(['success' => true, 'message' => "Écriture $nSaisie supprimée avec succès."]);
            }

            return response()->json(['success' => false, 'message' => 'Aucune écriture trouvée pour ce numéro.'], 404);
        } catch (\Throwable $e) {
            Log::error("Erreur lors de la suppression de l'écriture groupe $nSaisie: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erreur serveur lors de la suppression.'], 500);
        }
    }
}
