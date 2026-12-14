<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Services\Abonnements\GestionAbonnements;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Abonnement échu : l'accès au dossier est coupé.
 *
 * Le dossier ouvert (session `current_company_id`, à défaut celui du compte)
 * est couvert par l'abonnement de son cabinet, ou par le sien s'il est
 * indépendant. L'échéance passée (ou un blocage manuel), toute page du
 * dossier affiche « Abonnement échu » avec qui contacter : le cabinet pour
 * ses clients, DC-KNOWING pour le cabinet ou l'entreprise indépendante.
 *
 * Le super admin n'est jamais bloqué, y compris quand il a basculé sur un
 * dossier ou un compte.
 */
class VerifierAbonnement
{
    /** Ce qui reste possible quand l'accès est coupé. */
    private const TOUJOURS_PERMIS = [
        'logout',
        'login',
        'switch_company',
        'accountant.space.switch',
        'superadmin.switch.return',
    ];

    public function __construct(private GestionAbonnements $abonnements)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user
            || $user->isSuperAdmin()
            || $request->session()->has('original_super_admin_id')
            || !GestionAbonnements::disponible()
            || in_array($request->route()?->getName(), self::TOUJOURS_PERMIS, true)) {
            return $next($request);
        }

        $companyId = (int) (session('current_company_id') ?: $user->company_id);
        $espaceCabinet = $request->routeIs('accountant.space', 'accountant.space.*');

        $blocage = null;
        if (!$espaceCabinet && $companyId) {
            $blocage = $this->abonnements->blocagePourDossier(Company::find($companyId), $user);
        } elseif ($espaceCabinet) {
            $blocage = $this->abonnements->blocagePourEspaceCabinet($user);
        }

        if (!$blocage) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'code' => 'abonnement_echu',
                'message' => $blocage['titre'] . ' : ' . $blocage['message'],
            ], 423);
        }

        return response()->view('abonnements.echu', ['blocage' => $blocage], 423);
    }
}
