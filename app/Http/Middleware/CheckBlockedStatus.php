<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckBlockedStatus
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        
        // Ne pas vérifier pour les super admins
        if ($user && $user->role === 'super_admin') {
            return $next($request);
        }
        
        // Vérifier si l'utilisateur est bloqué
        if ($user && $user->is_blocked) {
            Auth::logout();
            return redirect()->route('login')
                ->with('error', "Votre compte a été bloqué. Raison : {$user->block_reason}");
        }
        
        // Vérifier si l'entreprise est bloquée
        // Compte désactivé pendant qu'il était connecté : la session ouverte
        // ne doit pas survivre à la désactivation.
        if ($user && !$user->is_active) {
            Auth::logout();
            return redirect()->route('login')
                ->with('error', 'Ce compte est désactivé. Contactez l\'administrateur de votre entreprise.');
        }

        if ($user && $user->company && $user->company->is_blocked) {
            Auth::logout();
            return redirect()->route('login')
                ->with('error', "L'accès à votre entreprise a été bloqué. Raison : {$user->company->block_reason}");
        }

        // Comptabilité de la session dont la personne n'est plus (ou n'a jamais
        // été) rattachée — retrait d'un collaborateur pendant qu'il était
        // connecté, par exemple : on la ramène à sa propre entreprise, et rien
        // ne s'écrit dans l'autre.
        $courante = (int) $request->session()->get('current_company_id');
        if ($user && $courante && !in_array($courante, \App\Services\Rattachements::comptabilitesDe($user), true)) {
            $request->session()->forget(['current_exercice_id', 'current_compta_account_id', 'active_company_id', 'active_company_name']);
            $request->session()->put('current_company_id', $user->company_id);
            if (!$request->isMethodSafe()) {
                abort(403, "Vous n'avez pas accès à cette comptabilité.");
            }
        }

        return $next($request);
    }
}
