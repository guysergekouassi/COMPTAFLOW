<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Support\SourceDeversement;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class VerifieApplicationOuCleEntreprise
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();
        if (!$bearer) {
            // Compatibilité X-Company-Key. Dès qu'une application historique
            // (SELFLOW, GESTION-DE-SITES) est enregistrée dans le registre
            // COMPTA-APK, le lien et ses permissions centralisés s'appliquent
            // aussi à l'ancien mode : une révocation dans la console ne peut
            // donc pas être contournée par la clé de dossier.
            return app(VerifieCleEntreprise::class)->handle($request, function (Request $authenticated) use ($next) {
                $origine = strtoupper((string) $authenticated->attributes->get('integration_origine', ''));
                $company = $authenticated->attributes->get('entreprise_liee');

                // Registre absent (migration pas encore jouée) : la clé seule
                // fait foi, comme avant le registre.
                if (!SourceDeversement::registrePresent() || !$company instanceof Company) {
                    return $next($authenticated);
                }

                if ($origine === SourceDeversement::SELFLOW) {
                    $app = DB::table('integration_applications')->where('code', 'selflow')->first();
                    if (!$app) {
                        return $next($authenticated);
                    }
                    if ($app->status !== 'active') {
                        return response()->json(['success' => false, 'message' => 'Application SELFLOW suspendue ou révoquée.'], 403);
                    }
                    $link = DB::table('integration_application_companies')
                        ->where('integration_application_id', $app->id)
                        ->where('company_id', $company->id)
                        ->where('status', 'active')->first();
                    if (!$link) {
                        return response()->json(['success' => false, 'message' => 'Cette entreprise n’est plus autorisée dans le registre COMPTA-APK.'], 403);
                    }

                    return $this->parLeRegistre($authenticated, $next, $app, $link, $company);
                }

                if ($origine === SourceDeversement::GESTION_DE_SITES) {
                    return $this->gestionDeSitesParCle($authenticated, $next, $company);
                }

                return $next($authenticated);
            });
        }

        $path = '/' . ltrim($request->path(), '/');
        // La gestion des clés de dossier reste réservée au parcours d'administration.
        if (str_ends_with($path, '/companies/revoke') || str_ends_with($path, '/companies/rotate-key')) {
            return response()->json(['success' => false, 'message' => 'Cette opération de gestion de clé n’est pas autorisée avec un jeton de déversement.'], 403);
        }

        $token = DB::table('integration_api_tokens')->where('token_hash', hash('sha256', $bearer))->first();
        if (!$token || $token->revoked_at || now()->greaterThanOrEqualTo($token->expires_at)) {
            return response()->json(['success' => false, 'message' => 'Jeton applicatif invalide, révoqué ou expiré.'], 401);
        }

        $app = DB::table('integration_applications')->where('id', $token->integration_application_id)->first();
        if (!$app || $app->status !== 'active' || $app->auth_mode !== 'bearer'
            || ($app->client_secret_expires_at && now()->greaterThan($app->client_secret_expires_at))) {
            return response()->json(['success' => false, 'message' => 'Application suspendue ou révoquée.'], 401);
        }

        $link = DB::table('integration_application_companies')
            ->where('integration_application_id', $app->id)->where('company_id', $token->company_id)
            ->where('status', 'active')->first();
        if (!$link) {
            return response()->json(['success' => false, 'message' => 'Liaison applicative révoquée ou inexistante.'], 403);
        }

        if ($app->type === 'externe' && DB::table('integration_application_companies')
            ->where('integration_application_id', $app->id)->where('status', 'active')->count() !== 1) {
            return response()->json(['success' => false, 'message' => 'Le périmètre de cette application externe n’est pas unique.'], 403);
        }

        $company = Company::query()->whereKey($token->company_id)
            ->where('is_active', true)->where('is_blocked', false)->first();
        if (!$company) {
            return response()->json(['success' => false, 'message' => 'Dossier lié inactif ou indisponible.'], 403);
        }

        // Les identifiants éventuels dans le corps ne choisissent jamais le dossier.
        foreach (['company_id', 'comptaflow_company_id'] as $field) {
            if ($request->input($field) !== null && (int) $request->input($field) !== (int) $company->id) {
                return response()->json(['success' => false, 'message' => 'Le dossier demandé ne correspond pas à la liaison authentifiée.'], 403);
            }
        }

        $permissions = json_decode($link->permissions, true) ?: [];
        $permission = str_contains($path, '/pieces-justificatives')
            ? 'pieces_justificatives'
            : ((str_contains($path, '/referentiel/') || str_contains($path, '/tiers/lister') || str_contains($path, '/companies/verify') || str_contains($path, '/link-company'))
                ? 'referentiel'
                : (str_contains($path, '/ecritures/') ? 'ecritures' : null));
        if ($permission && !in_array($permission, $permissions, true)) {
            return response()->json(['success' => false, 'message' => 'Permission applicative insuffisante : ' . $permission . '.'], 403);
        }

        // Anti-rejeu : horodatage court + nonce unique par application.
        $timestamp = $request->header('X-Request-Timestamp');
        $nonce = $request->header('X-Request-Nonce');
        if (!is_string($timestamp) || !ctype_digit($timestamp)
            || abs(now()->timestamp - (int) $timestamp) > 300
            || !is_string($nonce) || !preg_match('/^[A-Za-z0-9._~-]{16,128}$/', $nonce)) {
            return response()->json(['success' => false, 'message' => 'En-têtes anti-rejeu absents ou hors fenêtre : X-Request-Timestamp et X-Request-Nonce sont requis.'], 401);
        }
        DB::table('integration_request_nonces')->where('created_at', '<', now()->subMinutes(10))->delete();
        try {
            DB::table('integration_request_nonces')->insert([
                'integration_application_id' => $app->id,
                'nonce_hash' => hash('sha256', $nonce),
                'created_at' => now(),
            ]);
        } catch (\Illuminate\Database\QueryException $exception) {
            return response()->json(['success' => false, 'message' => 'Rejeu de requête détecté : nonce déjà utilisé.'], 409);
        }

        DB::table('integration_api_tokens')->where('id', $token->id)->update(['last_used_at' => now(), 'updated_at' => now()]);
        DB::table('integration_applications')->where('id', $app->id)->update(['last_connected_at' => now(), 'updated_at' => now()]);
        $request->attributes->set('entreprise_liee', $company);
        // Le code du registre est un slug suffixé (`gestion-de-sites-2`) :
        // l'origine reconnue est celle de la famille, pour que les parcours
        // propres à GESTION-DE-SITES acceptent son jeton comme sa clé.
        $request->attributes->set('integration_origine', SourceDeversement::origineDuCode($app->code));
        $request->attributes->set('integration_application_id', $app->id);
        $request->attributes->set('integration_permissions', $permissions);

        $startedAt = microtime(true);
        $response = $next($request);
        $status = $response->getStatusCode();
        $event = str_contains($path, '/pieces-justificatives') ? 'deposit.justificatif'
            : ((str_contains($path, '/referentiel/') || str_contains($path, '/tiers/lister') || str_contains($path, '/companies/verify') || str_contains($path, '/link-company'))
                ? 'deposit.referentiel'
                : (str_contains($path, '/ecritures/') ? 'deposit.ecritures' : 'api.call'));
        $this->journaliserAppel($request, $response, $app->id, $company->id, $event, $startedAt);
        if ($status >= 200 && $status < 300 && str_starts_with($event, 'deposit.')) {
            DB::table('integration_applications')->where('id', $app->id)->update(['last_deposit_at' => now(), 'updated_at' => now()]);
        }
        return $response;
    }
    /**
     * La clé X-Company-Key de GESTION-DE-SITES face au registre COMPTA-APK.
     *
     * Avant ce lot, seule la clé SELFLOW consultait le registre : révoquer ou
     * suspendre GESTION-DE-SITES dans la console laissait sa clé de dossier
     * déverser comme si de rien n'était. Désormais :
     *
     * - un lien actif vers une application GESTION-DE-SITES active : l'appel
     *   passe, sous les permissions et le journal du registre ;
     * - des liens, mais tous révoqués ou d'une application inactive : refus ;
     * - aucun lien et aucune application GESTION-DE-SITES active (révoquée,
     *   suspendue) : refus — la console a coupé l'application entière ;
     * - aucun lien mais une application active : la liaison par clé, établie
     *   avant l'enregistrement dans la console, continue de servir. La
     *   suppression d'un lien dans la console révoque la clé du dossier
     *   (`SuperAdminIntegrationController::delier`), si bien que ce cas ne
     *   rouvre pas une liaison supprimée.
     */
    private function gestionDeSitesParCle(Request $request, Closure $next, Company $company): Response
    {
        $applications = SourceDeversement::applicationsGestionDeSites();
        if ($applications->isEmpty()) {
            return $next($request);
        }

        $liens = DB::table('integration_application_companies')
            ->whereIn('integration_application_id', $applications->pluck('id'))
            ->where('company_id', $company->id)
            ->get();

        $actif = $liens->first(fn ($lien) => $lien->status === 'active'
            && optional($applications->firstWhere('id', $lien->integration_application_id))->status === 'active');

        if ($actif) {
            return $this->parLeRegistre($request, $next,
                $applications->firstWhere('id', $actif->integration_application_id), $actif, $company);
        }

        if ($liens->isNotEmpty()) {
            return response()->json(['success' => false, 'message' => 'Cette entreprise n’est plus autorisée dans le registre COMPTA-APK pour GESTION-DE-SITES.'], 403);
        }

        if (!$applications->contains(fn ($app) => $app->status === 'active')) {
            return response()->json(['success' => false, 'message' => 'Application GESTION-DE-SITES suspendue ou révoquée.'], 403);
        }

        return $next($request);
    }

    /** Permissions, journal et date de dépôt du registre, pour un appel par clé. */
    private function parLeRegistre(Request $authenticated, Closure $next, object $app, object $link, Company $company): Response
    {
        $permissions = json_decode($link->permissions, true) ?: [];
        $legacyPath = '/' . ltrim($authenticated->path(), '/');
        $permission = str_contains($legacyPath, '/pieces-justificatives')
            ? 'pieces_justificatives'
            : ((str_contains($legacyPath, '/referentiel/') || str_contains($legacyPath, '/tiers/lister')
                || str_contains($legacyPath, '/companies/verify') || str_contains($legacyPath, '/link-company'))
                ? 'referentiel'
                : (str_contains($legacyPath, '/ecritures/') ? 'ecritures' : null));
        if ($permission && !in_array($permission, $permissions, true)) {
            return response()->json(['success' => false, 'message' => 'Permission applicative insuffisante : ' . $permission . '.'], 403);
        }

        $authenticated->attributes->set('integration_application_id', $app->id);

        $startedAt = microtime(true);
        $response = $next($authenticated);
        $event = str_contains($legacyPath, '/pieces-justificatives') ? 'deposit.justificatif'
            : ((str_contains($legacyPath, '/referentiel/') || str_contains($legacyPath, '/link-company')
                || str_contains($legacyPath, '/companies/verify')) ? 'deposit.referentiel'
                : (str_contains($legacyPath, '/ecritures/') ? 'deposit.ecritures' : 'api.call'));
        $this->journaliserAppel($authenticated, $response, $app->id, $company->id, $event, $startedAt, ['auth_mode' => 'legacy']);
        if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300 && str_starts_with($event, 'deposit.')) {
            DB::table('integration_applications')->where('id', $app->id)->update(['last_deposit_at' => now(), 'updated_at' => now()]);
        }
        return $response;
    }

    /** Journal d'audit avec contenu expurgé, méthode, durée et corrélation. */
    private function journaliserAppel(Request $request, Response $response, int $appId, int $companyId, string $event, float $startedAt, array $extra = []): void
    {
        $requestId = (string) ($request->header('X-Request-Id') ?: Str::uuid());
        $payload = $this->masquerDonneesSensibles($request->except(['_token']));
        $responseData = null;
        if (method_exists($response, 'getContent')) {
            $raw = $response->getContent();
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                $responseData = is_array($decoded) ? $this->masquerDonneesSensibles($decoded) : mb_substr(strip_tags($raw), 0, 3000);
            }
        }
        $details = array_merge($extra, [
            'actor' => strtoupper((string) $request->attributes->get('integration_origine', 'application')),
            'method' => $request->method(),
            'request_payload' => $payload,
            'response' => $responseData,
        ]);
        $encoded = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if (is_string($encoded) && strlen($encoded) > 18000) {
            $details['request_payload'] = '[payload volumineux tronqué pour le journal]';
            $details['response'] = '[réponse volumineuse tronquée pour le journal]';
        }
        DB::table('integration_api_events')->insert([
            'integration_application_id' => $appId, 'company_id' => $companyId,
            'event' => $event, 'route' => $request->path(), 'ip_address' => $request->ip(),
            'http_status' => $response->getStatusCode(), 'http_method' => $request->method(),
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'request_id' => $requestId,
            'details' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            'created_at' => now(),
        ]);
    }

    private function masquerDonneesSensibles(array $data): array
    {
        $result = [];
        foreach ($data as $key => $value) {
            if (preg_match('/password|secret|token|authorization|company[-_]?key|pairing[-_]?code|api[-_]?key/i', (string) $key)) {
                $result[$key] = '[MASQUÉ]';
            } elseif (is_array($value)) {
                $result[$key] = $this->masquerDonneesSensibles($value);
            } elseif (is_object($value)) {
                $result[$key] = '[objet]';
            } elseif (is_string($value)) {
                $result[$key] = mb_substr($value, 0, 2000);
            } else {
                $result[$key] = $value;
            }
        }
        return $result;
    }

}
