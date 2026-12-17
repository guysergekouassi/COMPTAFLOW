<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Approval;
use App\Models\EcritureComptable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApprovalController extends Controller
{
    /**
     * Demandes portant sur une écriture de l'entreprise consultée (en-tête
     * X-Company-Id vérifié par VerifierEntrepriseApi, sinon l'entreprise du
     * compte). Une demande d'une autre entreprise n'existe pas pour l'appelant.
     */
    private function demandes(Request $request)
    {
        $companyId = (int) $request->header('X-Company-Id', $request->user()->company_id);

        return Approval::whereHasMorph('approvable', [EcritureComptable::class],
            fn ($q) => $q->withoutGlobalScopes()->where('company_id', $companyId));
    }

    /**
     * Liste les approbations en attente pour l'entreprise actuelle.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $companyId = $request->header('X-Company-Id', $user->company_id);

        // On filtre les approbations liées à des modèles appartenant à l'entreprise
        $query = $this->demandes($request)->where('status', 'pending')
            ->with(['requester', 'approvable']);

        // Note: La logique de filtrage par compagnie dépend de comment approvable appartient à la compagnie.
        // On simplifie ici en supposant que l'utilisateur ne voit que ce qui est pertinent pour son rôle.
        
        return response()->json($query->latest()->paginate(20));
    }

    /**
     * Traite (Approuve ou Rejette) une demande d'approbation.
     */
    public function handle(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:approved,rejected',
            'comment' => 'nullable|string|max:500'
        ]);

        $approval = $this->demandes($request)->findOrFail($id);
        $user = Auth::user();

        // Sécurité : Seuls les admins ou ceux ayant la permission peuvent approuver
        if (!$user->isSuperAdmin() && !$user->hasPermission('admin.approvals')) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        // La demande porte sur une pièce : toutes ses lignes (même société,
        // même exercice, même numéro), pas seulement la première.
        $approvable = $approval->approvable()->withoutGlobalScopes()->first();
        $lignes = $approvable instanceof EcritureComptable
            ? EcritureComptable::withoutGlobalScopes()
                ->where('company_id', $approvable->company_id)
                ->where('exercices_comptables_id', $approvable->exercices_comptables_id)
                ->where('n_saisie', $approvable->n_saisie)
                ->get()
            : collect();

        // Approuver, c'est valider la pièce : contrôle commun (exercice ouvert,
        // 2 décimales, débit = crédit au centime).
        if ($request->status === 'approved' && $approvable instanceof EcritureComptable) {
            $erreur = \App\Services\ControleEcriture::erreurExercice(\App\Services\ControleEcriture::exerciceDe($approvable));
            $resultatSeul = \App\Services\ControleEcriture::estPieceDeResultat($lignes, (int) $approvable->company_id);
            $erreur ??= $resultatSeul ? null : \App\Services\ControleEcriture::erreurEquilibre($lignes, (string) $approvable->n_saisie);
            if ($erreur) {
                return response()->json(['message' => $erreur], 422);
            }
        }

        $approval->update([
            'status' => $request->status,
            'handled_by' => $user->id,
            'comment' => $request->comment,
        ]);

        // Déclenchement de la logique métier selon le type
        foreach ($lignes as $ligne) {
            $ligne->update(['statut' => $request->status === 'approved' ? 'approved' : 'rejected']);
        }

        return response()->json([
            'message' => 'Approbation traitée avec succès.',
            'approval' => $approval
        ]);
    }
}
