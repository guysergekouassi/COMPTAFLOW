<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Réserve une route aux SUPER ADMIN (primaires et secondaires).
 *
 * Remplace les anciennes classes `SuperAdminMiddleware` et
 * `authSuperAdminMiddleware`, qui étaient strictement identiques.
 *
 * Usage : ->middleware('superadmin')
 */
class EnsureIsSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Non authentifié.'], 401)
                : redirect()->route('login');
        }

        if (!$user->isSuperAdmin()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Accès non autorisé. Vous devez être un Super Admin.',
                ], 403);
            }

            abort(403, 'Accès non autorisé. Vous devez être un Super Admin.');
        }

        // Super admin secondaire : seuls les espaces qu'on lui a confiés.
        if (!$user->isPrimarySuperAdmin()) {
            $route = $request->route()?->getName();

            if (!\App\Support\DroitsSuperAdmin::autorise($user, $route)) {
                $espace = \App\Support\DroitsSuperAdmin::espaceDe($route);
                $message = $espace
                    ? "Accès refusé : l'espace « " . \App\Support\DroitsSuperAdmin::libelle($espace) . " » ne vous a pas été confié."
                    : "Accès refusé : cette page est réservée au super administrateur principal.";

                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 403);
                }
                if ($request->isMethod('GET') && $route !== 'superadmin.dashboard') {
                    return redirect()->route('superadmin.dashboard')->with('error', $message);
                }

                abort(403, $message);
            }
        }

        return $next($request);
    }
}
