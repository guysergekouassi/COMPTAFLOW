<?php

namespace App\Http\Controllers;

use App\Http\Middleware\VerifierEntrepriseApi;
use Illuminate\Http\Request;
use App\Models\Company;
use App\Models\PlanComptable;
use App\Models\EcritureComptable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class AiAgentController extends Controller
{
    /**
     * Point d'entrée générique pour l'Agent IA
     */
    public function executeAction(Request $request)
    {
        $action = (string) $request->input('action');
        $payload = $request->input('payload', []);
        if (!is_array($payload)) {
            $payload = [];
        }

        // La société vient du contexte de l'utilisateur connecté : l'en-tête
        // X-Company-Id (déjà vérifié par VerifierEntrepriseApi), sinon la
        // société de son compte. Jamais d'un paramètre libre de la requête.
        $user = $request->user();
        $companyId = (int) ($request->header('X-Company-Id') ?: $user?->company_id);
        if ($companyId <= 0 || !VerifierEntrepriseApi::autorise($user, $companyId)) {
            return response()->json(['success' => false, 'error' => 'Accès refusé à cette entreprise.'], 403);
        }

        $company = Company::find($companyId);
        if (!$company) {
            return response()->json(['success' => false, 'error' => 'Entreprise introuvable.'], 404);
        }

        // Une société demandée dans la requête doit être celle du contexte :
        // on refuse plutôt que de répondre pour une autre.
        $demandeeId = $payload['company_id'] ?? null;
        $demandeeNom = $payload['company_name'] ?? null;
        if (($demandeeId !== null && $demandeeId !== '' && (int) $demandeeId !== $company->id)
            || ($demandeeNom !== null && $demandeeNom !== ''
                && mb_stripos((string) $company->company_name, (string) $demandeeNom) === false)) {
            return response()->json(['success' => false, 'error' => 'Accès refusé à cette entreprise.'], 403);
        }

        $validation = Validator::make($payload, [
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after_or_equal:date_debut',
        ], [
            'date_debut.required' => 'La date de début est obligatoire.',
            'date_fin.required' => 'La date de fin est obligatoire.',
            'date_debut.date' => 'La date de début est invalide.',
            'date_fin.date' => 'La date de fin est invalide.',
            'date_fin.after_or_equal' => 'La date de fin doit suivre la date de début.',
        ]);
        if (in_array($action, ['generate_grand_livre', 'generate_balance'], true) && $validation->fails()) {
            return response()->json(['success' => false, 'error' => $validation->errors()->first()], 422);
        }

        // Les modèles filtrés par société (TenantScope) suivent la société du contexte.
        session(['current_company_id' => $company->id]);

        Log::info("Agent IA : action demandée", ['action' => $action, 'company_id' => $company->id, 'user_id' => $user?->id]);

        try {
            switch ($action) {
                case 'generate_grand_livre':
                    return $this->generateGrandLivre($company, $payload, $user);
                case 'generate_balance':
                    return $this->generateBalance($company, $payload, $user);
                // D'autres actions pourront être ajoutées ici (ex: cloturer_exercice, etc.)
                default:
                    return response()->json(['success' => false, 'error' => 'Action inconnue.'], 400);
            }
        } catch (\Exception $e) {
            Log::error('Erreur IA Agent: ' . $e->getMessage(), ['company_id' => $company->id]);
            return response()->json(['success' => false, 'error' => 'Le document n\'a pas pu être généré.'], 500);
        }
    }

    /**
     * Génère un aperçu du Grand Livre pour l'IA
     */
    private function generateGrandLivre(Company $company, array $payload, $user)
    {
        $date_debut = $payload['date_debut'];
        $date_fin = $payload['date_fin'];

        // Si aucun compte min/max n'est fourni, on prend tout le plan de la compagnie
        $planIds = PlanComptable::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->orderBy('numero_de_compte', 'asc')
            ->pluck('id');

        if ($planIds->isEmpty()) {
            return response()->json(['success' => false, 'error' => 'Aucun plan comptable pour cette entreprise.'], 404);
        }

        $idMin = $planIds->first();
        $idMax = $planIds->last();

        // On crée une requête interne vers la méthode existante "previewGrandLivre" 
        // ou on réutilise la logique. Pour éviter les conflits d'Auth, on réécrit le PDF.

        $compte1 = PlanComptable::withoutGlobalScopes()->find($idMin);
        $compte2 = PlanComptable::withoutGlobalScopes()->find($idMax);

        $comptesIds = $planIds;

        $query = EcritureComptable::join('plan_comptables', 'ecriture_comptables.plan_comptable_id', '=', 'plan_comptables.id')
            ->select('ecriture_comptables.*')
            ->with(['planComptable', 'planTiers', 'codeJournal', 'ExerciceComptable'])
            ->where('ecriture_comptables.company_id', $company->id)
            ->whereBetween('date', [$date_debut, $date_fin])
            ->orderBy('plan_comptables.numero_de_compte', 'asc')
            ->orderBy('date', 'asc');

        $ecritures = $query->get();
        $ecritures = $ecritures->whereIn('plan_comptable_id', $comptesIds);

        $titre = "Grand-livre des comptes (Généré par IA)";

        // Calcul des soldes initiaux par compte (Optimisé avec une seule requête)
        $soldesInitiaux = [];
        $prevSums = EcritureComptable::selectRaw('plan_comptable_id, SUM(debit) as total_debit, SUM(credit) as total_credit')
            ->where('company_id', $company->id)
            ->whereIn('plan_comptable_id', $comptesIds)
            ->where('date', '<', $date_debut)
            ->groupBy('plan_comptable_id')
            ->get();

        foreach ($prevSums as $sum) {
            $si_debit = (float) $sum->total_debit;
            $si_credit = (float) $sum->total_credit;
            if ($si_debit != 0 || $si_credit != 0) {
                $soldesInitiaux[$sum->plan_comptable_id] = [
                    'debit' => $si_debit,
                    'credit' => $si_credit,
                    'solde' => $si_debit - $si_credit
                ];
            }
        }

        $paginationService = new \App\Services\GrandLivrePaginationService();
        $paginatedData = $paginationService->paginate($ecritures, $soldesInitiaux, $titre, 'comptaflow');

        $pdf = app('dompdf.wrapper');
        $pdf->getDomPDF()->set_option('isPhpEnabled', true);

        // L'utilisateur connecté signe le document.
        $adminUser = $user;

        $pdf->loadView('grand_livre', [
            'company_name' => $company->company_name,
            'paginatedData' => $paginatedData,
            'date_debut' => $date_debut,
            'date_fin' => $date_fin,
            'compte' => $compte1->numero_de_compte ?? '0',
            'compte_2' => $compte2->numero_de_compte ?? '9',
            'user' => $adminUser,
            'titre' => $titre,
            'display_mode' => 'comptaflow',
        ]);

        $fileName = 'ia_grand_livre_' . time() . '.pdf';
        $filePath = public_path('previews/' . $fileName);

        if (!file_exists(public_path('previews'))) {
            mkdir(public_path('previews'), 0777, true);
        }

        file_put_contents($filePath, $pdf->output());

        return response()->json([
            'success' => true,
            'url' => asset('previews/' . $fileName)
        ]);
    }

    /**
     * Génère un aperçu de la Balance pour l'IA
     */
    private function generateBalance(Company $company, array $payload, $user)
    {
        $date_debut = $payload['date_debut'];
        $date_fin = $payload['date_fin'];

        $planIds = PlanComptable::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->orderBy('numero_de_compte', 'asc')
            ->pluck('id');

        if ($planIds->isEmpty()) {
            return response()->json(['success' => false, 'error' => 'Aucun plan comptable pour cette entreprise.'], 404);
        }

        $idMin = $planIds->first();
        $idMax = $planIds->last();

        $compte1 = PlanComptable::withoutGlobalScopes()->find($idMin);
        $compte2 = PlanComptable::withoutGlobalScopes()->find($idMax);

        $query = EcritureComptable::with([
            'planComptable',
            'planTiers',
            'codeJournal',
            'JournauxSaisis',
            'ExerciceComptable',
        ])
            ->where('company_id', $company->id)
            ->whereBetween('date', [$date_debut, $date_fin]);

        $ecritures = $query->get();

        $titre = "Balance des comptes (Générée par IA)";

        $comptesUtilises = $ecritures->pluck('planComptable.numero_de_compte')->filter()->sort();
        $premierCompte = $comptesUtilises->first() ?? $compte1->numero_de_compte;
        $dernierCompte = $comptesUtilises->last() ?? $compte2->numero_de_compte;

        $pdf = app('dompdf.wrapper');
        $pdf->getDomPDF()->set_option('isPhpEnabled', true);

        $adminUser = $user;

        $pdf->loadView('balance', [
            'company_name' => $company->company_name,
            'ecritures' => $ecritures,
            'date_debut' => $date_debut,
            'date_fin' => $date_fin,
            'compte' => $premierCompte,
            'compte_2' => $dernierCompte,
            'user' => $adminUser,
            'titre' => $titre,
            'display_mode' => 'comptaflow',
        ]);

        $fileName = 'ia_balance_' . time() . '.pdf';
        $filePath = public_path('previews/' . $fileName);

        if (!file_exists(public_path('previews'))) {
            mkdir(public_path('previews'), 0777, true);
        }

        file_put_contents($filePath, $pdf->output());

        return response()->json([
            'success' => true,
            'url' => asset('previews/' . $fileName)
        ]);
    }
}
