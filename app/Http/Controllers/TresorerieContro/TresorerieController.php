<?php

namespace App\Http\Controllers\TresorerieContro;

use App\Http\Controllers\Controller;
use App\Models\tresoreries\Tresoreries;
use App\Models\PlanComptable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Traits\ManagesCompany;
use Carbon\Carbon;
use App\Models\EcritureComptable;
use App\Models\CompteTresorerie;

use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;


class TresorerieController extends Controller
{

    use ManagesCompany;

    private function getBaseTreasuryData()
    {
        $user = Auth::user();
        $currentCompanyId = $this->getCurrentCompanyId();

        // 1. DÉTERMINATION DES IDs DE COMPAGNIE À VISUALISER
        $companyIdsToView = collect();

        if ($user->role === 'admin') {
            // Pour l'admin, on peut vouloir voir la sienne + sous-sociétés dans certains cas,
            // mais pour le journal de trésorerie, on veut souvent la société ACTUELLE.
            // Cependant, le trait getManagedCompanyIds() renvoie tout.
            // Si on veut rester sur la société switchée :
            $companyIdsToView = collect([$currentCompanyId]);
        } elseif ($user->role === 'super_admin') {
            $companyIdsToView = collect([$currentCompanyId]);
        } else {
            $companyIdsToView = collect([$user->company_id]);
        }

        // 2. BASE DE LA REQUÊTE : Filtrer par la compagnie active
        $tresoreries = Tresoreries::whereIn('company_id', $companyIdsToView->toArray())->get();
        $companyIdForPlanComptable = $currentCompanyId;

        // Récupération des comptes de classe 5
        if (is_null($companyIdForPlanComptable)) {
             $comptesCinq = collect();
        } else {
             $comptesCinq = PlanComptable::where('company_id', $companyIdForPlanComptable)
                ->where('numero_de_compte', 'like', '5%')
                ->orderBy('numero_de_compte')
                ->get();
        }

        // Récupération des comptes de trésorerie
        if ($companyIdsToView->isEmpty()) {
             $comptesTresorerie = CompteTresorerie::whereNull('company_id')->get();
        } else {
             $comptesTresorerie = CompteTresorerie::whereIn('company_id', $companyIdsToView->toArray())
                ->orWhereNull('company_id')
                ->get()
                ->unique('name');
        }

        return compact('tresoreries', 'comptesCinq', 'comptesTresorerie');
    }


// Mettez à jour votre méthode index() pour qu'elle utilise getBaseTreasuryData
public function index()
{
    // Utilise la méthode utilitaire pour récupérer les données de base
    $data = $this->getBaseTreasuryData();

    // Ajout des variables pour la vue Blade (pour éviter l'erreur "undefined variable")
    $data['cashFlowData'] = null;
    $data['cashFlowTotals'] = null;
    $data['reportGenerated'] = false; // Indique qu'aucun rapport n'est affiché

    return view('Tresor.journaltresorerie', $data);
}

public function generateCashFlowPlan(Request $request)
{
    $currentCompanyId = $this->getCurrentCompanyId();

    if (is_null($currentCompanyId)) {
        return back()->with('error', 'Veuillez sélectionner une compagnie active.');
    }

    // Récupérer les données calculées
    // CORRECTION APPORTÉE ICI : Ajout de l'objet $request
    // list($cashFlowData, $totals) = $this->getCashFlowCalculation($companyId, $request);
    // --------------------------------------------------------------------------

    // Récupérer les données de base pour la vue (liste des journaux)
    $baseData = $this->getBaseTreasuryData();

    // Fusionner avec les données du rapport
    // $reportData = [
    //     'cashFlowData' => $cashFlowData,
    //     'cashFlowTotals' => $totals,
    //     'reportGenerated' => true,
    //     'startDate' => $request->input('start_date'),
    //     'endDate' => $request->input('end_date'),
    // ];

    // Retourner la vue unique avec toutes les données
    return view('Tresor.journaltresorerie', array_merge($baseData, ));
}

    public function create()
    {
        $currentCompanyId = $this->getCurrentCompanyId();

        // S'assurer que le companyId est valide avant de requêter le plan comptable
        if (is_null($currentCompanyId)) {
             $comptesCinq = collect();
        } else {
             // CORRECTION : Ajouter le filtre pour les comptes de classe 5
            $comptesCinq = PlanComptable::where('company_id', $currentCompanyId)
                ->where('numero_de_compte', 'like', '5%')
                ->orderBy('numero_de_compte')
                ->get();
        }

        return view('Tresor.journaltresorerie', compact('comptesCinq'));
    }


    // Enregistre une nouvelle trésorerie dans la base de données
    public function store(Request $request)
    {
        // Validation des données
        $validatedData = $request->validate([
            'code_journal' => 'required|string|unique:tresorerie,code_journal', // Assurez-vous que le nom du tableau est 'tresoreries' et non 'tresorerie'
            'intitule' => 'required|string',
            'traitement_analytique' => 'nullable|in:oui,non',
            'compte_de_contrepartie' => 'required|exists:plan_comptables,numero_de_compte',
            'rapprochement_sur' => 'nullable|in:automatique,manuel',
            'poste_tresorerie' => 'nullable|string',
            'type_flux' => 'nullable|string',
        ]);

        $user = Auth::user();
        $currentCompanyId = $this->getCurrentCompanyId();

        if (is_null($currentCompanyId)) {
            // Gérer l'erreur si le Super Admin n'a pas sélectionné de compagnie active
            return back()->with('error', 'Veuillez sélectionner une compagnie active avant de créer un journal.');
        }

        // Ajout automatique de user_id et company_id
        $validatedData['user_id'] = $user->id;
        $validatedData['company_id'] = $currentCompanyId;

        // Création de la trésorerie
        Tresoreries::create($validatedData);

        return redirect()->route('indextresorerie')->with('success', 'Trésorerie créée avec succès');
    }

    // Affiche les détails d'une trésorerie spécifique
    public function show($id)
    {
        $tresorerie = Tresoreries::where('company_id', $this->getCurrentCompanyId())->findOrFail($id);
        return view('Tresor.journaltresorerie', compact('tresorerie'));
    }

    // Affiche le formulaire pour modifier une trésorerie existante
    public function edit($id)
    {
        $tresorerie = Tresoreries::where('company_id', $this->getCurrentCompanyId())->findOrFail($id);
        $currentCompanyId = $this->getCurrentCompanyId();

        if (is_null($currentCompanyId)) {
             $comptesClasse5 = collect();
        } else {
             // Ajouter le filtre pour les comptes de classe 5
            $comptesClasse5 = PlanComptable::where('company_id', $currentCompanyId)
                ->where('numero_de_compte', 'like', '5%')
                ->orderBy('numero_de_compte')
                ->get();
        }

        return view('editresorerie', compact('tresorerie', 'comptesClasse5'));
    }

    // Met à jour une trésorerie existante
    public function update(Request $request, $id)
    {
        // Seulement une trésorerie de l'entreprise consultée : 404 sinon.
        $tresorerie = Tresoreries::where('company_id', $this->getCurrentCompanyId())->findOrFail($id);
        // Validation des données
        $validatedData = $request->validate([
            'code_journal' => 'required|string|unique:tresorerie,code_journal,' . $id . ',id', // Assurez-vous que le nom du tableau est 'tresoreries'
            'intitule' => 'required|string',
            'traitement_analytique' => 'nullable|in:oui,non',
            'compte_de_contrepartie' => 'required|exists:plan_comptables,numero_de_compte',
            'rapprochement_sur' => 'nullable|in:automatique,manuel',
            'poste_tresorerie' => 'nullable|string',
            'type_flux' => 'nullable|string',
        ]);

        // $user = Auth::user();
        // $companyId = ($user->role === 'super_admin') ? session('active_company_id') : $user->company_id;

        // if (is_null($companyId)) {
        //     return back()->with('error', 'Veuillez sélectionner une compagnie active pour effectuer la mise à jour.');
        // }

        // Ajout automatique de user_id et company_id
        //  $validatedData['user_id'] = $user->id;
        // $validatedData['company_id'] = $companyId;

        // Mise à jour de la trésorerie

        $tresorerie->update($validatedData);

        return redirect()->route('indextresorerie')->with('success', 'Trésorerie mise à jour avec succès');
    }

    // pour charger les données par défaut dans le journal de trésorerie
    public function loadDefaultTresorerie(Request $request)
    {
        // 1. Définir les données par défaut
        $defaultJournals = [
            // Assurez-vous que les codes comptables sont cohérents avec votre PlanComptable
            ['code_journal' => 'BQ', 'intitule' => 'Banque', 'compte_de_contrepartie' => '512000'],
            ['code_journal' => 'CS', 'intitule' => 'Caisse', 'compte_de_contrepartie' => '530000'],
        ];

        $user = Auth::user();
        $currentCompanyId = $this->getCurrentCompanyId();

        if (is_null($currentCompanyId)) {
             return back()->with('error', 'Veuillez sélectionner une compagnie active pour charger les journaux par défaut.');
        }

        foreach ($defaultJournals as $journalData) {
            // Vérifier si un journal avec le même code existe déjà pour cette compagnie.
            $exists = Tresoreries::where('company_id', $currentCompanyId)
                                 ->where('code_journal', $journalData['code_journal'])
                                 ->exists();

            // compte_de_contrepartie est l'identifiant d'un compte : on prend
            // celui de cette société (le numéro brut servait d'identifiant et
            // pouvait désigner le compte d'une autre société, ou aucun : 500).
            $compte = \App\Models\PlanComptable::withoutGlobalScopes()
                ->where('company_id', $currentCompanyId)
                ->where('numero_de_compte', 'like', substr($journalData['compte_de_contrepartie'], 0, 3) . '%')
                ->orderBy('numero_de_compte')
                ->first();
            if (!$compte) {
                continue;
            }
            $journalData['compte_de_contrepartie'] = $compte->id;

            if (!$exists) {
                Tresoreries::create([
                    'company_id' => $currentCompanyId,
                    'user_id' => $user->id, // Il est bon d'associer la création à l'utilisateur
                    'code_journal' => $journalData['code_journal'],
                    'intitule' => $journalData['intitule'],
                    'traitement_analytique' => 'non', // Valeur par défaut si non spécifié
                    'compte_de_contrepartie' => $journalData['compte_de_contrepartie'],
                    'rapprochement_sur' => 'manuel', // Valeur par défaut si non spécifié
                ]);
            }
        }

        return redirect()->route('indextresorerie')->with('success', 'Les journaux de trésorerie par défaut ont été chargés avec succès.');
    }

    // Supprime une trésorerie
    public function destroy($id)
    {
        $user = Auth::user();

    if ($user->role !== 'admin' && $user->role !== 'super_admin') {
        // Option 1 : Rediriger avec un message d'erreur clair
        return redirect()->route('indextresorerie')->with('error', 'Vous n\'êtes pas autorisé à supprimer une trésorerie.');
    }
        $tresorerie = Tresoreries::where('company_id', $this->getCurrentCompanyId())->findOrFail($id);

        $tresorerie->delete();

        return redirect()->route('indextresorerie')->with('success', 'Trésorerie supprimée avec succès');
    }


private function getCashFlowCalculation($companyId, Request $request)
{


    // 1. Définition des Dates (Utilise Carbon)

    $startDate = $request->input('start_date')
    ? Carbon::parse($request->input('start_date'))->startOfDay()
    : Carbon::now()->startOfMonth()->startOfDay();

    // Date de fin du rapport : Dernier jour du mois en cours
    // Utilise la date fournie, ou la fin du mois courant si vide.
    $endDate = $request->input('end_date')
    ? Carbon::parse($request->input('end_date'))->endOfDay()
    : Carbon::now()->endOfMonth()->endOfDay();

    // debug (à retirer plus tard)
    //  dd($startDate->toDateString(), $endDate->toDateString());


    // 2. Récupérer TOUS les Comptes de Trésorerie (Classe 5) pour cette compagnie.
    $comptesTresorerie = PlanComptable::where('company_id', $companyId)
        ->where('numero_de_compte', 'like', '5%')
        ->orderBy('numero_de_compte')
        ->pluck('numero_de_compte','id')
        ->toArray();

    $cashFlowData = [];
    $totalSoldeInitial = 0;
    $totalEncaissements = 0;
    $totalDecaissements = 0;
    $totalSoldeFinal = 0;

    // Si des comptes sont trouvés, exécute la logique réelle
    if (!empty($comptesTresorerie)) {

        // 3. Calculer les flux pour chaque compte de trésorerie
        foreach ($comptesTresorerie as $compteId => $compteNumero) {

            // Calcul du Solde Initial (Débit - Crédit AVANT la date de début)
            $soldeInitialDebit = EcritureComptable::where('plan_comptable_id', $compteId)
                ->where('date', '<', $startDate)
                ->sum('debit');

            $soldeInitialCredit = EcritureComptable::where('plan_comptable_id', $compteId)
                ->where('date', '<', $startDate)
                ->sum('credit');

            $soldeInitial = $soldeInitialDebit - $soldeInitialCredit;


            // Calcul des Encaissements (Débits PENDANT la période de rapport)
            $encaissements = EcritureComptable::where('plan_comptable_id', $compteId)
                ->whereBetween('date', [$startDate, $endDate])
                ->sum('debit');

            // Calcul des Décaissements (Crédits PENDANT la période de rapport)
            $decaissements = EcritureComptable::where('plan_comptable_id', $compteId)
                ->whereBetween('date', [$startDate, $endDate])
                ->sum('credit');

            // Calcul du Solde Final
            $soldeFinal = $soldeInitial + $encaissements - $decaissements;

            $cashFlowData[] = [
                'compte' => $compteNumero,
                // Assurez-vous d'utiliser number_format pour le formatage
                'solde_initial' => number_format($soldeInitial, 2, ',', ' ') . ' F',
                'encaissements' => number_format($encaissements, 2, ',', ' ') . ' F',
                'decaissements' => number_format($decaissements, 2, ',', ' ') . ' F',
                'solde_final' => number_format($soldeFinal, 2, ',', ' ') . ' F',
            ];

            // Agrégation pour le Total
            $totalSoldeInitial += $soldeInitial;
            $totalEncaissements += $encaissements;
            $totalDecaissements += $decaissements;
            $totalSoldeFinal += $soldeFinal;
        }

    } else {
        // Gestion du cas où aucun compte Trésorerie n'est trouvé
        $cashFlowData[] = [
            'compte' => 'Aucun compte Trésorerie (Classe 5) trouvé',
            'solde_initial' => '0,00 F',
            'encaissements' => '0,00 F',
            'decaissements' => '0,00 F',
            'solde_final' => '0,00 F',
        ];
    }

    // Initialisation et formatage des totaux
    $totals = [
        'total_solde_initial' => number_format($totalSoldeInitial, 2, ',', ' ') . ' F',
        'total_encaissements' => number_format($totalEncaissements, 2, ',', ' ') . ' F',
        'total_decaissements' => number_format($totalDecaissements, 2, ',', ' ') . ' F',
        'total_solde_final' => number_format($totalSoldeFinal, 2, ',', ' ') . ' F',
    ];

    // Retourne les données de flux et les totaux
    return [$cashFlowData, $totals];
}





// Fichier : TresorerieController.php

public function previewCashFlowPdf(Request $request)
{
    ini_set('max_execution_time', 300);
    ini_set('memory_limit', '512M');

    $currentCompanyId = $this->getCurrentCompanyId();

    if (is_null($currentCompanyId)) {
        return response('Veuillez sélectionner une compagnie active.', 400);
    }

    list($cashFlowData, $totals) = $this->getCashFlowCalculation($currentCompanyId, $request);

    $startDate = $request->input('start_date');
    $endDate = $request->input('end_date');

    // 3. Charger la vue Blade pour le PDF
    $data = compact('cashFlowData', 'totals', 'startDate', 'endDate');

    // Décommenter et utiliser la logique PDF ci-dessous :
    try {
        // Assurez-vous d'utiliser la bonne vue (Tresor.plan_tresorerie_pdf semble correct)
        $pdf = Pdf::loadView('Tresor.cashflow_pdf', $data);


        // Aperçu rangé hors du dossier public, nom aléatoire, route authentifiée.
        $fileName = \App\Support\RapportPrive::enregistrer($pdf->output(), (int) $currentCompanyId, 'pdf');
        $url = \App\Support\RapportPrive::url($fileName);

        return response()->json([
            'success' => true,
            'url' => $url
        ]);

    } catch (\Exception $e) {

        // Loggez l'erreur pour la déboguer si elle survient après ce changement
        Log::error("Erreur lors de la génération du PDF (Trésorerie): " . $e->getMessage());


        return response()->json(['error' => 'Erreur serveur lors de la génération du PDF: ' . $e->getMessage()], 500);
    }
}
public function generatePdf(Request $request)
{
    ini_set('max_execution_time', 300);
    ini_set('memory_limit', '512M');

    $currentCompanyId = $this->getCurrentCompanyId();

    if (is_null($currentCompanyId)) {
        // Retourne à la page précédente avec une erreur si pas de compagnie
        return back()->with('error', 'Veuillez sélectionner une compagnie active.');
    }

    try {
        // 1. Récupérer les données de calcul via la méthode utilitaire
        // Elle utilise la Request pour les dates
        list($cashFlowData, $totals) = $this->getCashFlowCalculation($currentCompanyId, $request);

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        
        // Récupérer le nom de la compagnie
        $company = \App\Models\Company::find($currentCompanyId);
        $companyName = $company ? $company->name : 'Compagnie inconnue';

        // 2. Charger la vue Blade avec les données
        $data = compact('cashFlowData', 'totals', 'startDate', 'endDate', 'companyName');
        $pdf = Pdf::loadView('Tresor.cashflow_pdf', $data); // Assurez-vous que la vue 'cashflow_pdf' existe

        // 3. Retourner la réponse en streaming
        $fileName = 'plan_tresorerie_' . Carbon::now()->format('Ymd') . '.pdf';

        // La méthode stream() force le navigateur à afficher le contenu PDF dans l'onglet actuel
        return $pdf->stream($fileName);

    } catch (\Exception $e) {
        Log::error("Erreur lors du streaming du PDF (Trésorerie): " . $e->getMessage());
        return back()->with('error', 'Erreur lors de la génération du PDF. Consultez les logs pour plus de détails.');
    }
}

// FIN de la méthode - suppression du bloc try/catch avec dd()
}
