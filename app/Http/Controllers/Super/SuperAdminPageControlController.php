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
    /**
     * Données de l'onglet « Visibilité des pages » de la page Configuration.
     *
     * Le catalogue reprend les pages du menu des entreprises, sous leur nom
     * métier, rangées comme dans le menu (config accounting_permissions) :
     * le Super Admin choisit une page qu'il reconnaît, pas une route technique.
     */
    public function donnees(): array
    {
        $permissions = (array) config('accounting_permissions.permissions', []);
        $pagesParCle = (array) config('accounting_permissions.pages', []);

        $sections = [];
        $vues = [];
        foreach ($permissions as $section => $cles) {
            if (str_contains($section, 'Super Admin')) {
                continue;
            }
            foreach ((array) $cles as $cle => $libelleCle) {
                foreach ((array) ($pagesParCle[$cle] ?? [$cle => $libelleCle]) as $routeName => $libelle) {
                    if (isset($vues[$routeName]) || !Route::has($routeName)) {
                        continue;
                    }
                    $route = Route::getRoutes()->getByName($routeName);
                    if (!$route || !in_array('GET', $route->methods(), true)) {
                        continue;
                    }
                    $vues[$routeName] = true;
                    $sections[$section][$routeName] = ['label' => $libelle, 'uri' => '/' . ltrim($route->uri(), '/')];
                }
            }
        }

        $rules = SuperAdminPageRule::orderBy('route_name')->get();
        $companies = Company::orderBy('company_name')->get(['id', 'company_name']);
        $libelles = collect($sections)->flatMap(fn ($pages) => collect($pages)->map(fn ($p) => $p['label']));

        return [
            'sections' => $sections,
            'rules' => $rules,
            'reglesParRoute' => $rules->groupBy('route_name'),
            'companies' => $companies,
            'libellesPages' => $libelles,
        ];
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

        return redirect()->route('superadmin.configuration', ['onglet' => 'pages'])
            ->with('success', 'Règle enregistrée pour '.($data['scope'] === 'global' ? 'toute l\'application' : count($companyIds).' entreprise(s)').'.');
    }

    public function deletePageRule(SuperAdminPageRule $rule)
    {
        $rule->delete();
        return redirect()->route('superadmin.configuration', ['onglet' => 'pages'])
            ->with('success', 'La règle a été supprimée : la page suit de nouveau la règle générale.');
    }
}
