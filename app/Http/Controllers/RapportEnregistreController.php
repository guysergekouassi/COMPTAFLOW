<?php

namespace App\Http\Controllers;

use App\Services\Rattachements;
use App\Support\RapportsEnregistres;
use Illuminate\Http\Request;

/**
 * Sert /<dossier>/<fichier> (grands livres, balances, rapports analytiques
 * enregistrés) : connexion exigée, société ouverte accessible, et fichier
 * enregistré pour cette société. Même adresse qu'avant, que les écrans
 * gardent.
 */
class RapportEnregistreController extends Controller
{
    public function telecharger(Request $request, string $dossier, string $fichier)
    {
        $user = $request->user();
        $companyId = (int) session('current_company_id', $user?->company_id);

        abort_unless($user && $companyId > 0 && ($user->isSuperAdmin()
            || in_array($companyId, Rattachements::comptabilitesDe($user), true)), 403);

        abort_if($fichier !== basename($fichier) || str_starts_with($fichier, '.'), 404);
        abort_unless(RapportsEnregistres::appartientA($dossier, $fichier, $companyId), 404);

        $chemin = RapportsEnregistres::dossier($dossier) . DIRECTORY_SEPARATOR . $fichier;
        abort_unless(is_file($chemin), 404);

        return response()->file($chemin, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
