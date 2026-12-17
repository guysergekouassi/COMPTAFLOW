<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Approval;
use Illuminate\Http\Request;
use App\Models\EcritureComptable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Validation des écritures en attente. La liste est affichée par l'onglet
 * « Validations » de Tâches & validations (Admin\TaskController).
 */
class ApprovalController extends Controller
{
    /** Demande portant sur une écriture de l'entreprise consultée, sinon 404. */
    private function demande($id): Approval
    {
        $companyId = session('current_company_id') ?? auth()->user()->company_id;

        return Approval::whereHasMorph('approvable', [EcritureComptable::class], fn ($q) => $q->where('company_id', $companyId))
            ->findOrFail($id);
    }

    public function approve($id)
    {
        $approval = $this->demande($id);

        Log::info('Approval attempt', [
            'approval_id' => $id,
            'type' => $approval->type,
            'data' => $approval->data,
            'user_id' => auth()->id()
        ]);

        DB::beginTransaction();
        try {
            // Logic to apply changes based on type
            if ($approval->type === 'accounting_entry') {
                $nSaisieUser = $approval->data['n_saisie'] ?? null; // C'est le n_saisie original (user)
                
                if (!$nSaisieUser) {
                    throw new \Exception('Numéro de saisie introuvable dans les données d\'approbation');
                }
                
                $companyId = session('current_company_id') ?? auth()->user()->company_id;
                
                // Trouver les écritures avec le numéro utilisateur
                $ecritures = EcritureComptable::where(function($query) use ($nSaisieUser) {
                        $query->where('n_saisie_user', $nSaisieUser)
                              ->orWhere('n_saisie', $nSaisieUser);
                    })
                    ->where('company_id', $companyId)
                    ->get();
                
                if ($ecritures->isEmpty()) {
                    Log::warning('No entries found for approval', [
                        'n_saisie_user' => $nSaisieUser,
                        'company_id' => $companyId
                    ]);
                    throw new \Exception('Aucune écriture trouvée pour ce numéro de saisie');
                }
                
                // Valider, c'est accepter la pièce : contrôle commun (exercice
                // ouvert, 2 décimales, débit = crédit au centime). L'écriture de
                // résultat (1301 / 1309) reste seule sur sa ligne, par règle.
                foreach ($ecritures->pluck('exercices_comptables_id')->unique() as $exerciceId) {
                    $erreur = \App\Services\ControleEcriture::erreurExercice(
                        \App\Models\ExerciceComptable::withoutGlobalScopes()->where('company_id', $companyId)->find($exerciceId)
                    );
                    if ($erreur) {
                        throw new \RuntimeException($erreur);
                    }
                }
                $resultatSeul = \App\Services\ControleEcriture::estPieceDeResultat($ecritures, (int) $companyId);
                if (!$resultatSeul && $erreur = \App\Services\ControleEcriture::erreurEquilibre($ecritures, (string) $nSaisieUser)) {
                    throw new \RuntimeException($erreur);
                }

                // Numéro global attribué au moment de la validation.
                $newNSaisie = \App\Services\NumerotationSaisie::global($companyId);

                // Mettre à jour toutes les lignes associées
                foreach ($ecritures as $ecriture) {
                    $ecriture->update([
                        'statut' => 'approved',
                        'n_saisie' => $newNSaisie,
                        // n_saisie_user reste inchangé pour garder la trace de l'origine
                    ]);
                }
                
                Log::info('Entries approved successfully', [
                    'count' => $ecritures->count(),
                    'old_number' => $nSaisieUser,
                    'new_number' => $newNSaisie
                ]);
            }

            $approval->update([
                'status' => 'approved',
                'handled_by' => auth()->id()
            ]);

            DB::commit();
            return back()->with('success', 'Écriture validée avec succès. Nouveau numéro : ' . ($newNSaisie ?? 'N/A'));
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Approval failed', [
                'approval_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return back()->with('error', 'Erreur lors de l\'approbation: ' . $e->getMessage());
        }
    }

    public function reject(Request $request, $id)
    {
        $approval = $this->demande($id);
        $motif = trim((string) $request->input('comment', 'Autre')
            . ($request->filled('precision') ? ' : ' . $request->input('precision') : ''));

        Log::info('Rejection attempt', [
            'approval_id' => $id,
            'type' => $approval->type,
            'data' => $approval->data,
            'user_id' => auth()->id()
        ]);
        
        DB::beginTransaction();
        try {
            if ($approval->type === 'accounting_entry') {
                // Utiliser n_saisie_user pour identifier les écritures en attente
                $nSaisieUser = $approval->data['n_saisie'] ?? null;
                
                if (!$nSaisieUser) {
                    throw new \Exception('Numéro de saisie introuvable dans les données d\'approbation');
                }
                
                $companyId = session('current_company_id') ?? auth()->user()->company_id;

                // Trouver toutes les écritures avec ce numéro utilisateur
                $ecritures = EcritureComptable::where(function($query) use ($nSaisieUser) {
                        $query->where('n_saisie_user', $nSaisieUser)
                              ->orWhere('n_saisie', $nSaisieUser);
                    })
                    ->where('company_id', $companyId)
                    ->get();
                
                if ($ecritures->isEmpty()) {
                    Log::warning('No entries found for rejection', [
                        'n_saisie_user' => $nSaisieUser,
                        'company_id' => $companyId
                    ]);
                    throw new \Exception('Aucune écriture trouvée pour ce numéro de saisie');
                }
                
                // Mettre à jour le statut
                foreach ($ecritures as $ecriture) {
                    $ecriture->update(['statut' => 'rejected']);
                }
                
                Log::info('Entries rejected successfully', [
                    'count' => $ecritures->count(),
                    'n_saisie_user' => $nSaisieUser
                ]);
            }

            $approval->update([
                'status' => 'rejected',
                'handled_by' => auth()->id(),
                'comment' => $motif
            ]);

            DB::commit();
            return back()->with('success', 'Écriture rejetée. Motif : ' . $motif);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Rejection failed', [
                'approval_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return back()->with('error', 'Erreur lors du rejet : ' . $e->getMessage());
        }
    }
    public function getDetails($id)
    {
        $approval = $this->demande($id);
        $companyId = session('current_company_id') ?? auth()->user()->company_id;

        try {
            $nSaisie = $approval->data['n_saisie'] ?? null;

            if (!$nSaisie) {
                return response()->json(['success' => false, 'message' => 'N° de saisie introuvable.']);
            }

            $ecritures = EcritureComptable::with(['planComptable', 'planTiers', 'codeJournal', 'compteTresorerie'])
                ->where(fn ($q) => $q->where('n_saisie', $nSaisie)->orWhere('n_saisie_user', $nSaisie))
                ->where('company_id', $companyId)
                ->get();

            return response()->json([
                'success' => true,
                'ecritures' => $ecritures,
                'type' => $approval->type,
                'requester' => $approval->requester->name ?? 'Système'
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}
