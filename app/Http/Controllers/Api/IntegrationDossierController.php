<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Dossiers COMPTAFLOW pour une application maison qui les choisit elle-même (RH-FLOW).
 *
 * Sans cela, chaque liaison se décide dans le Super Admin (Liaison COMPTA-APK → application →
 * Étape 2), puis le numéro du dossier se reporte à la main dans l'application. Ici, l'application
 * affiche la liste des dossiers et lie elle-même l'une de ses entreprises à un dossier.
 *
 * - Identifiants applicatifs (client_id / client_secret), vérifiés comme pour /api/integration/token.
 * - Seulement une application maison, active, en mode Bearer, dont le code figure dans
 *   external_sync.applications_auto_liaison (INTEGRATION_AUTO_LIAISON, vide par défaut) : la liste
 *   de tous les dossiers n'est ouverte à aucune autre application.
 * - Mêmes règles que la liaison du Super Admin : une entreprise partenaire ↔ un dossier. Un dossier
 *   déjà lié à une autre entreprise de l'application n'est pas repris : la révocation reste au
 *   Super Admin.
 * - Chaque appel est noté dans integration_api_events.
 */
class IntegrationDossierController extends Controller
{
    private const PERMISSIONS = ['referentiel', 'ecritures', 'pieces_justificatives'];

    /** POST /api/integration/dossiers — dossiers actifs, avec l'entreprise de l'application liée à chacun. */
    public function lister(Request $request): JsonResponse
    {
        $app = $this->application($request);
        if ($app instanceof JsonResponse) {
            return $app;
        }

        $liaisons = DB::table('integration_application_companies')
            ->where('integration_application_id', $app->id)->where('status', 'active')
            ->get(['company_id', 'partner_company_id', 'partner_company_name'])
            ->keyBy('company_id');

        $dossiers = DB::table('companies')->whereNull('deleted_at')
            ->where('is_active', true)->where('is_blocked', false)
            ->orderBy('company_name')->get(['id', 'company_name'])
            ->map(fn ($c) => [
                'id' => (int) $c->id,
                'name' => $c->company_name,
                'partner_company_id' => isset($liaisons[$c->id]->partner_company_id) ? (string) $liaisons[$c->id]->partner_company_id : null,
                'partner_company_name' => $liaisons[$c->id]->partner_company_name ?? null,
            ])->values();

        $this->journal($request, $app->id, null, 'dossiers.listed', 200);

        return response()->json(['success' => true, 'data' => $dossiers]);
    }

    /** POST /api/integration/dossiers/lier — lie une entreprise de l'application à un dossier. */
    public function lier(Request $request): JsonResponse
    {
        $app = $this->application($request);
        if ($app instanceof JsonResponse) {
            return $app;
        }

        $data = $request->validate([
            'company_id' => 'required|integer|min:1',
            'partner_company_id' => 'required|string|max:100',
            'partner_company_name' => 'required|string|max:255',
        ]);

        $dossier = DB::table('companies')->where('id', $data['company_id'])->whereNull('deleted_at')
            ->where('is_active', true)->where('is_blocked', false)->first(['id', 'company_name']);
        if (!$dossier) {
            return $this->refus($request, $app->id, null, 404, 'Dossier COMPTAFLOW introuvable, inactif ou bloqué.');
        }

        $actives = fn () => DB::table('integration_application_companies')
            ->where('integration_application_id', $app->id)->where('status', 'active');

        $autreDossier = $actives()->where('partner_company_id', $data['partner_company_id'])
            ->where('company_id', '<>', $dossier->id)->first();
        if ($autreDossier) {
            return $this->refus($request, $app->id, $dossier->id, 409,
                "Cette entreprise est déjà associée à un autre dossier COMPTAFLOW (#{$autreDossier->company_id}) : révoquez d'abord cette liaison.");
        }

        $dejaPris = $actives()->where('company_id', $dossier->id)->whereNotNull('partner_company_id')
            ->where('partner_company_id', '<>', $data['partner_company_id'])->first();
        if ($dejaPris) {
            return $this->refus($request, $app->id, $dossier->id, 409,
                "Ce dossier COMPTAFLOW est déjà associé à « {$dejaPris->partner_company_name} ».");
        }

        DB::table('integration_application_companies')->updateOrInsert(
            ['integration_application_id' => $app->id, 'company_id' => $dossier->id],
            ['partner_company_id' => $data['partner_company_id'], 'partner_company_name' => $data['partner_company_name'],
                'permissions' => json_encode(self::PERMISSIONS), 'status' => 'active', 'linked_at' => now(),
                'revoked_at' => null, 'created_at' => now(), 'updated_at' => now()]
        );
        $this->journal($request, $app->id, $dossier->id, 'link.created', 200);

        return response()->json([
            'success' => true,
            'company' => ['id' => (int) $dossier->id, 'name' => $dossier->company_name],
            'partner_company_id' => $data['partner_company_id'],
        ]);
    }

    /**
     * Application authentifiée et autorisée à choisir ses dossiers, ou la réponse de refus.
     * Identifiants vérifiés comme dans IntegrationTokenController::issue.
     */
    private function application(Request $request): object
    {
        $data = $request->validate([
            'client_id' => 'required|string|max:100',
            'client_secret' => 'required|string|max:255',
        ]);

        $app = DB::table('integration_applications')->where('client_id', $data['client_id'])->first();
        $valide = $app
            && $app->status === 'active'
            && $app->auth_mode === 'bearer'
            && $app->client_secret_hash
            && (!$app->client_secret_expires_at || now()->lessThanOrEqualTo($app->client_secret_expires_at))
            && Hash::check($data['client_secret'], $app->client_secret_hash);
        if (!$valide) {
            return $this->refus($request, $app->id ?? null, null, 401, 'Identifiants applicatifs invalides, expirés ou révoqués.');
        }

        if ($app->type !== 'maison' || !in_array($app->code, (array) config('external_sync.applications_auto_liaison', []), true)) {
            return $this->refus($request, $app->id, null, 403,
                "Cette application n'est pas autorisée à choisir ses dossiers COMPTAFLOW (INTEGRATION_AUTO_LIAISON) : liez ses dossiers depuis le Super Admin.");
        }

        return $app;
    }

    private function refus(Request $request, ?int $appId, ?int $companyId, int $statut, string $message): JsonResponse
    {
        $this->journal($request, $appId, $companyId, $statut === 401 ? 'auth.failed' : 'link.refused', $statut, ['message' => $message]);

        return response()->json(['success' => false, 'message' => $message], $statut);
    }

    private function journal(Request $request, ?int $appId, ?int $companyId, string $evenement, int $statut, array $details = []): void
    {
        DB::table('integration_api_events')->insert([
            'integration_application_id' => $appId, 'company_id' => $companyId, 'event' => $evenement,
            'route' => $request->path(), 'ip_address' => $request->ip(), 'http_status' => $statut,
            'http_method' => $request->method(), 'request_id' => (string) Str::uuid(),
            'details' => json_encode($details), 'created_at' => now(),
        ]);
    }
}
