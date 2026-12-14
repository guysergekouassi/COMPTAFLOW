<?php

namespace App\Http\Controllers\Compte;
use App\Http\Controllers\Controller;
use App\Models\tresoreries\Tresoreries;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Company;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

use App\Models\PlanComptable;
use App\Models\ExerciceComptable;
// Assurez-vous que ces modèles existent pour les KPI
use App\Models\CompteTresorerie;
use App\Models\MouvementTresorerie;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use App\Models\EcritureComptable;

use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use App\Traits\HandlesTreasuryPosts;

class PosteTresorController extends Controller
{
    use HandlesTreasuryPosts;
// Fichier : PosteTresorController.php (Méthode index() mise à jour)

    public function index(){
        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);

        // 1. Démarrez la requête de base pour les comptes de classe 5
        $query = PlanComptable::whereRaw("CAST(numero_de_compte AS CHAR) LIKE '5%'")
            ->where('company_id', $companyId)
            ->orderBy('numero_de_compte');

        // 2. Exécuter la requête pour obtenir les comptes de classe 5 de la compagnie
        $comptes5 = $query
            ->groupBy('numero_de_compte', 'intitule')
            ->selectRaw('MIN(id) as id, numero_de_compte, intitule')
            ->orderBy('numero_de_compte')
            ->get();

        // 3. Récupération des postes de trésorerie de la compagnie
        $comptes = CompteTresorerie::where('company_id', $companyId)
            ->with('category')
            ->get();
        $postesTresorerie = $comptes;

        $tftRequired = [
            'I. Flux de trésorerie des activités opérationnelles',
            'II. Flux de trésorerie des activités d\'investissement',
            'III. Flux de trésorerie des activités de financement',
        ];

        $categories = \App\Models\TreasuryCategory::where('company_id', $companyId)
            ->whereIn('name', $tftRequired)
            ->orderBy('name')
            ->get();

        // Auto-réparation pour les entreprises existantes
        if ($categories->count() < 3) {
            foreach ($tftRequired as $catName) {
                \App\Models\TreasuryCategory::firstOrCreate([
                    'company_id' => $companyId,
                    'name' => $catName
                ]);
            }
            // Re-fetch après création
            $categories = \App\Models\TreasuryCategory::where('company_id', $companyId)
                ->whereIn('name', $tftRequired)
                ->orderBy('name')
                ->get();
        }

        // 5. Passer toutes les listes à la vue
        // Lignes de trésorerie sans poste sur l'exercice : la ligne « Non affecté » du plan mensuel.
        [$naDebut, $naFin] = $this->periodeDemandee(request(), $companyId);
        $nonAffectes = [
            'nombre' => $this->nonAffectesQuery($companyId, $naDebut, $naFin)->count(),
            'debut' => $naDebut,
            'fin' => $naFin,
            'url' => route('postetresorerie.non_affectes', ['start_date' => $naDebut, 'end_date' => $naFin]),
        ];

        return view('Poste.posteTresor' , compact('comptes', 'postesTresorerie', 'comptes5', 'categories', 'nonAffectes'));
    }









   public function create()
    {
        $user = Auth::user();
        $companyId = ($user->role === 'super_admin') ? session('active_company_id') : $user->company_id;

        // Logique corrigée
        $query = PlanComptable::where('numero_de_compte', 'like', '5%')
            ->orderBy('numero_de_compte');

        if (!is_null($companyId)) {
            $query->where('company_id', $companyId);
        }

        $comptesComptablesClasse5 = $query->get(['id', 'intitule', 'numero_de_compte']);

        // Cette route n'est plus utilisée pour afficher le formulaire si tout est géré par la modal index.
        return view('Poste.createPoste', compact('comptesComptablesClasse5'));
    }




   public function show(CompteTresorerie $compte)
    {
        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);

        $comptes = CompteTresorerie::where('company_id', $companyId)
            ->with('category')
            ->get();
        $postesTresorerie = $comptes;
        
        // S'assurer que le compte appartient à la compagnie
        if ($compte->company_id != $companyId) {
            return redirect()->route('postetresorerie.index')->with('error', 'Accès non autorisé.');
        }

        $mouvements = $compte->mouvements()->orderBy('date_mouvement', 'desc')->paginate(20);

        $tftRequired = [
            'I. Flux de trésorerie des activités opérationnelles',
            'II. Flux de trésorerie des activités d\'investissement',
            'III. Flux de trésorerie des activités de financement',
        ];

        $categories = \App\Models\TreasuryCategory::where('company_id', $companyId)
            ->whereIn('name', $tftRequired)
            ->orderBy('name')
            ->get();

        // Auto-réparation pour les entreprises existantes
        if ($categories->count() < 3) {
            foreach ($tftRequired as $catName) {
                \App\Models\TreasuryCategory::firstOrCreate([
                    'company_id' => $companyId,
                    'name' => $catName
                ]);
            }
            // Re-fetch après création
            $categories = \App\Models\TreasuryCategory::where('company_id', $companyId)
                ->whereIn('name', $tftRequired)
                ->orderBy('name')
                ->get();
        }

        return view('Poste.posteTresor', compact('comptes','compte', 'mouvements', 'postesTresorerie', 'categories'));
    }










    public function storeMouvement(Request $request)
    {
        // 1. Validation des données
        $request->validate([
            'compte_id' => 'required|exists:compte_tresoreries,id',
            'date_mouvement' => 'required|date',
            'libelle' => 'required|string|max:255',
            'type_mouvement' => 'required|in:encaissement,decaissement',
            'montant' => 'required|numeric|min:0.01',
            'reference_piece' => 'nullable|string|max:100',
        ]);

        // 2. Préparation des montants Débit/Crédit
        $montant = $request->input('montant');
        $isEncaissement = $request->input('type_mouvement') === 'encaissement';

        $debit = $isEncaissement ? null : $montant;
        $credit = $isEncaissement ? $montant : null;

        // 3. Création du Mouvement de Trésorerie
        $mouvement = MouvementTresorerie::create([
            'compte_tresorerie_id' => $request->input('compte_id'),
            'date_mouvement' => $request->input('date_mouvement'),
            'libelle' => $request->input('libelle'),
            'reference_piece' => $request->input('reference_piece'),
            'montant_debit' => $debit,
            'montant_credit' => $credit,
        ]);

        // 4. Mise à jour du Solde Actuel du Compte
        $compte = CompteTresorerie::find($request->input('compte_id'));

        if ($isEncaissement) {
            $compte->solde_actuel += $montant;
        } else {
            $compte->solde_actuel -= $montant;
        }

        $compte->save();

        return redirect()->route('postetresorerie.index')
                         ->with('success', 'Mouvement de trésorerie enregistré avec succès.');
    }










    // Méthode pour l'enregistrement d'un NOUVEAU POSTE de trésorerie (Route: postetresorerie.store_poste)
    public function storeCompteTresorerie(Request $request)
    {
        if (!auth()->user()->hasPermission('admin.config.tresorerie_posts')) {
            abort(403);
        }

        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:treasury_categories,id',
            'syscohada_line_id' => 'nullable|string|max:50',
        ]);

        // Vérification d'unicité par compagnie
        $exists = CompteTresorerie::where('company_id', $companyId)
            ->where('name', $validated['name'])
            ->exists();

        if ($exists) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => "Le poste '{$validated['name']}' existe déjà pour cette entreprise."], 422);
            }
            return redirect()->back()->with('error', "Le poste '{$validated['name']}' existe déjà pour cette entreprise.");
        }

        $compte = CompteTresorerie::create([
            'name' => $validated['name'],
            'category_id' => $validated['category_id'],
            'syscohada_line_id' => $validated['syscohada_line_id'] ?? null,
            'company_id' => $companyId,
            'solde_initial' => 0,
            'solde_actuel' => 0,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Poste de trésorerie créé avec succès.',
                'id' => $compte->id,
                'name' => $compte->name,
                'category_name' => $compte->category->name ?? ''
            ]);
        }

        return redirect()->route('postetresorerie.index')
                         ->with('success', 'Poste de trésorerie créé avec succès.');
    }

    // Méthode rapide pour l'enregistrement via AJAX (In-Place)
    public function storeQuickAJAX(Request $request)
    {
        if (!auth()->user()->hasPermission('admin.config.tresorerie_posts')) {
            return response()->json(['success' => false, 'error' => 'Permission refusée'], 403);
        }

        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:treasury_categories,id',
            'ecriture_id' => 'nullable|exists:ecriture_comptables,id',
            'syscohada_line_id' => 'nullable|string|max:50',
        ]);

        // Vérification d'unicité par compagnie
        $existingPost = CompteTresorerie::where('company_id', $companyId)
            ->where('name', $validated['name'])
            ->first();

        if ($existingPost) {
            $compte = $existingPost;
            // Optionnel : Mettre à jour le syscohada_line_id si fourni et différent ? 
            // Pour l'instant, on suppose que le quick edit sert aussi à mettre à jour.
            if (isset($validated['syscohada_line_id'])) {
                $compte->update(['syscohada_line_id' => $validated['syscohada_line_id']]);
            }
        } else {
            $compte = CompteTresorerie::create([
                'name' => $validated['name'],
                'category_id' => $validated['category_id'],
                'syscohada_line_id' => $validated['syscohada_line_id'] ?? null,
                'company_id' => $companyId,
                'solde_initial' => 0,
                'solde_actuel' => 0,
            ]);
        }

        // Si ecriture_id est fourni, on lie l'écriture au poste
        if (!empty($validated['ecriture_id'])) {
            $ecriture = EcritureComptable::find($validated['ecriture_id']);
            if ($ecriture && $ecriture->company_id == $companyId) {
                $ecriture->update(['poste_tresorerie_id' => $compte->id]);
            }
        }

        return response()->json([
            'success' => true,
            'id' => $compte->id,
            'name' => $compte->id == ($existingPost->id ?? null) ? $compte->name : $compte->name,
            'category_name' => $compte->category->name ?? '',
            'category_id' => $compte->category_id,
            'syscohada_line_id' => $compte->syscohada_line_id,
            'message' => 'Poste de trésorerie enregistré avec succès'
        ]);
    }

    public function update(Request $request, CompteTresorerie $compte)
    {
        if (!auth()->user()->hasPermission('admin.config.tresorerie_posts')) {
            abort(403);
        }

        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);

        if ($compte->company_id != $companyId) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:treasury_categories,id',
            'syscohada_line_id' => 'nullable|string|max:50',
        ]);

        // Vérification d'unicité par compagnie
        $exists = CompteTresorerie::where('company_id', $companyId)
            ->where('name', $validated['name'])
            ->where('id', '!=', $compte->id)
            ->exists();

        if ($exists) {
            return redirect()->back()->with('error', "Un autre poste de trésorerie porte déjà le nom '{$validated['name']}'.");
        }

        $compte->update([
            'name' => $validated['name'],
            'category_id' => $validated['category_id'],
            'syscohada_line_id' => $validated['syscohada_line_id'] ?? null,
        ]);

        return redirect()->route('postetresorerie.index')
                         ->with('success', 'Poste de trésorerie "' . $compte->name . '" mis à jour avec succès.');
    }

    /**
     * Répare rétroactivement les liens manquants pour les écritures de classe 5
     */
    public function repairLinks(Request $request)
    {
        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);
        
        $ecritures = EcritureComptable::where('company_id', $companyId)
            ->whereHas('planComptable', function($q) {
                $q->where('numero_de_compte', 'like', '5%');
            })
            ->whereNull('poste_tresorerie_id')
            ->get();
            
        $fixedCount = 0;
        foreach ($ecritures as $ecriture) {
            $posteId = $this->resolveTreasuryPost($companyId, $ecriture->plan_comptable_id);
            if ($posteId) {
                $ecriture->update(['poste_tresorerie_id' => $posteId]);
                $fixedCount++;
            }
        }
        
        return redirect()->back()->with('success', "$fixedCount écritures ont été liées à un poste de trésorerie.");
    }

    public function deleteCompteTresorerie($id)
    {
        try {
            $user = Auth::user();
            $companyId = session('current_company_id', $user->company_id);
            $poste = CompteTresorerie::where('company_id', $companyId)->findOrFail($id);

            // Vérifier s'il y a des mouvements ou des écritures liés
            if ($poste->mouvements()->count() > 0 || $poste->ecritures()->count() > 0) {
                return redirect()->back()->with('error', 'Impossible de supprimer ce poste car il contient des mouvements ou des écritures comptables.');
            }

            $poste->delete();
            return redirect()->route('postetresorerie.index')->with('success', 'Poste de trésorerie supprimé avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erreur lors de la suppression : ' . $e->getMessage());
        }
    }



// ─── Tableau mensuel des flux par poste : CSV, aperçu, PDF ───────────────────

private function entrepriseCourante(): ?int
{
    $user = Auth::user();
    $id = session('current_company_id', $user->company_id);
    return $id ? (int) $id : null;
}

public function exportCashFlowCsv(Request $request)
{
    $companyId = $this->entrepriseCourante();
    if (is_null($companyId)) {
        return back()->with('error', 'Veuillez sélectionner une entreprise avant d\'exporter.');
    }

    [$startDate, $endDate] = $this->periodeDemandee($request, $companyId);
    $data = $this->getMonthlyCashFlowData($companyId, $startDate, $endDate);
    $periods = $data['periods'];

    $rows = [];
    $ligne = function ($nom, $valeurs = [], $total = '') use (&$rows, $periods) {
        $rows[] = array_merge([$nom], $valeurs ?: array_fill(0, count($periods), ''), [$total]);
    };
    $details = function (array $flux) use ($ligne) {
        foreach ($flux as $f) $ligne($f['name'], $f['data'], $f['total']);
    };

    $ligne('1. Flux de trésorerie des activités opérationnelles');
    $details($data['incomes']);
    $ligne('Total des encaissements', $data['totalEncaissementsByPeriod'], $data['grandTotalEncaissements']);
    $ligne('Décaissements');
    $details($data['productionExpenses']);
    $details($data['otherExpenses']);
    $ligne('Total des décaissements', $data['totalDecaissementsByPeriod'], $data['grandTotalDecaissements']);
    $ligne('Solde net des opérations', $data['netCashFlowByPeriod'], $data['grandNetCashFlow']);

    $ligne('2. Flux de trésorerie des activités d\'investissement');
    $details($data['investmentFlow']['incomes']);
    $details($data['investmentFlow']['expenses']);
    $ligne('Solde net d\'investissement', $data['investmentTotals']['netByPeriod'], $data['investmentTotals']['grandNet']);

    $ligne('3. Flux de trésorerie des activités de financement');
    $details($data['financingFlow']['incomes']);
    $details($data['financingFlow']['expenses']);
    $ligne('Solde net de financement', $data['financingTotals']['netByPeriod'], $data['financingTotals']['grandNet']);

    $na = $data['nonAffecte'];
    $ligne('Mouvements de trésorerie sans poste');
    $ligne('Non affecté - encaissements', $na['encaissements'], $na['total_encaissements']);
    $ligne('Non affecté - décaissements', $na['decaissements'], $na['total_decaissements']);
    $ligne('Non affecté', $na['net'], $na['total_net']);

    $ligne('Variation nette de trésorerie (1+2+3+non affecté)', $data['formattedVariationGlobale'], number_format($data['grandVariationGlobale'], 2, ',', ' '));

    $handle = fopen('php://temp', 'r+');
    fwrite($handle, "\xEF\xBB\xBF");
    fputcsv($handle, array_merge(['Flux de trésorerie'], $periods, ['Total']), ';');
    foreach ($rows as $row) {
        // « 1 000,00 » -> « 1000.00 », « — » -> vide : nombres lisibles par un tableur.
        fputcsv($handle, array_map(function ($v) {
            $v = str_replace(["\u{202F}", "\u{00A0}", '—'], ['', '', ''], (string) $v);
            $n = str_replace([' ', ','], ['', '.'], $v);
            return is_numeric($n) ? $n : $v;
        }, $row), ';');
    }
    rewind($handle);
    $csv = stream_get_contents($handle);
    fclose($handle);

    return response($csv, 200, [
        'Content-Type' => 'text/csv; charset=UTF-8',
        'Content-Disposition' => 'attachment; filename="Flux_Tresorerie_Mensuel_' . now()->format('Ymd_His') . '.csv"',
    ]);
}

public function previewCashFlowPdf(Request $request)
{
    ini_set('max_execution_time', 300);
    ini_set('memory_limit', '512M');

    $companyId = $this->entrepriseCourante();
    if (is_null($companyId)) {
        return response()->json(['success' => false, 'error' => 'Veuillez sélectionner une entreprise.'], 400);
    }

    try {
        [$startDate, $endDate] = $this->periodeDemandee($request, $companyId);
        $data = $this->getMonthlyCashFlowData($companyId, $startDate, $endDate);
        $data['companyName'] = Company::find($companyId)->company_name ?? null;
        $pdf = Pdf::loadView('Tresor.cashflow_pdf', $data)->setPaper('a4', 'landscape');

        $directory = public_path('previews');
        if (!file_exists($directory)) {
            mkdir($directory, 0777, true);
        }
        $fileName = 'preview_tresorerie_' . uniqid() . '.pdf';
        $pdf->save($directory . '/' . $fileName);

        return response()->json(['success' => true, 'url' => asset('previews/' . $fileName)]);
    } catch (\Exception $e) {
        Log::error('Aperçu du plan de trésorerie : ' . $e->getMessage());
        return response()->json(['success' => false, 'error' => 'Erreur lors de la génération de l\'aperçu.'], 500);
    }
}

public function generatePdf(Request $request)
{
    ini_set('max_execution_time', 300);
    ini_set('memory_limit', '512M');

    $companyId = $this->entrepriseCourante();
    if (is_null($companyId)) {
        return back()->with('error', 'Veuillez sélectionner une entreprise.');
    }

    try {
        [$startDate, $endDate] = $this->periodeDemandee($request, $companyId);
        $data = $this->getMonthlyCashFlowData($companyId, $startDate, $endDate);
        $data['companyName'] = Company::find($companyId)->company_name ?? null;
        $pdf = Pdf::loadView('Tresor.cashflow_pdf', $data)->setPaper('a4', 'landscape');

        return $pdf->stream('plan_tresorerie_' . Carbon::now()->format('Ymd') . '.pdf');
    } catch (\Exception $e) {
        Log::error('PDF du plan de trésorerie : ' . $e->getMessage());
        return back()->with('error', 'Erreur lors de la génération du PDF.');
    }
}

/**
 * Lignes de trésorerie (classe 5) de la période sans poste : la ligne
 * « Non affecté » du tableau mensuel, à affecter ici.
 */
public function nonAffectes(Request $request)
{
    $companyId = $this->entrepriseCourante();
    abort_if(is_null($companyId), 403);

    [$startDate, $endDate] = $this->periodeDemandee($request, $companyId);
    $base = $this->nonAffectesQuery($companyId, $startDate, $endDate);

    $totaux = (clone $base)->selectRaw('COUNT(*) as n, COALESCE(SUM(debit),0) as d, COALESCE(SUM(credit),0) as c')->first();
    $lignes = (clone $base)
        ->with(['planComptable:id,numero_de_compte,intitule', 'codeJournal:id,code_journal'])
        ->orderBy('date')->orderBy('id')
        ->paginate(50)
        ->withQueryString();

    $postes = CompteTresorerie::with('category')->where('company_id', $companyId)->orderBy('name')->get();
    $categories = \App\Models\TreasuryCategory::where('company_id', $companyId)->orderBy('name')->get();
    $peutAffecter = Auth::user()->hasPermission('admin.config.tresorerie_posts');

    return view('Poste.non_affectes', compact('lignes', 'totaux', 'postes', 'categories', 'startDate', 'endDate', 'peutAffecter'));
}

/**
 * Lignes de trésorerie retenues par le tableau mensuel : les lignes des comptes
 * de classe 5 de l'entreprise sur la période, hors 58 (virements internes, qui
 * ne sont ni des entrées ni des sorties) et 59 (dépréciations) — la même règle
 * que pour la création automatique des postes.
 */
private function lignesTresorerieQuery($companyId, $start, $end)
{
    return EcritureComptable::query()
        ->where('ecriture_comptables.company_id', $companyId)
        ->whereBetween('ecriture_comptables.date', [
            Carbon::parse($start)->toDateString(),
            Carbon::parse($end)->toDateString(),
        ])
        ->whereHas('planComptable', function ($q) use ($companyId) {
            $q->where('company_id', $companyId)
              ->where('numero_de_compte', 'like', '5%')
              ->where('numero_de_compte', 'not like', '58%')
              ->where('numero_de_compte', 'not like', '59%');
        });
}

/**
 * Lignes « non affectées » : classe 5, sans poste ni compte de trésorerie.
 */
private function nonAffectesQuery($companyId, $start, $end)
{
    return $this->lignesTresorerieQuery($companyId, $start, $end)
        ->whereNull('ecriture_comptables.poste_tresorerie_id')
        ->whereNull('ecriture_comptables.compte_tresorerie_id');
}

/**
 * Dates de la période demandée, par défaut l'exercice en cours de l'entreprise
 * (sinon l'année civile).
 */
private function periodeDemandee(Request $request, $companyId): array
{
    $exercice = null;
    if (session('current_exercice_id')) {
        $exercice = ExerciceComptable::where('company_id', $companyId)->find(session('current_exercice_id'));
    }
    $exercice ??= ExerciceComptable::where('company_id', $companyId)->where('is_active', 1)->first();

    $debut = $request->input('start_date') ?: ($exercice ? $exercice->date_debut : now()->startOfYear());
    $fin = $request->input('end_date') ?: ($exercice ? $exercice->date_fin : now()->endOfYear());

    try {
        $debut = Carbon::parse($debut)->toDateString();
        $fin = Carbon::parse($fin)->toDateString();
    } catch (\Throwable $e) {
        $debut = now()->startOfYear()->toDateString();
        $fin = now()->endOfYear()->toDateString();
    }
    if ($debut > $fin) {
        [$debut, $fin] = [$fin, $debut];
    }
    return [$debut, $fin];
}

private function getMonthlyCashFlowData($companyId, $startDate, $endDate)
{
    // 1. Périodes mensuelles
    $start = Carbon::parse($startDate)->startOfDay();
    $end = Carbon::parse($endDate)->endOfDay();
    $periods = [];
    $periodMap = [];
    $current = $start->clone()->startOfMonth();
    $index = 0;
    while ($current->lte($end)) {
        $periodMap[$current->format('Y-m')] = $index++;
        $periods[] = $current->locale('fr')->isoFormat('MMM-YY');
        $current->addMonth();
    }
    $numPeriods = count($periods);
    $zeros = array_fill(0, $numPeriods, 0.0);

    // 2. Postes de l'entreprise et lignes de trésorerie de la période.
    //    Une ligne appartient au poste qu'on lui a affecté (poste_tresorerie_id),
    //    à défaut à son compte de trésorerie (compte_tresorerie_id). Sans l'un ni
    //    l'autre, elle va dans la ligne « Non affecté ».
    $tresoreriePostes = CompteTresorerie::with('category')
        ->where('company_id', $companyId)
        ->get()
        ->keyBy('id');

    $lignes = $this->lignesTresorerieQuery($companyId, $start, $end)
        ->get(['ecriture_comptables.id', 'date', 'debit', 'credit', 'description_operation', 'reference_piece',
               'poste_tresorerie_id', 'compte_tresorerie_id']);

    $flows = [
        'operational' => ['incomes' => [], 'expenses' => []],
        'investment'  => ['incomes' => [], 'expenses' => []],
        'financing'   => ['incomes' => [], 'expenses' => []],
    ];
    $parPoste = [];
    $nonAffecte = ['enc' => $zeros, 'dec' => $zeros, 'nombre' => 0];

    foreach ($lignes as $ligne) {
        $periodKey = $periodMap[Carbon::parse($ligne->date)->format('Y-m')] ?? null;
        if ($periodKey === null) continue;
        $debit = (float) $ligne->debit;
        $credit = (float) $ligne->credit;

        $posteId = $ligne->poste_tresorerie_id ?: $ligne->compte_tresorerie_id;
        $poste = $posteId ? $tresoreriePostes->get($posteId) : null;
        if (!$poste) {
            // Sans poste (ou poste d'une autre entreprise / supprimé) : non affecté.
            $nonAffecte['enc'][$periodKey] += $debit;
            $nonAffecte['dec'][$periodKey] += $credit;
            $nonAffecte['nombre']++;
            continue;
        }

        // Débit d'un compte de trésorerie = encaissement, crédit = décaissement.
        foreach (['incomes' => $debit, 'expenses' => $credit] as $sens => $montant) {
            if ($montant <= 0) continue;
            $cle = $poste->id . '|' . $sens;
            $parPoste[$cle] ??= ['poste' => $poste, 'sens' => $sens, 'totaux' => $zeros, 'details' => []];
            $parPoste[$cle]['totaux'][$periodKey] += $montant;
            $parPoste[$cle]['details'][] = [
                'date' => Carbon::parse($ligne->date)->format('d/m'),
                'description' => $ligne->description_operation,
                'reference' => $ligne->reference_piece,
                'debit' => $debit > 0 ? number_format($debit, 2, ',', ' ') : '0,00',
                'credit' => $credit > 0 ? number_format($credit, 2, ',', ' ') : '0,00',
            ];
        }
    }

    foreach ($parPoste as $groupe) {
        $total = array_sum($groupe['totaux']);
        $flows[$this->familleDuPoste($groupe['poste'])][$groupe['sens']][] = [
            'name' => $groupe['poste']->name,
            'type' => $groupe['poste']->type,
            'data' => $this->formatMonthlyData($groupe['totaux']),
            'total' => number_format($total, 2, ',', ' '),
            'raw_totals' => $groupe['totaux'],
            'details' => $groupe['details'],
            'raw_total' => $total,
        ];
    }
    foreach ($flows as &$famille) {
        usort($famille['incomes'], fn ($a, $b) => strcmp($a['name'], $b['name']));
        usort($famille['expenses'], fn ($a, $b) => strcmp($a['name'], $b['name']));
    }
    unset($famille);

    // 3. Flux opérationnels (présentation détaillée attendue par la vue)
    $incomes = $flows['operational']['incomes'];
    $tempExpenses = $flows['operational']['expenses'];
    if (count($tempExpenses) > 2) {
        $splitPoint = (int) ceil(count($tempExpenses) * 0.7);
        $productionExpenses = array_slice($tempExpenses, 0, $splitPoint);
        $otherExpenses = array_slice($tempExpenses, $splitPoint);
    } else {
        $productionExpenses = $tempExpenses;
        $otherExpenses = [];
    }

    $somme = function (array $rows) use ($zeros) {
        $t = $zeros;
        foreach ($rows as $r) foreach ($r['raw_totals'] as $i => $v) $t[$i] += $v;
        return $t;
    };
    $encOp = $somme($incomes);
    $decOp = $somme($tempExpenses);
    $netOp = array_map(fn ($a, $b) => $a - $b, $encOp, $decOp);

    $investmentFlow = $flows['investment'];
    $financingFlow = $flows['financing'];
    $investmentTotals = $this->calculateFlowTotals($investmentFlow, $numPeriods);
    $financingTotals = $this->calculateFlowTotals($financingFlow, $numPeriods);
    $netInv = array_map(fn ($a, $b) => $a - $b, $somme($investmentFlow['incomes']), $somme($investmentFlow['expenses']));
    $netFin = array_map(fn ($a, $b) => $a - $b, $somme($financingFlow['incomes']), $somme($financingFlow['expenses']));

    // 4. Ligne « Non affecté » : mouvements de classe 5 sans poste.
    $netNa = array_map(fn ($a, $b) => $a - $b, $nonAffecte['enc'], $nonAffecte['dec']);
    $nonAffecte = [
        'nombre' => $nonAffecte['nombre'],
        'encaissements' => $this->formatMonthlyData($nonAffecte['enc']),
        'decaissements' => $this->formatMonthlyData($nonAffecte['dec']),
        'net' => $this->formatMonthlyData($netNa),
        'raw_encaissements' => $nonAffecte['enc'],
        'raw_decaissements' => $nonAffecte['dec'],
        'raw_net' => $netNa,
        'total_encaissements' => number_format(array_sum($nonAffecte['enc']), 2, ',', ' '),
        'total_decaissements' => number_format(array_sum($nonAffecte['dec']), 2, ',', ' '),
        'total_net' => number_format(array_sum($netNa), 2, ',', ' '),
        'url' => route('postetresorerie.non_affectes', [
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
        ]),
    ];

    // 5. Variation nette : les trois familles plus le non affecté, pour que le
    //    tableau retombe sur le mouvement réel des comptes de trésorerie.
    $variationGlobaleByPeriod = [];
    for ($i = 0; $i < $numPeriods; $i++) {
        $variationGlobaleByPeriod[$i] = $netOp[$i] + $netInv[$i] + $netFin[$i] + $netNa[$i];
    }
    $grandVariationGlobale = array_sum($variationGlobaleByPeriod);
    $formattedVariationGlobale = $this->formatTotals($variationGlobaleByPeriod);

    $netCashFlowByPeriod = $this->formatTotals($netOp);
    $grandNetCashFlow = number_format(array_sum($netOp), 2, ',', ' ');
    $totalEncaissementsByPeriod = $this->formatTotals($encOp);
    $totalDecaissementsByPeriod = $this->formatTotals($decOp);
    $grandTotalEncaissements = number_format(array_sum($encOp), 2, ',', ' ');
    $grandTotalDecaissements = number_format(array_sum($decOp), 2, ',', ' ');

    $startDate = $start->toDateString();
    $endDate = $end->toDateString();

    return compact(
        'startDate', 'endDate', 'periods',
        'incomes', 'productionExpenses', 'otherExpenses',
        'totalEncaissementsByPeriod', 'totalDecaissementsByPeriod',
        'grandTotalEncaissements', 'grandTotalDecaissements',
        'netCashFlowByPeriod', 'grandNetCashFlow',
        'investmentFlow', 'investmentTotals',
        'financingFlow', 'financingTotals',
        'nonAffecte',
        'formattedVariationGlobale', 'grandVariationGlobale'
    );
}

/**
 * Famille de flux d'un poste : son type s'il en porte un (anciens postes),
 * sinon sa catégorie (I. opérationnel, II. investissement, III. financement).
 */
private function familleDuPoste($poste): string
{
    $types = [
        'Flux Des Activités Operationnelles' => 'operational',
        'Flux Des Activités Investissement'  => 'investment',
        'Flux Des Activités de Financement'  => 'financing',
    ];
    if (isset($types[$poste->type])) {
        return $types[$poste->type];
    }
    $categorie = trim((string) ($poste->category->name ?? ''));
    if (str_starts_with($categorie, 'III')) return 'financing';
    if (str_starts_with($categorie, 'II')) return 'investment';
    return 'operational';
}

    protected function formatMonthlyData($monthlyData)
    {
        $formatted = [];
        foreach ($monthlyData as $value) {
            $formatted[] = ($value === 0.0) ? '—' : number_format($value, 2, ',', ' ');
        }
        return $formatted;
    }

    /**
     * Méthode utilitaire pour formater les totaux.
     */
    protected function formatTotals($totals)
    {
        $formatted = [];
        foreach ($totals as $total) {
            $formatted[] = number_format($total, 2, ',', ' ');
        }
        return $formatted;
    }

    /**
     * Méthode utilitaire pour calculer et formater le flux net.
     */
    protected function calculateAndFormatNet($incomes, $expenses, $numPeriods)
    {
        $netCashFlowByPeriod = [];
        for ($index = 0; $index < $numPeriods; $index++) {
            $net = $incomes[$index] - $expenses[$index];
            $netCashFlowByPeriod[$index] = number_format($net, 2, ',', ' ');
        }
        return $netCashFlowByPeriod;
    }

    protected function calculateFlowTotals($flowData, $numPeriods)
{
    $incomesByPeriod = array_fill(0, $numPeriods, 0.0);
    $expensesByPeriod = array_fill(0, $numPeriods, 0.0);
    $totalIncome = 0.0;
    $totalExpense = 0.0;

    // Calcul des totaux des Encaissements
    foreach ($flowData['incomes'] as $item) {
        // Déformater les données mensuelles pour le calcul (retirer le formatage '—' ou ' ')
        foreach ($item['data'] as $index => $value) {
            // Utilisation des totaux bruts 'raw_totals' si disponibles, sinon déformatage
            $floatValue = $item['raw_totals'][$index] ?? (float) str_replace([' ', ','], ['', '.'], $value);
            $incomesByPeriod[$index] += $floatValue;
        }
        $totalIncome += $item['raw_total'] ?? (float) str_replace([' ', ','], ['', '.'], $item['total']);
    }

    // Calcul des totaux des Décaissements
    foreach ($flowData['expenses'] as $item) {
        // Déformater les données mensuelles pour le calcul
        foreach ($item['data'] as $index => $value) {
            // Utilisation des totaux bruts 'raw_totals' si disponibles, sinon déformatage
            $floatValue = $item['raw_totals'][$index] ?? (float) str_replace([' ', ','], ['', '.'], $value);
            $expensesByPeriod[$index] += $floatValue;
        }
        $totalExpense += $item['raw_total'] ?? (float) str_replace([' ', ','], ['', '.'], $item['total']);
    }

    // Calcul du Solde Net
    $netByPeriod = [];
    for ($i = 0; $i < $numPeriods; $i++) {
        $net = $incomesByPeriod[$i] - $expensesByPeriod[$i];
        $netByPeriod[$i] = number_format($net, 2, ',', ' ');
    }

    // Formatage des totaux
    return [
        'totalIncomeByPeriod' => $this->formatTotals($incomesByPeriod),
        'totalExpenseByPeriod' => $this->formatTotals($expensesByPeriod),
        'totalIncome' => number_format($totalIncome, 2, ',', ' '),
        'totalExpense' => number_format($totalExpense, 2, ',', ' '),
        'netByPeriod' => $netByPeriod,
        'grandNet' => number_format($totalIncome - $totalExpense, 2, ',', ' '),
    ];
}
}
