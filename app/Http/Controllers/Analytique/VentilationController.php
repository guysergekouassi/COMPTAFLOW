<?php

namespace App\Http\Controllers\Analytique;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PlanComptable;
use App\Models\SectionAnalytique;
use App\Models\RegleVentilation;
use App\Services\Analytique\ComptesAnalytiques;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;

class VentilationController extends Controller
{
    public function rulesIndex()
    {
        $companyId = Session::get('current_company_id') ?? auth()->user()->company_id;
        
        // Les comptes repérés dans les écritures, avec leurs sections : à compléter.
        $analytiques = app(ComptesAnalytiques::class)->liste((int) $companyId);

        $usages = [];
        foreach ($analytiques as $c) {
            $usages[$c['id']] = ['ventilees' => $c['ventilees'], 'sections' => array_map(fn ($x) => [$x['id'], $x['lignes']], $c['sections'])];
        }

        // Comptes 6 et 7, et tout autre compte déjà analytique.
        $accounts = PlanComptable::where('company_id', $companyId)
            ->where(function ($q) use ($analytiques) {
                $q->where('numero_de_compte', 'like', '6%')
                  ->orWhere('numero_de_compte', 'like', '7%')
                  ->orWhereIn('id', array_column($analytiques, 'id'));
            })
            ->orderBy('numero_de_compte')
            ->get();

        $sections = SectionAnalytique::where('company_id', $companyId)->with('axe')->get();

        return view('analytique.regles.index', compact('accounts', 'sections', 'analytiques', 'usages'));
    }

    public function storeRule(Request $request)
    {
        $companyId = Session::get('current_company_id') ?? auth()->user()->company_id;

        $request->validate([
            'plan_comptable_id' => ['required', Rule::exists('plan_comptables', 'id')->where('company_id', $companyId)],
            'ventilations' => 'required|array',
            'ventilations.*.section_id' => ['required', Rule::exists('sections_analytiques', 'id')->where('company_id', $companyId)],
            'ventilations.*.pourcentage' => 'required|numeric|min:0.01|max:100',
        ]);

        // Validate total percentage = 100
        $total = collect($request->ventilations)->sum('pourcentage');
        if (abs($total - 100) > 0.01) {
            return back()->with('error', 'Le total des pourcentages doit être égal à 100%. Actuellement : ' . $total . '%');
        }

        DB::beginTransaction();
        try {
            // Delete existing rules for this account
            RegleVentilation::where('company_id', $companyId)
                ->where('plan_comptable_id', $request->plan_comptable_id)
                ->delete();

            // Create new rules
            foreach ($request->ventilations as $v) {
                RegleVentilation::create([
                    'company_id' => $companyId,
                    'plan_comptable_id' => $request->plan_comptable_id,
                    'section_id' => $v['section_id'],
                    'pourcentage_defaut' => $v['pourcentage']
                ]);
            }

            DB::commit();
            return back()->with('success', 'Règles de ventilation enregistrées avec succès.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur enregistrement règle de ventilation analytique', ['company_id' => $companyId, 'exception' => $e]);
            return back()->with('error', 'Une erreur est survenue lors de l’enregistrement de la règle. Vérifiez les données et réessayez.');
        }
    }
    
    public function getRules($accountId)
    {
        $companyId = Session::get('current_company_id') ?? auth()->user()->company_id;
        
        $rules = DB::table('regles_ventilation')
            ->where('company_id', $companyId)
            ->where('plan_comptable_id', $accountId)
            ->get();
            
        return response()->json([
            'active' => $rules->count() > 0,
            'rules' => $rules
        ]);
    }
}
