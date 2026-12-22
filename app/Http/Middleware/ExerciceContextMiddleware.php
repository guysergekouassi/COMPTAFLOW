<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use App\Services\ExerciceActif;

class ExerciceContextMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Résout l'exercice actif de la personne connectée (voir ExerciceActif) :
     * l'année sur laquelle elle a basculé, sinon celle de l'entreprise.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $user = auth()->user();
        
        if (!$user) {
            return $next($request);
        }

        // Récupérer l'ID de la société (peut être switchée)
        $companyId = session('current_company_id', $user->company_id);

        if (!$companyId) {
            return $next($request);
        }

        // L'année activée par la personne (session, sinon son dernier choix
        // enregistré), à défaut celle de l'entreprise.
        $choisi = ExerciceActif::choisi($companyId, $user);
        $exerciceActif = $choisi ?? ExerciceActif::parDefaut($companyId);

        // Les écrans et les contrôleurs lisent cette clé : elle porte le choix
        // de la personne, et lui seul.
        if ($choisi) {
            session(['current_exercice_id' => $choisi->id]);
        } else {
            session()->forget('current_exercice_id');
        }

        // Partager l'exercice actif avec toutes les vues
        if ($exerciceActif) {
            View::share('exerciceActif', $exerciceActif);
            
            // Stocker également en session pour une utilisation dans les contrôleurs
            session(['exercice_actif_id' => $exerciceActif->id]);
        }

        return $next($request);
    }
}
