<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Auth;
use App\Exports\BalanceTiersExport;
use App\Models\PlanComptable;
use App\Models\PlanTiers;
use App\Models\EcritureComptable;
use App\Models\GrandLivre;
use App\Models\BalanceTiers;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Log;



use App\Models\ExerciceComptable;
use PDF;
use Illuminate\Http\Request;

class BalanceTiersController extends Controller
{
    public function index(Request $request)
    {

        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);

        // Tous les journaux de la compagnie du user
        $PlanTiers = PlanTiers::where('company_id', $companyId)
            ->orderByRaw('SUBSTR(numero_de_tiers, 1, 1) ASC')
            ->orderBy('numero_de_tiers')
            ->get();

        // Récupérer l'exercice en cours (Priorité au CONTEXTE, puis ACTIF)
        $contextExerciceId = session('current_exercice_id');
        $exerciceEnCours = null;

        if ($contextExerciceId) {
            $exerciceEnCours = ExerciceComptable::where('id', $contextExerciceId)
                ->where('company_id', $companyId)
                ->first();
        }

        if (!$exerciceEnCours) {
             $exerciceEnCours = ExerciceComptable::where('company_id', $companyId)
                ->where('is_active', 1)
                ->first();
        }

        if (!$exerciceEnCours) {
            $exerciceEnCours = ExerciceComptable::where('company_id', $companyId)
                ->where('cloturer', 0)
                ->orderBy('date_debut', 'desc')
                ->first();
        }

        // Comme les trois autres états : les documents de l'exercice en cours.
        $Balance = BalanceTiers::where('company_id', $companyId)
            ->when($exerciceEnCours, fn ($q) => $q->whereDate('date_debut', '>=', \Carbon\Carbon::parse($exerciceEnCours->date_debut)->toDateString())
                ->whereDate('date_fin', '<=', \Carbon\Carbon::parse($exerciceEnCours->date_fin)->toDateString()))
            ->orderByDesc('created_at')
            ->get();

        return view('accounting_balance_tiers', compact('PlanTiers', 'Balance', 'exerciceEnCours'));
    }



    // public function generateBalance(Request $request)
    // {
    //     try {
    //         $request->validate([
    //             'date_debut' => 'required|date',
    //             'date_fin' => 'required|date|after_or_equal:date_debut',
    //             'plan_tiers_id_1' => 'required|exists:plan_tiers,id',
    //             'plan_tiers_id_2' => 'required|exists:plan_tiers,id',
    //         ]);

    //         $user = Auth::user();

    //         $compte1 = PlanTiers::findOrFail($request->plan_tiers_id_1);
    //         $compte2 = PlanTiers::findOrFail($request->plan_tiers_id_2);

    //         $min = min($compte1->numero_de_tiers, $compte2->numero_de_tiers);
    //         $max = max($compte1->numero_de_tiers, $compte2->numero_de_tiers);

    //         $comptesIds = PlanTiers::where('company_id', $user->company_id)
    //             ->whereBetween('numero_de_tiers', [$min, $max])
    //             ->pluck('id');

    //         $ecritures = EcritureComptable::with([
    //             'planComptable',
    //             'planTiers',
    //             'codeJournal',
    //             'JournauxSaisis',
    //             'ExerciceComptable',
    //             'user',
    //             'company'
    //         ])
    //             ->where('company_id', $user->company_id)
    //             ->whereIn('plan_tiers_id', $comptesIds)
    //             ->whereBetween('date', [$request->date_debut, $request->date_fin])
    //             ->get();

    //         if ($ecritures->isEmpty()) {
    //             return back()->with('error', 'Aucune écriture trouvée pour cette période.');
    //         }

    //         $titre = "Balances des Tiers";

    //         $filename = 'balance_tiers_' . $compte1->numero_de_tiers . '_' . $compte2->numero_de_tiers . '_' . now()->format('YmdHis') . '.pdf';
    //         $pdf = app('dompdf.wrapper');
    //         $pdf->getDomPDF()->set_option('isPhpEnabled', true);
    //         $pdf->loadView('balance_tiers', [
    //             'company_name' => $user->company->company_name ?? 'Non défini',
    //             'ecritures' => $ecritures,
    //             'date_debut' => $request->date_debut,
    //             'date_fin' => $request->date_fin,
    //             'compte' => $compte1->numero_de_tiers,
    //             'compte_2' => $compte2->numero_de_tiers,
    //             'user' => $user,
    //             'titre' => $titre,
    //         ]);

    //         $pdf->save(public_path('balances_tiers/' . $filename));



    //         BalanceTiers::create([
    //             'date_debut' => $request->date_debut,
    //             'date_fin' => $request->date_fin,
    //             'plan_tiers_id_1' => $request->plan_tiers_id_1,
    //             'plan_tiers_id_2' => $request->plan_tiers_id_2,
    //             'balance_tiers' => $filename,
    //             'user_id' => $user->id,
    //             'company_id' => $companyId,
    //         ]);

    //         return back()->with('success', "PDF balance des Tiers généré avec succès ! ({$ecritures->count()} écritures)");
    //     } catch (\Exception $e) {
    //         return back()->with('error', 'Une erreur est survenue : ' . $e->getMessage());
    //     }
    // }


    public function generateBalance(Request $request)
    {
        $request->validate([
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after_or_equal:date_debut',
            'plan_tiers_id_1' => 'required|exists:plan_tiers,id',
            'plan_tiers_id_2' => 'required|exists:plan_tiers,id',
            'format' => 'nullable|in:pdf,excel,csv' // ✅ ajout du format
        ]);

        try {

            $user = Auth::user();
            // L'entreprise de travail vient de la session (mode switch), pas du
            // profil de l'utilisateur : sinon la balance interroge une autre
            // entreprise et ne trouve aucune écriture.
            $companyId = session('current_company_id', $user->company_id);
            $company = \App\Models\Company::find($companyId);

            $compte1 = PlanTiers::where('company_id', $companyId)->findOrFail($request->plan_tiers_id_1);
            $compte2 = PlanTiers::where('company_id', $companyId)->findOrFail($request->plan_tiers_id_2);

            // Comparaison chaîne : en comparaison numérique, des numéros de tiers
            // de longueurs différentes donneraient de mauvaises bornes.
            $v1 = (string) $compte1->numero_de_tiers;
            $v2 = (string) $compte2->numero_de_tiers;
            $min = strcmp($v1, $v2) < 0 ? $v1 : $v2;
            $max = strcmp($v1, $v2) < 0 ? $v2 : $v1;

            $comptesIds = PlanTiers::where('company_id', $companyId)
                ->where('numero_de_tiers', '>=', $min)
                ->where('numero_de_tiers', '<=', $max)
                ->pluck('id');

            $query = EcritureComptable::with([
                'planComptable',
                'planTiers',
                'codeJournal',
                'JournauxSaisis',
                'ExerciceComptable',
                'user',
                'company'
            ])
                ->where('company_id', $companyId)
                ->whereIn('plan_tiers_id', $comptesIds)
                ->whereBetween('date', [$request->date_debut, $request->date_fin]);

            // Filtrage strict par exercice si le contexte est défini
            if (session()->has('current_exercice_id')) {
                $query->where('exercices_comptables_id', session('current_exercice_id'));
            }

            $ecritures = $query->get();

            $count = $ecritures->count();
            if ($count === 0) {
                return back()->with('error', 'Aucune écriture trouvée pour cette période.');
            }

            // Choix du format
            $format_fichier = $request->format_fichier ?? 'pdf'; // par défaut PDF
            $BalancesPath = \App\Support\RapportsEnregistres::dossier('balances_tiers') . '/';

            // === EXCEL ===
            if ($format_fichier === 'excel') {
                $filename = 'balance_tiers_excel_' . $compte1->numero_de_tiers . '_' . $compte2->numero_de_tiers . '_' . now()->format('YmdHis') . '.xlsx';

                Excel::store(new BalanceTiersExport($ecritures), $filename, 'balances_tiers');

                BalanceTiers::create([
                    'date_debut' => $request->date_debut,
                    'date_fin' => $request->date_fin,
                    'plan_tiers_id_1' => $request->plan_tiers_id_1,
                    'plan_tiers_id_2' => $request->plan_tiers_id_2,
                    'format' => $format_fichier,
                    'balance_tiers' => $filename,
                    'user_id' => $user->id,
                    'company_id' => $companyId,
                ]);

                return back()->with('success', "Excel Balance des Tiers généré avec succès ! ($count écritures)");
            }

            // === CSV ===
            if ($format_fichier === 'csv') {
                $filename = 'balance_tiers_csv_' . $compte1->numero_de_tiers . '_' . $compte2->numero_de_tiers . '_' . now()->format('YmdHis') . '.csv';

                Excel::store(new BalanceTiersExport($ecritures), $filename, 'balances_tiers');

                BalanceTiers::create([
                    'date_debut' => $request->date_debut,
                    'date_fin' => $request->date_fin,
                    'plan_tiers_id_1' => $request->plan_tiers_id_1,
                    'plan_tiers_id_2' => $request->plan_tiers_id_2,
                    'format' => $format_fichier,
                    'balance_tiers' => $filename,
                    'user_id' => $user->id,
                    'company_id' => $companyId,
                ]);

                return back()->with('success', "CSV Balance des Tiers généré avec succès ! ($count écritures)");
            }

            // === PDF ===
            $filename = 'balance_tiers_pdf_' . $compte1->numero_de_tiers . '_' . $compte2->numero_de_tiers . '_' . now()->format('YmdHis') . '.pdf';
            $titre = "Balances des Tiers";

            $pdf = app('dompdf.wrapper');
            $pdf->getDomPDF()->set_option('isPhpEnabled', true);
            $pdf->loadView('balance_tiers', [
                'company_name' => $company->company_name ?? 'Non défini',
                'ecritures' => $ecritures,
                'date_debut' => $request->date_debut,
                'date_fin' => $request->date_fin,
                'compte' => $compte1->numero_de_tiers,
                'compte_2' => $compte2->numero_de_tiers,
                'user' => $user,
                'titre' => $titre,
            ]);

            $pdf->save($BalancesPath . $filename);

            BalanceTiers::create([
                'date_debut' => $request->date_debut,
                'date_fin' => $request->date_fin,
                'plan_tiers_id_1' => $request->plan_tiers_id_1,
                'plan_tiers_id_2' => $request->plan_tiers_id_2,
                'format' => $format_fichier,
                'balance_tiers' => $filename,
                'user_id' => $user->id,
                'company_id' => $companyId,
                
            ]);

            return back()->with('success', "PDF Balance des Tiers généré avec succès ! ($count écritures)");

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération de la balance des tiers : ' . $e->getMessage());
            return back()->with('error', 'Une erreur est survenue lors de la génération de la balance des tiers. ' . $e->getMessage());
        }
    }



    public function previewBalanceTiers(Request $request)
    {
        try {
            $request->validate([
                'date_debut' => 'required|date',
                'date_fin' => 'required|date|after_or_equal:date_debut',
                'plan_tiers_id_1' => 'required|exists:plan_tiers,id',
                'plan_tiers_id_2' => 'required|exists:plan_tiers,id',
            ]);

            $user = Auth::user();
            // L'entreprise de travail vient de la session (mode switch), pas du
            // profil de l'utilisateur : sinon la balance interroge une autre
            // entreprise et ne trouve aucune écriture.
            $companyId = session('current_company_id', $user->company_id);
            $company = \App\Models\Company::find($companyId);

            $compte1 = PlanTiers::where('company_id', $companyId)->findOrFail($request->plan_tiers_id_1);
            $compte2 = PlanTiers::where('company_id', $companyId)->findOrFail($request->plan_tiers_id_2);

            // Comparaison chaîne : en comparaison numérique, des numéros de tiers
            // de longueurs différentes donneraient de mauvaises bornes.
            $v1 = (string) $compte1->numero_de_tiers;
            $v2 = (string) $compte2->numero_de_tiers;
            $min = strcmp($v1, $v2) < 0 ? $v1 : $v2;
            $max = strcmp($v1, $v2) < 0 ? $v2 : $v1;

            $comptesIds = PlanTiers::where('company_id', $companyId)
                ->where('numero_de_tiers', '>=', $min)
                ->where('numero_de_tiers', '<=', $max)
                ->pluck('id');

            $query = EcritureComptable::with([
                'planComptable',
                'planTiers',
                'codeJournal',
                'JournauxSaisis',
                'ExerciceComptable',
                'user',
                'company'
            ])
                ->where('company_id', $companyId)
                ->whereIn('plan_tiers_id', $comptesIds)
                ->whereBetween('date', [$request->date_debut, $request->date_fin]);

            // Filtrage strict par exercice si le contexte est défini
            if (session()->has('current_exercice_id')) {
                $query->where('exercices_comptables_id', session('current_exercice_id'));
            }

            $ecritures = $query->get();

            if ($ecritures->isEmpty()) {
                return back()->with('error', 'Aucune écriture trouvée pour cette période.');
            }

            $titre = "Prévisualisation Balances des Tiers";

            $pdf = app('dompdf.wrapper');
            $pdf->getDomPDF()->set_option('isPhpEnabled', true);
            $pdf->loadView('balance_tiers', [
                'company_name' => $company->company_name ?? 'Non défini',
                'ecritures' => $ecritures,
                'date_debut' => $request->date_debut,
                'date_fin' => $request->date_fin,
                'compte' => $compte1->numero_de_tiers,
                'compte_2' => $compte2->numero_de_tiers,
                'user' => $user,
                'titre' => $titre,
            ]);
            // Aperçu rangé hors du dossier public, nom aléatoire, route
            // authentifiée (il était dans public/previews, nom = l'heure).
            $fileName = \App\Support\RapportPrive::enregistrer($pdf->output(), (int) $companyId, 'pdf');
            $url = \App\Support\RapportPrive::url($fileName);

            return response()->json([
                'success' => true,
                'url' => $url
            ]);
        } catch (\Illuminate\Validation\ValidationException|\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            throw $e; // 422 ou 404 : saisie refusée, tiers d'un autre dossier
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $balance = BalanceTiers::findOrFail($id);
            $filePath = \App\Support\RapportsEnregistres::dossier('balances_tiers') . '/' . $balance->balance_tiers;

            if (File::exists($filePath)) {
                File::delete($filePath);
            }

            $balance->delete();

            return redirect()->back()->with('success', 'Balance des Tiers supprimée avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erreur lors de la suppression : ' . $e->getMessage());
        }
    }


}
