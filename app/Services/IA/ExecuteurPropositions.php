<?php

namespace App\Services\IA;

use App\Http\Controllers\EcritureComptableController;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\IaProposition;
use App\Services\SuppressionTracee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Exécute une proposition de l'IA une fois validée par l'utilisateur.
 *
 * L'enregistrement passe par le même code que la saisie manuelle
 * (EcritureComptableController::storeMultiple) : mêmes contrôles, même
 * statut (validée ou en attente d'approbation selon les droits), même
 * numérotation, mêmes ventilations analytiques.
 */
class ExecuteurPropositions
{
    public function __construct(private ConfigurationIa $configuration)
    {
    }

    /**
     * @param array|null $piecesCorrigees pièces au format d'entrée (codes), si l'utilisateur a corrigé le tableau
     * @return array{success: bool, message: string, erreurs?: array, ecritures?: array}
     */
    public function valider(IaProposition $proposition, $user, ?array $piecesCorrigees = null): array
    {
        if ($proposition->statut !== 'proposee') {
            return ['success' => false, 'message' => 'Cette proposition a déjà été traitée.'];
        }

        $companyId = (int) $proposition->company_id;
        $exercice = OutilsComptables::exerciceCourant($companyId);
        if (!$exercice || ($proposition->exercice_id && (int) $proposition->exercice_id !== (int) $exercice->id)) {
            return ['success' => false, 'message' => "L'exercice sélectionné a changé depuis la proposition. Revenez sur l'exercice d'origine ou redemandez la proposition."];
        }

        $donnees = $proposition->donnees;
        $outils = new OutilsComptables($companyId, $user, $exercice);

        if ($proposition->type === 'suppression') {
            $existante = $outils->pieceExistante($donnees['n_saisie']);
            if (isset($existante['erreur'])) {
                return ['success' => false, 'message' => $existante['erreur']];
            }
            $n = SuppressionTracee::supprimer($this->requetePiece($companyId, $exercice->id, $donnees['n_saisie']));
            $this->clore($proposition, ['supprimees' => $n], 0);

            return ['success' => true, 'message' => "Pièce {$donnees['n_saisie']} supprimée ({$n} lignes)."];
        }

        // Écriture nouvelle ou remplaçante : contrôle (éventuellement après correction).
        $pieces = $donnees['pieces'] ?? [];
        if ($piecesCorrigees !== null) {
            $controle = (new PiecesProposees($companyId, $exercice))->normaliser($piecesCorrigees);
            if ($controle['erreurs']) {
                return ['success' => false, 'message' => 'La pièce corrigée contient des erreurs.', 'erreurs' => $controle['erreurs']];
            }
            $pieces = $controle['pieces'];
        } else {
            // Revérifie : le plan a pu changer depuis la proposition.
            $controle = (new PiecesProposees($companyId, $exercice))->normaliser(PiecesProposees::versEntree($pieces));
            if ($controle['erreurs']) {
                return ['success' => false, 'message' => "La proposition n'est plus valable.", 'erreurs' => $controle['erreurs']];
            }
            $pieces = $controle['pieces'];
        }

        $corrigees = PiecesProposees::lignesCorrigees($donnees['pieces'] ?? [], $pieces);
        $lignes = (new PiecesProposees($companyId, $exercice))->lignesPourEnregistrement($pieces, $user);

        DB::beginTransaction();
        try {
            if ($proposition->type === 'modification') {
                $existante = $outils->pieceExistante($donnees['n_saisie']);
                if (isset($existante['erreur'])) {
                    DB::rollBack();
                    return ['success' => false, 'message' => $existante['erreur']];
                }
                SuppressionTracee::supprimer($this->requetePiece($companyId, $exercice->id, $donnees['n_saisie']));
            }

            $sousRequete = Request::create('/api/ecritures/multiple', 'POST', ['ecritures' => $lignes]);
            $sousRequete->setUserResolver(fn () => $user);
            $reponse = app(EcritureComptableController::class)->storeMultiple($sousRequete);
            $resultat = $reponse->getData(true);

            if (empty($resultat['success'])) {
                DB::rollBack();
                return ['success' => false, 'message' => $resultat['error'] ?? "L'enregistrement a échoué."];
            }

            $donnees['pieces'] = $pieces;
            $proposition->donnees = $donnees;
            $this->clore($proposition, [
                'n_saisie' => collect($resultat['ecritures'] ?? [])->pluck('n_saisie')->unique()->values()->all(),
                'statut_ecritures' => collect($resultat['ecritures'] ?? [])->pluck('statut')->first(),
            ], $corrigees);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return ['success' => false, 'message' => "L'enregistrement a échoué. Aucune écriture n'a été modifiée."];
        }

        // Mesure de qualité : lignes proposées / lignes corrigées par l'utilisateur,
        // rattachées à l'appel IA d'origine quand c'est possible.
        self::enregistrerCorrections($this->configuration, $companyId, $user->id, $proposition->usage ?: 'chat', $proposition->ia_log_id, (int) $proposition->lignes_proposees, $corrigees);

        return [
            'success' => true,
            'message' => $resultat['message'] ?? 'Écritures enregistrées.',
            'ecritures' => $resultat['ecritures'] ?? [],
            'n_saisie' => $proposition->resultat['n_saisie'] ?? [],
        ];
    }

    public static function enregistrerCorrections(ConfigurationIa $configuration, int $companyId, ?int $userId, string $usage, ?int $logId, int $proposees, int $corrigees): void
    {
        try {
            if ($logId && method_exists($configuration, 'enregistrerCorrections')) {
                $configuration::enregistrerCorrections($companyId, $logId, $corrigees, $proposees);
                return;
            }
            $configuration->consigner($companyId, $userId, $usage, [
                'succes' => true, 'duree_ms' => 0, 'tokens_entree' => 0, 'tokens_sortie' => 0, 'cout' => 0,
                'lignes_proposees' => $proposees, 'lignes_corrigees' => $corrigees, 'erreur' => null,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function rejeter(IaProposition $proposition): void
    {
        if ($proposition->statut === 'proposee') {
            $proposition->update(['statut' => 'rejetee', 'traitee_le' => now()]);
        }
    }

    private function requetePiece(int $companyId, int $exerciceId, string $nSaisie)
    {
        return EcritureComptable::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('exercices_comptables_id', $exerciceId)
            ->where('n_saisie', $nSaisie);
    }

    private function clore(IaProposition $proposition, array $resultat, int $corrigees): void
    {
        $proposition->statut = 'validee';
        $proposition->resultat = $resultat;
        $proposition->lignes_corrigees = $corrigees;
        $proposition->traitee_le = now();
        $proposition->save();
    }
}
