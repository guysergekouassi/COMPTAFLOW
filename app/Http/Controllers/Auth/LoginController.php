<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * L'aiguillage après connexion, appelé par CgaController (tel que fourni par
 * CGA Connect). Les mêmes destinations que AuthController::login.
 */
class LoginController
{
    /** Session : l'adresse de CGA Connect, pour le bouton « Retour à CGA Connect ». */
    public const SESSION_RETOUR_CGA = 'cga_connect_retour';

    public static function redirectToDashboard(): RedirectResponse
    {
        $user = Auth::user();

        // Arrivé par le lien CGA Connect : on retient d'où l'on vient pour le
        // bouton de retour. Seuls ceux qui sont passés par CGA le voient.
        if (request()->routeIs('cga.connect') && request()->hasSession()) {
            request()->session()->put(self::SESSION_RETOUR_CGA, self::adresseCga());
        }

        $user?->update(['is_online' => 1]);

        if ($user && $user->isSuperAdmin()) {
            return redirect()->route('superadmin.dashboard');
        }

        return redirect()->route('accountant.space');
    }

    /** CGA_CONNECT_URL si elle est posée, sinon le site d'où vient le clic. */
    private static function adresseCga(): string
    {
        $configuree = config('services.cga_connect.url');
        if ($configuree) {
            return $configuree;
        }

        $referent = request()->headers->get('referer');
        if ($referent && parse_url($referent, PHP_URL_HOST) !== request()->getHost()) {
            return $referent;
        }

        return '';
    }
}
