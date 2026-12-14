<?php

namespace App\Http\Middleware;

use App\Services\Superadmin\MesuresPerformance;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mesure le temps d'exécution des requêtes des personnes connectées : route,
 * entreprise, utilisateur, durée, page ou action (AJAX, envoi de formulaire).
 *
 * La durée est relevée dès que la réponse est prête ; l'écriture en base se
 * fait ensuite (terminate), une fois la réponse envoyée, pour ne rien ajouter
 * au temps perçu. Rien n'est écrit ligne à ligne : chaque requête incrémente
 * l'agrégat du jour (voir MesuresPerformance). Toute erreur est ignorée.
 */
class MesurerPerformance
{
    /** Routes interrogées en boucle par les pages : elles noieraient les mesures. */
    private const IGNOREES = [
        'notifications.poll', 'api.notifications.unread_count', 'notifications.conversation',
    ];

    private const PREFIXES_IGNORES = ['telescope', 'debugbar', 'ignition', 'sanctum', 'livewire', 'horizon'];

    public function handle(Request $request, Closure $next): Response
    {
        $debut = microtime(true);
        $reponse = $next($request);

        // Depuis le tout début de la requête quand c'est possible (démarrage
        // du framework compris), sinon depuis l'entrée dans ce middleware.
        $origine = (defined('LARAVEL_START') && !app()->runningUnitTests()) ? LARAVEL_START : $debut;
        $request->attributes->set('_mesure_ms', (int) round((microtime(true) - $origine) * 1000));

        return $reponse;
    }

    public function terminate(Request $request, Response $reponse): void
    {
        try {
            $ms = $request->attributes->get('_mesure_ms');
            $user = $request->user();
            if ($ms === null || !$user || $request->isMethod('OPTIONS') || $request->isMethod('HEAD')) {
                return;
            }

            $route = $request->route();
            $nom = $route?->getName() ?: ($route ? '/' . ltrim($route->uri(), '/') : null);
            if (!$nom || in_array($nom, self::IGNOREES, true)) {
                return;
            }
            foreach (self::PREFIXES_IGNORES as $prefixe) {
                if (str_starts_with(ltrim($nom, '/'), $prefixe)) {
                    return;
                }
            }

            if (!MesuresPerformance::tableDisponible()) {
                return;
            }

            $estPage = $request->isMethod('GET')
                && !$request->ajax()
                && !$request->expectsJson()
                && str_contains((string) $reponse->headers->get('Content-Type'), 'text/html');

            $companyId = $request->hasSession()
                ? (int) $request->session()->get('current_company_id', $user->company_id ?? 0)
                : (int) ($user->company_id ?? 0);

            MesuresPerformance::enregistrer(
                $nom,
                $estPage ? 'page' : 'action',
                $companyId,
                (int) $user->getAuthIdentifier(),
                (int) $ms,
                $reponse->getStatusCode() >= 500
            );
        } catch (\Throwable $e) {
            // La mesure ne doit jamais gêner la requête.
        }
    }
}
