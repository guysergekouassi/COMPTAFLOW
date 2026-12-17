<?php

namespace App\Http\Middleware;

use App\Models\Company;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * API mobile : l'en-tête X-Company-Id ne doit désigner qu'une entreprise à
 * laquelle l'utilisateur connecté a accès (cloisonnement par entreprise).
 * Mêmes règles que la bascule de dossier : sa propre entreprise, une filiale,
 * une entreprise qu'il a créée ou à laquelle il est rattaché ; le super admin
 * accède à toutes.
 */
class VerifierEntrepriseApi
{
    /** Attribut de requête portant l'entreprise vérifiée (X-Company-Id). */
    public const ATTRIBUT = 'societe_api_verifiee';

    public function handle(Request $request, Closure $next): Response
    {
        $demande = $request->header('X-Company-Id');
        $user = $request->user();

        // Un jeton délivré avant le blocage ou la désactivation du compte (ou
        // de son entreprise) ne doit plus rien ouvrir.
        if ($user && ($motif = $user->motifBlocageConnexion())) {
            return response()->json(['message' => $motif, 'code' => 'compte_bloque'], 403);
        }

        if ($demande === null || $demande === '' || !$user) {
            return $next($request);
        }

        if (!ctype_digit((string) $demande) || !self::autorise($user, (int) $demande)) {
            return response()->json([
                'message' => 'Accès refusé à cette entreprise.',
                'code' => 'entreprise_non_autorisee',
            ], 403);
        }

        // L'API mobile n'a pas de session : l'entreprise vérifiée ici devient
        // la société en contexte du filtre TenantScope pour cette requête.
        $request->attributes->set(self::ATTRIBUT, (int) $demande);

        return $next($request);
    }

    public static function autorise($user, int $companyId): bool
    {
        if (($user->role ?? null) === 'super_admin') {
            return true;
        }
        if ((int) $user->company_id === $companyId) {
            return true;
        }

        $company = Company::find($companyId);
        if (!$company) {
            return false;
        }
        if ((int) $company->user_id === (int) $user->id
            || ($user->company_id && (int) $company->parent_company_id === (int) $user->company_id)) {
            return true;
        }

        return DB::table('company_user')
            ->where('user_id', $user->id)
            ->where('company_id', $companyId)
            ->exists();
    }
}
