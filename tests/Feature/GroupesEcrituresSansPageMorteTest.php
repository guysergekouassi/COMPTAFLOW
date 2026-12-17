<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Pages mortes : la modification d'une écriture depuis les groupes d'écritures
 * (plan comptable, plan tiers) visait une méthode `update` absente : erreur 500.
 *
 * L'écran ne l'appelait plus (bouton d'ouverture commenté) : il enregistre
 * par la mise à jour groupée. Les routes PUT et la fenêtre morte sont retirées.
 */
class GroupesEcrituresSansPageMorteTest extends TestCase
{
    use DatabaseTransactions;

    public function test_les_routes_vers_une_methode_absente_ont_disparu(): void
    {
        $this->assertFalse(Route::has('plan_comptable_ecritures_groupes.update'));
        $this->assertFalse(Route::has('plan_tiers_ecritures_groupes.update'));

        // Ce qui sert reste en place.
        foreach (['plan_comptable_ecritures_groupes', 'plan_tiers_ecritures_groupes'] as $nom) {
            $this->assertTrue(Route::has($nom));
            $this->assertTrue(Route::has($nom . '.miseAJourMassive'));
        }

        foreach (Route::getRoutes() as $route) {
            if (!str_contains($route->uri(), 'ecritures_groupes')) {
                continue;
            }
            [$classe, $methode] = explode('@', $route->getActionName());
            $this->assertTrue(method_exists($classe, $methode), $route->uri() . ' vise ' . $route->getActionName());
        }
    }

    public function test_un_appel_direct_ne_donne_plus_d_erreur_500(): void
    {
        $this->artisan('migrate');
        $user = User::factory()->create(['role' => 'admin']);
        $dossier = Company::create([
            'company_name' => 'GROUPES SARL', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'groupes' . uniqid() . '@test.ci', 'user_id' => $user->id,
        ]);
        $user->update(['company_id' => $dossier->id]);

        foreach (['/plan_comptable_ecritures_groupes/1', '/plan_tiers_ecritures_groupes/1'] as $url) {
            $this->actingAs($user)->withSession(['current_company_id' => $dossier->id])
                ->put($url, ['date' => '2026-01-01'])
                ->assertNotFound();
        }

        // Les deux écrans s'affichent toujours, sans la fenêtre retirée.
        foreach (['plan_comptable_ecritures_groupes', 'plan_tiers_ecritures_groupes'] as $nom) {
            $this->actingAs($user)->withSession(['current_company_id' => $dossier->id])
                ->get(route($nom))
                ->assertOk()
                ->assertDontSee('formEcritureUpdate', false);
        }
    }

    public function test_la_fenetre_de_modification_morte_est_retiree(): void
    {
        foreach (['plan_comptable_ecritures_groupes', 'plan_tiers_ecritures_groupes'] as $vue) {
            $code = file_get_contents(resource_path("views/{$vue}.blade.php"));
            $this->assertStringNotContainsString('id="formEcritureUpdate"', $code);
            $this->assertStringNotContainsString('id="btnUpdateEcriture"', $code);
        }
    }
}
