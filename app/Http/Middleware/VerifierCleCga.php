<?php

namespace App\Http\Middleware;

use App\Services\Cga\CgaConnect;
use Closure;
use Illuminate\Http\Request;

/** Seule l'application CGA, avec sa clé, obtient des liens de connexion. */
class VerifierCleCga
{
    public function handle(Request $request, Closure $next)
    {
        if (!CgaConnect::active()) {
            CgaConnect::journaliser('refus', null, 'Liaison retirée ou non configurée');

            return response()->json(['message' => 'La liaison CGA Connect est retirée ou non configurée.'], 403);
        }

        if (!CgaConnect::cleValide(CgaConnect::cleDeLaRequete($request))) {
            CgaConnect::journaliser('refus', null, 'Clé absente ou invalide');

            return response()->json(['message' => 'Clé CGA absente ou invalide.'], 401);
        }

        return $next($request);
    }
}
