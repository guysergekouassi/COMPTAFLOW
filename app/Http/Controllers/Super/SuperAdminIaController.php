<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\AiProviderCredential;
use App\Models\AiScanSetting;
use App\Models\Company;
use App\Models\IaEntreprise;
use App\Services\IA\ConfigurationIa;
use App\Services\PythonAiService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Super Admin : modèles & clés API, liaison des entreprises à l'IA (modèle,
 * quota, consignes) et consignes globales. Aucune modification de code n'est
 * nécessaire à l'arrivée d'une nouvelle clé ou d'un nouveau modèle.
 */
class SuperAdminIaController extends Controller
{
    /** Fournisseurs proposés dans la saisie (la liste reste libre). */
    public const FOURNISSEURS = ['OpenAI', 'Anthropic Claude', 'Google Gemini', 'OpenRouter', 'Mistral AI', 'DeepSeek'];

    public function __construct()
    {
        // Base pas encore mise à jour : aucune écriture, un message clair.
        $this->middleware(function ($request, $next) {
            if (!ConfigurationIa::tablesPretes()) {
                $message = "La configuration de l'IA attend une mise à jour de la base de données (php artisan migrate).";

                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $message], 503)
                    : redirect()->route('superadmin.ia.index')->with('error', $message);
            }

            return $next($request);
        });
    }

    /** Données de l'onglet « Intelligence artificielle » de la page Configuration. */
    public function donnees(): array
    {
        if (!ConfigurationIa::tablesPretes()) {
            return ['iaBaseAMettreAJour' => true];
        }

        $credentials = AiProviderCredential::withCount(['entreprises as entreprises_actives_count' => fn ($q) => $q->where('actif', true)])
            ->orderByDesc('is_active')->orderBy('provider')->orderBy('model')->get();
        $companies = Company::orderBy('company_name')->get(['id', 'company_name', 'pack', 'is_active']);
        $liens = IaEntreprise::whereIn('company_id', $companies->pluck('id'))->get()->keyBy('company_id');
        $quotas = $liens->filter(fn ($l) => $l->quota_type)->mapWithKeys(fn ($l) => [$l->company_id => ConfigurationIa::quotaRestant($l->company_id)]);
        $consignesGlobales = ConfigurationIa::consignesGlobales();
        $fournisseurs = collect(self::FOURNISSEURS)->merge($credentials->pluck('provider'))->unique()->values();

        return compact('credentials', 'companies', 'liens', 'quotas', 'consignesGlobales', 'fournisseurs');
    }

    // ─── Modèles & clés ─────────────────────────────────────────────────────

    public function storeCredential(Request $request)
    {
        $data = $this->validerCredential($request, true);
        AiProviderCredential::create($data + ['is_active' => $request->boolean('is_active', true), 'updated_by' => $request->user()->id]);

        return redirect()->route('superadmin.ia.index')->with('success', 'Modèle enregistré. La clé API est chiffrée en base et ne sera plus réaffichée.');
    }

    public function updateCredential(Request $request, AiProviderCredential $credential)
    {
        $data = $this->validerCredential($request, false);
        if (($data['api_key'] ?? '') === '') {
            unset($data['api_key']); // champ vide : la clé enregistrée est conservée
        }
        $credential->update($data + ['is_active' => $request->boolean('is_active'), 'updated_by' => $request->user()->id]);

        return redirect()->route('superadmin.ia.index')->with('success', 'Modèle « '.$credential->libelleAffiche().' » mis à jour.');
    }

    public function toggleCredential(Request $request, AiProviderCredential $credential)
    {
        $credential->update(['is_active' => !$credential->is_active, 'updated_by' => $request->user()->id]);

        return redirect()->route('superadmin.ia.index')->with('success', $credential->is_active
            ? 'Modèle rendu disponible.'
            : 'Modèle rendu indisponible : les entreprises qui l\'utilisent n\'ont plus accès à l\'IA.');
    }

    public function testCredential(AiProviderCredential $credential)
    {
        if (!app()->environment('local', 'testing') && !str_starts_with(config('services.python_ai.url', 'https://dc-knowing.com/agent'), 'https://')) {
            return response()->json(['success' => false, 'message' => 'Le service de test est temporairement indisponible. Contactez le support technique DC-KNOWING.'], 503);
        }

        $result = app(PythonAiService::class)->testCredential($credential);

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    public function deleteCredential(AiProviderCredential $credential)
    {
        $liees = $credential->entreprises()->count();
        $credential->delete(); // les entreprises liées perdent leur modèle (nullOnDelete)

        return redirect()->route('superadmin.ia.index')->with('success', 'Modèle supprimé.'.($liees ? " {$liees} entreprise(s) n'ont plus de modèle attribué." : ''));
    }

    // ─── Entreprises ────────────────────────────────────────────────────────

    public function saveEntreprise(Request $request, int $company)
    {
        $companyModel = Company::findOrFail($company);
        $data = $request->validate([
            'actif' => ['nullable', 'boolean'],
            'ai_provider_credential_id' => ['nullable', 'integer', Rule::exists('ai_provider_credentials', 'id')],
            'quota_type' => ['nullable', Rule::in(array_keys(IaEntreprise::QUOTA_TYPES))],
            'quota_mensuel' => ['nullable', 'numeric', 'min:0', 'max:99999999999', 'required_with:quota_type'],
            'instructions' => ['nullable', 'string', 'max:20000'],
        ], [
            'quota_mensuel.required_with' => 'Indiquez la valeur du quota mensuel.',
        ]);

        $actif = $request->boolean('actif');
        if ($actif && empty($data['ai_provider_credential_id'])) {
            return back()->withErrors(['ai_provider_credential_id' => 'Choisissez le modèle utilisé par « '.$companyModel->company_name.' » avant d\'activer l\'IA.'])->withInput();
        }
        if ($actif && !AiProviderCredential::whereKey($data['ai_provider_credential_id'])->where('is_active', true)->exists()) {
            return back()->withErrors(['ai_provider_credential_id' => 'Ce modèle n\'est pas disponible. Rendez-le disponible ou choisissez-en un autre.'])->withInput();
        }

        IaEntreprise::updateOrCreate(['company_id' => $companyModel->id], [
            'actif' => $actif,
            'ai_provider_credential_id' => $data['ai_provider_credential_id'] ?? null,
            'quota_type' => $data['quota_type'] ?? null,
            'quota_mensuel' => !empty($data['quota_type']) ? $data['quota_mensuel'] : null,
            'instructions' => trim((string) ($data['instructions'] ?? '')) ?: null,
            'updated_by' => $request->user()->id,
        ]);

        return redirect()->to(route('superadmin.ia.index').'#entreprise-'.$companyModel->id)
            ->with('success', 'IA '.($actif ? 'activée' : 'désactivée').' pour « '.$companyModel->company_name.' ».');
    }

    // ─── Consignes globales ─────────────────────────────────────────────────

    public function saveConsignes(Request $request)
    {
        $data = $request->validate(['instructions_globales' => ['nullable', 'string', 'max:20000']]);
        $reglage = AiScanSetting::courant();
        $reglage->fill([
            'instructions_globales' => trim((string) ($data['instructions_globales'] ?? '')) ?: null,
            'updated_by' => $request->user()->id,
        ]);
        $reglage->save();

        return redirect()->to(route('superadmin.ia.index').'#consignes')->with('success', 'Consignes globales enregistrées : elles s\'appliquent au chat, au scan et au scan par lot de toutes les entreprises.');
    }

    private function validerCredential(Request $request, bool $creation): array
    {
        $data = $request->validate([
            'provider' => ['required', 'string', 'max:120'],
            'model' => ['required', 'string', 'max:160'],
            'libelle' => ['nullable', 'string', 'max:160'],
            'nom_cle' => ['nullable', 'string', 'max:120'],
            'api_key' => [$creation ? 'required' : 'nullable', 'string', 'max:5000'],
            'prix_entree' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'prix_sortie' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'provider.required' => 'Indiquez le fournisseur.',
            'model.required' => 'Indiquez l\'identifiant exact du modèle.',
            'api_key.required' => 'Saisissez la clé API.',
        ]);

        return [
            'provider' => trim($data['provider']),
            'model' => trim($data['model']),
            'libelle' => trim((string) ($data['libelle'] ?? '')) ?: null,
            'nom_cle' => trim((string) ($data['nom_cle'] ?? '')) ?: null,
            'api_key' => trim((string) ($data['api_key'] ?? '')),
            'prix_entree' => (float) ($data['prix_entree'] ?? 0),
            'prix_sortie' => (float) ($data['prix_sortie'] ?? 0),
            'notes' => $data['notes'] ?? null,
        ];
    }
}
