<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * Aucune vue n'appelle une route qui n'existe pas.
 *
 * Une route supprimée en laissant un `route('...')` dans une vue donne une
 * erreur 500 au premier affichage (cas de `superadmin.setup` et de `settings`).
 * On lit chaque `route('nom'` / `to_route('nom'` écrit en toutes lettres dans
 * les vues Blade ; un nom composé à la volée (concaténation) n'est pas jugé.
 * Un appel gardé par `Route::has('nom')` dans la même vue est toléré.
 */
class RoutesDesVuesTest extends TestCase
{
    /**
     * Vues qu'aucune route n'affiche aujourd'hui, et qui gardent des appels à
     * des routes retirées. À supprimer ou à rebrancher ; la liste doit rester
     * exacte (un appel qui redevient valide fait échouer le test).
     */
    private const VUES_SANS_ROUTE = [
        // Routes de TreasuryCategoryController commentées dans routes/web.php.
        'admin/config/treasury_categories.blade.php' => [
            'admin.config.delete_treasury_category', 'admin.config.load_standard_treasury_categories', 'admin.config.store_treasury_category',
        ],
        // Rendue par UniversalImportController, qui n'a aucune route.
        'admin/import/mapping_step.blade.php' => ['admin.import.process'],
    ];

    public function test_chaque_route_nommee_dans_les_vues_existe(): void
    {
        $manquantes = [];

        $vues = Finder::create()->files()->in(resource_path('views'))->name('*.blade.php');

        foreach ($vues as $fichier) {
            // Les commentaires Blade ne sont pas rendus.
            $contenu = preg_replace('/\{\{--.*?--\}\}/s', '', $fichier->getContents());
            $toleres = self::VUES_SANS_ROUTE[$fichier->getRelativePathname()] ?? [];

            preg_match_all('/(?<![\w>:])(?:to_)?route\(\s*([\'"])([\w.\-]+)\1\s*[,)]/', $contenu, $appels);
            preg_match_all('/Route::has\(\s*[\'"]([\w.\-]+)[\'"]\s*\)/', $contenu, $gardes);
            $gardees = array_flip($gardes[1]);

            foreach (array_unique($appels[2]) as $nom) {
                if (!Route::has($nom) && !isset($gardees[$nom]) && !in_array($nom, $toleres, true)) {
                    $manquantes[] = $fichier->getRelativePathname() . ' → ' . $nom;
                }
            }
        }

        sort($manquantes);

        $this->assertSame([], $manquantes, "Des vues appellent des routes inexistantes :\n" . implode("\n", $manquantes));
    }

    public function test_les_pages_mortes_ont_disparu(): void
    {
        $this->assertFalse(Route::has('settings'), '/advanced-settings appelait une méthode index inexistante.');
        $this->assertFalse(Route::has('superadmin.setup'));
        $this->assertFileDoesNotExist(app_path('Http/Controllers/Super/SuperAdminSetupController.php'));
        $this->assertFileDoesNotExist(resource_path('views/super/superAdmin.blade.php'));
    }

    public function test_la_liste_des_vues_sans_route_reste_exacte(): void
    {
        foreach (self::VUES_SANS_ROUTE as $vue => $noms) {
            foreach ($noms as $nom) {
                $this->assertFalse(Route::has($nom), "« $nom » existe de nouveau : retirez-le de VUES_SANS_ROUTE ($vue).");
            }
        }
    }
}
