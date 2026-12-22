<?php

namespace App\Http\Controllers;

use App\Support\GuideManuel;
use Illuminate\Support\Facades\Auth;

/**
 * Guide d'utilisation de ComptaFlow.
 *
 * Une seule page, publique (accessible sans connexion depuis la landing et la
 * page de connexion, et depuis le menu utilisateur dans l'application).
 * Le bouton « Télécharger en PDF » sert un fichier statique commité,
 * public/assets/guide/guide-comptaflow.pdf : c'est le manuel de l'utilisateur, qui a
 * le même plan et le même texte que la page. Le contenu de la page est dans
 * resources/guide/manuel.json (voir App\Support\GuideManuel).
 */
class GuideController extends Controller
{
    /** Fichier PDF servi par le bouton « Télécharger en PDF ». */
    public const FICHIER_PDF = 'assets/guide/guide-comptaflow.pdf';

    /** Nom proposé au téléchargement. */
    public const NOM_PDF = 'Guide-ComptaFlow.pdf';

    /** Chapitres numérotés à plat : ancre => [numéro, titre, partie]. */
    public static function chapitres(): array
    {
        return GuideManuel::chapitres();
    }

    /**
     * Le guide, connecté ou non.
     */
    public function index()
    {
        return view('guides.guide', [
            'manuel' => GuideManuel::contenu(),
            'chapitres' => self::chapitres(),
            'pdfDisponible' => is_file(public_path(self::FICHIER_PDF)),
            'image' => fn (string $nom) => asset('assets/guide/images/' . $nom),
        ]);
    }

    /**
     * Télécharge le PDF commité (le manuel de l'utilisateur).
     */
    public function telecharger()
    {
        $chemin = public_path(self::FICHIER_PDF);
        abort_unless(is_file($chemin), 404, "Le guide PDF n'est pas encore disponible.");

        return response()->download($chemin, self::NOM_PDF, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * Guide du super administrateur (plateforme), inchangé.
     */
    public function superadmin()
    {
        if (!Auth::user()->isSuperAdmin()) {
            abort(403, 'Accès non autorisé');
        }

        return view('guides.superadmin', [
            'page_title' => 'Guide d\'utilisation - Super Administrateur',
        ]);
    }
}
