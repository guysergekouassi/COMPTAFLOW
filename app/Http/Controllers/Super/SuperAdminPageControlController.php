<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\SuperAdminPageRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

class SuperAdminPageControlController extends Controller
{
    public function index()
    {
        $sections = [
            'Pilotage' => [], 'Traitement' => [], 'Analytique' => [],
            'Gouvernance' => [], 'Administration' => [], 'Import / Export' => [],
            'Autres' => [],
        ];

        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if (!$name || str_starts_with($name, 'superadmin.pages.') || str_starts_with($name, 'superadmin.ai-credentials.')) continue;
            if (!in_array('GET', $route->methods(), true)) continue;
            if (str_contains($route->uri(), 'api/') || str_contains($name, '.api.') || str_contains($name, 'csrf')) continue;
            $uri = $route->uri();
            if (str_starts_with($uri, 'superadmin/')) continue;

            $section = match (true) {
                str_contains($uri, 'dashboard') || str_starts_with($uri, 'admin/performance') => 'Pilotage',
                str_contains($uri, 'scan') || str_contains($uri, 'ecriture') || str_contains($uri, 'tiers') => 'Traitement',
                str_starts_with($uri, 'analytique') => 'Analytique',
                str_contains($uri, 'habilitation') || str_contains($uri, 'notification') || str_contains($uri, 'audit') => 'Gouvernance',
                str_starts_with($uri, 'admin') || str_contains($uri, 'company') => 'Administration',
                str_contains($uri, 'import') || str_contains($uri, 'export') || str_contains($uri, 'reporting') => 'Import / Export',
                default => 'Autres',
            };
            $sections[$section][$name] = [
                'uri' => '/'.$uri,
                'label' => ucfirst(str_replace(['.', '-', '_'], ' ', preg_replace('/^(admin|compta|superadmin)\./', '', $name))),
            ];
        }

        $rules = SuperAdminPageRule::all()->groupBy(fn ($r) => $r->company_id === null ? 'global' : (string) $r->company_id);
        $companies = Company::orderBy('company_name')->get(['id', 'company_name']);

        return view('superadmin.page-control.index', compact('sections', 'rules', 'companies'));
    }

    public function savePageRules(Request $request)
    {
        $data = $request->validate([
            'route_name' => ['required', 'string', 'max:190'],
            'scope' => ['required', Rule::in(['global', 'company'])],
            'company_ids' => ['nullable', 'array', 'required_if:scope,company', 'min:1'],
            'company_ids.*' => ['required', 'integer', 'distinct', 'exists:companies,id'],
            'is_visible' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $companyIds = $data['scope'] === 'global' ? [null] : $data['company_ids'];
        foreach ($companyIds as $companyId) {
            SuperAdminPageRule::updateOrCreate([
                'route_name' => $data['route_name'],
                'company_id' => $companyId,
            ], [
                'is_visible' => $data['is_visible'],
                'reason' => $data['reason'] ?? null,
                'updated_by' => $request->user()->id,
            ]);
        }

        return back()->with('success', 'Les règles de visibilité ont été enregistrées pour '.count($companyIds).' périmètre(s).');
    }

    public function deletePageRule(SuperAdminPageRule $rule)
    {
        $rule->delete();
        return back()->with('success', 'La règle de visibilité a été supprimée.');
    }
}
