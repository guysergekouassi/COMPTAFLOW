<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Super Admin › Configuration : une seule page, deux sections.
 *  - Visibilité des pages : masquer une page du menu des entreprises,
 *    partout ou pour certaines entreprises (SuperAdminPageControlController).
 *  - Intelligence artificielle : modèles et clés, entreprises, consignes
 *    (SuperAdminIaController, logique inchangée).
 *
 * Les anciennes adresses (/superadmin/controle-pages, /superadmin/ia) ouvrent
 * directement la bonne section.
 */
class SuperAdminConfigurationController extends Controller
{
    public const ONGLETS = ['pages' => 'Visibilité des pages', 'ia' => 'Intelligence artificielle'];

    public function index(Request $request, ?string $onglet = null)
    {
        $onglet = $onglet ?? $request->query('onglet', 'pages');
        $onglet = array_key_exists($onglet, self::ONGLETS) ? $onglet : 'pages';

        $donnees = $onglet === 'ia'
            ? app(SuperAdminIaController::class)->donnees()
            : app(SuperAdminPageControlController::class)->donnees();

        return view('superadmin.configuration.index', $donnees + [
            'onglet' => $onglet,
            'onglets' => self::ONGLETS,
        ]);
    }
}
