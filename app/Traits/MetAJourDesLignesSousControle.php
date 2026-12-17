<?php

namespace App\Traits;

use App\Models\EcritureComptable;
use App\Models\JournalSaisi;
use App\Models\PlanComptable;
use App\Models\PlanTiers;
use App\Services\ControleEcriture;
use App\Support\ReferentielSociete;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Modification groupée des lignes depuis les écrans « plan comptable » et
 * « plan tiers » (écritures groupées), sous le contrôle commun :
 * lignes et comptes de la société consultée, exercice ouvert, montants à
 * 2 décimales au plus, pièces équilibrées au centime.
 *
 * Champs attendus par ligne (ceux qu'envoient les deux écrans) : id, date,
 * n_saisie, reference, description, journal_saisie, compte_general,
 * compte_tiers, plan_analytique, debit, credit.
 */
trait MetAJourDesLignesSousControle
{
    public function miseAJourMassive(Request $request)
    {
        $companyId = ReferentielSociete::courante();
        $lignes = $request->input('lignes');

        if (empty($lignes) || !is_array($lignes)) {
            return response()->json(['message' => 'Aucune ligne à mettre à jour.'], 400);
        }

        $ids = array_column($lignes, 'id');
        $existantes = EcritureComptable::where('company_id', $companyId)->whereIn('id', $ids)->get()->keyBy('id');
        if ($existantes->count() !== count(array_unique($ids))) {
            return response()->json(['message' => "Une ou plusieurs écritures sont introuvables ou n'appartiennent pas à votre société."], 403);
        }

        $erreur = ControleEcriture::erreurExercicesDes(EcritureComptable::where('company_id', $companyId)->whereIn('id', $ids));
        foreach ($lignes as $ligne) {
            if ($erreur) {
                break;
            }
            $erreur = ControleEcriture::erreurExercice(ControleEcriture::exerciceDe($existantes[$ligne['id']]), $ligne['date'] ?? null);
            if (!$erreur && !PlanComptable::where('company_id', $companyId)->whereKey($ligne['compte_general'] ?? null)->exists()) {
                $erreur = "Ce compte n'appartient pas à la société.";
            }
            if (!$erreur && !empty($ligne['compte_tiers']) && !PlanTiers::where('company_id', $companyId)->whereKey($ligne['compte_tiers'])->exists()) {
                $erreur = "Ce tiers n'appartient pas à la société.";
            }
            if (!$erreur && !empty($ligne['journal_saisie']) && !JournalSaisi::where('company_id', $companyId)->whereKey($ligne['journal_saisie'])->exists()) {
                $erreur = "Ce journal n'appartient pas à la société.";
            }
        }
        // Montants à 2 décimales au plus ; l'équilibre se contrôle sur les pièces
        // complètes relues en base, après mise à jour (voir plus bas).
        $erreur ??= ControleEcriture::erreurMontants($lignes);
        if ($erreur) {
            return response()->json(['message' => $erreur], 422);
        }

        $anciennesPieces = $existantes->map(fn ($e) => [$e->exercices_comptables_id, $e->n_saisie])->values();

        try {
            DB::beginTransaction();

            foreach ($lignes as $ligne) {
                $ecriture = $existantes[$ligne['id']];
                $ecriture->date = $ligne['date'];
                $ecriture->n_saisie = $ligne['n_saisie'];
                $ecriture->reference_piece = $ligne['reference'] ?? null;
                $ecriture->description_operation = $ligne['description'] ?? '';

                if (!empty($ligne['journal_saisie'])) {
                    $journalSaisi = JournalSaisi::where('company_id', $companyId)->find($ligne['journal_saisie']);
                    $ecriture->journaux_saisis_id = $journalSaisi->id;
                    $ecriture->code_journal_id = $journalSaisi->codeJournal?->id ?? $ecriture->code_journal_id;
                }

                $ecriture->plan_comptable_id = $ligne['compte_general'];
                $ecriture->plan_tiers_id = ($ligne['compte_tiers'] ?? null) ?: null;
                $ecriture->plan_analytique = $ligne['plan_analytique'] ?? false;
                $ecriture->debit = $ligne['debit'] ?? 0;
                $ecriture->credit = $ligne['credit'] ?? 0;
                $ecriture->save();
            }

            // Chaque pièce touchée, relue en base avec toutes ses lignes, reste équilibrée.
            $pieces = $anciennesPieces->merge($existantes->map(fn ($e) => [$e->exercices_comptables_id, $e->n_saisie])->values());
            foreach ($pieces->groupBy(0) as $exerciceId => $couples) {
                $erreur = ControleEcriture::erreurPiecesEnBase($companyId, $exerciceId, $couples->pluck(1));
                if ($erreur) {
                    DB::rollBack();
                    return response()->json(['message' => $erreur], 422);
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            report($e);
            return response()->json(['message' => 'Erreur lors de la mise à jour.'], 500);
        }

        return response()->json(['message' => 'Mise à jour réussie']);
    }
}
