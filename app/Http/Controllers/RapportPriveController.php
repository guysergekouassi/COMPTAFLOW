<?php

namespace App\Http\Controllers;

use App\Http\Middleware\VerifierEntrepriseApi;
use App\Services\Rattachements;
use App\Support\RapportPrive;
use Illuminate\Http\Request;

/**
 * Sert les rapports générés (aperçus, documents de l'agent IA) rangés hors du
 * dossier public. Un rapport n'est cherché que dans le dossier de la société
 * du contexte, et seulement si l'utilisateur a accès à cette société.
 */
class RapportPriveController extends Controller
{
    /** Écrans : société ouverte en session. */
    public function web(Request $request, string $fichier)
    {
        $user = $request->user();
        $companyId = (int) session('current_company_id', $user?->company_id);

        abort_unless($user && $companyId > 0 && ($user->isSuperAdmin()
            || in_array($companyId, Rattachements::comptabilitesDe($user), true)), 403);

        return $this->servir($companyId, $fichier);
    }

    /** API (jeton Sanctum) : X-Company-Id vérifié, sinon société du compte. */
    public function api(Request $request, string $fichier)
    {
        $user = $request->user();
        $companyId = (int) ($request->header('X-Company-Id') ?: $user?->company_id);

        abort_unless($user && $companyId > 0 && VerifierEntrepriseApi::autorise($user, $companyId), 403);

        return $this->servir($companyId, $fichier);
    }

    private function servir(int $companyId, string $fichier)
    {
        $chemin = RapportPrive::chemin($companyId, $fichier);
        abort_unless($chemin !== null, 404);

        return RapportPrive::reponse($chemin);
    }
}
