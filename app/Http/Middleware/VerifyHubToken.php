<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * VerifyHubToken
 *
 * Vérifie que la requête vient bien du FlowHub : en-tête X-Hub-Token égal au
 * jeton HUB_SHARED_TOKEN du .env (lu par config/flowhub.php).
 *
 * **Aucune valeur de repli.** Le jeton valait « super_secret_123 » quand le
 * .env n'en donnait pas, en clair dans le dépôt : quiconque l'avait lu pouvait
 * lister toutes les entreprises de la plateforme (/api/companies) et lire les
 * chiffres de n'importe laquelle (/api/dashboard/kpis?company_id=…). C'était
 * aussi la valeur retenue dès que la configuration était mise en cache, car
 * `env()` appelé hors de config/ rend alors null.
 *
 * Désormais, sans jeton d'au moins 32 caractères, l'API Hub refuse tout (503),
 * comme RHFlow. Mieux vaut un tableau de bord qui ne charge pas qu'une porte
 * ouverte.
 *
 * Déclaré dans bootstrap/app.php :
 *   'verify.hub.token' => \App\Http\Middleware\VerifyHubToken::class
 */
class VerifyHubToken
{
    public const LONGUEUR_MINIMALE = 32;

    public function handle(Request $request, Closure $next)
    {
        $attendu = (string) config('flowhub.shared_token');

        if (strlen($attendu) < self::LONGUEUR_MINIMALE) {
            Log::error('API Hub fermée : HUB_SHARED_TOKEN absent du .env ou trop court ('
                . self::LONGUEUR_MINIMALE . ' caractères minimum).');

            return response()->json([
                'status'  => 'error',
                'message' => 'API Hub non configurée sur ComptaFlow.',
            ], 503);
        }

        $fourni = $request->header('X-Hub-Token');

        // hash_equals compare en temps constant : le temps de réponse ne révèle
        // pas combien de caractères sont justes.
        if (!is_string($fourni) || $fourni === '' || !hash_equals($attendu, $fourni)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Accès non autorisé. Token Hub invalide.',
            ], 401);
        }

        return $next($request);
    }
}
