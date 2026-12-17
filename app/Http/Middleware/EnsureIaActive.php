<?php

namespace App\Http\Middleware;

use App\Services\IA\ConfigurationIa;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Réserve une route aux entreprises dont l'IA est activée par le Super Admin.
 *
 * - IA non activée : page « Abonnement supérieur requis » (403), ou JSON.
 * - Quota mensuel atteint : les appels (POST…) sont refusés (429) ; les pages
 *   restent consultables.
 *
 * Usage : ->middleware('ia.active')
 */
class EnsureIaActive
{
    public const MESSAGE = "Abonnement supérieur requis — contactez l'assistance DC-KNOWING.";

    public function handle(Request $request, Closure $next): Response
    {
        // Résolue par le conteneur : les tests peuvent substituer la configuration.
        $config = app(ConfigurationIa::class);
        // API mobile : l'entreprise vérifiée par X-Company-Id (pas de session).
        $companyId = $request->attributes->get(\App\Http\Middleware\VerifierEntrepriseApi::ATTRIBUT)
            ?: $config::entrepriseCourante();

        if (!$companyId || !$config::estActive($companyId)) {
            return $this->refus($request, 'ia_inactive', self::MESSAGE, 403);
        }

        if (!$request->isMethod('GET') && !$request->isMethod('HEAD') && $config::quotaAtteint($companyId)) {
            return $this->refus(
                $request,
                'ia_quota',
                "Le quota mensuel d'utilisation de l'IA de votre entreprise est atteint. Contactez l'assistance DC-KNOWING pour l'augmenter.",
                429,
                $config::quotaRestant($companyId)
            );
        }

        return $next($request);
    }

    private function refus(Request $request, string $code, string $message, int $status, ?array $quota = null): Response
    {
        if ($request->expectsJson() || $request->ajax() || !$request->isMethod('GET')) {
            return response()->json(['success' => false, 'error_type' => $code, 'error' => $message, 'message' => $message], $status);
        }

        return response()->view('ia.abonnement_requis', ['code' => $code, 'message' => $message, 'quota' => $quota], $status);
    }
}
