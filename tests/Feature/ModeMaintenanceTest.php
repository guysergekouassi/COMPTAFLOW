<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\ErreurConsignee;
use App\Models\User;
use App\Support\ModeMaintenance;
use App\Support\SchemaDisponible;
use Illuminate\Foundation\Http\MaintenanceModeBypassCookie;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Page de maintenance (errors/503) et interrupteur Super Admin : message
 * personnalisable, lien secret de contournement, et le super admin ne se
 * bloque jamais lui-même.
 */
class ModeMaintenanceTest extends TestCase
{
    use DatabaseTransactions;

    private User $super;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        SchemaDisponible::oublier();
        ModeMaintenance::desactiver();
        config(['app.debug' => false]);

        $this->super = User::factory()->create(['role' => 'super_admin', 'super_admin_type' => 'primary']);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $c = Company::create(['company_name' => 'MAINT SARL', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'maint@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 6]);
        $this->admin->update(['company_id' => $c->id]);
    }

    protected function tearDown(): void
    {
        ModeMaintenance::desactiver();
        parent::tearDown();
    }

    public function test_php_artisan_down_affiche_la_page_de_maintenance_et_non_la_500(): void
    {
        $this->artisan('down')->assertExitCode(0);

        $this->get('/')->assertStatus(503)
            ->assertSee('Maintenance en cours')
            ->assertSee(ModeMaintenance::MESSAGE_PAR_DEFAUT)
            ->assertSee('it.dcknowing@gmail.com')
            ->assertSee('07 67 13 19 93')
            ->assertSee('wa.me/2250767131993', false)
            ->assertDontSee('Cette page est momentanément indisponible');

        // Une maintenance n'est pas une panne : ni journal ni courriel.
        $this->assertSame(0, ErreurConsignee::count());
    }

    public function test_page_500_et_503_partagent_le_meme_style(): void
    {
        $p500 = view('errors.500', ['reference' => 'CF-TEST'])->render();
        $p503 = view('errors.503')->render();
        foreach ([$p500, $p503] as $page) {
            $this->assertStringContainsString('class="maintenance"', $page);
            $this->assertStringContainsString('COMPTAFLOW · DC-KNOWING', $page);
            $this->assertStringContainsString('it.dcknowing@gmail.com', $page);
            $this->assertStringContainsString('WhatsApp · 07 67 13 19 93', $page);
        }
        $this->assertStringContainsString('Référence : CF-TEST', $p500);
    }

    public function test_interrupteur_super_admin_message_et_contournement(): void
    {
        $this->actingAs($this->super)->get(route('superadmin.erreurs.index'))->assertOk()
            ->assertSee('Le site est en ligne')->assertSee('Mettre en maintenance');

        $reponse = $this->post(route('superadmin.maintenance.activer'), ['message' => 'Mise à jour de la liasse fiscale jusqu’à 14 h.']);
        $reponse->assertRedirect(route('superadmin.erreurs.index'));
        $this->assertTrue(app()->isDownForMaintenance());

        // Le super admin reçoit aussitôt le cookie de contournement.
        $cookie = collect($reponse->headers->getCookies())->first(fn ($c) => $c->getName() === 'laravel_maintenance');
        $this->assertNotNull($cookie);
        $secret = ModeMaintenance::etat()['secret'];
        $this->assertNotEmpty($secret);

        // Un utilisateur voit la page de maintenance avec le message personnalisé (page pré-rendue comprise).
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->admin)->get('/dashboard')->assertStatus(503)->assertSee('Mise à jour de la liasse fiscale', false);
        $this->assertStringContainsString('Mise à jour de la liasse fiscale', app()->maintenanceMode()->data()['template']);

        // Avec le cookie, l'équipe passe.
        $this->withUnencryptedCookie('laravel_maintenance', $cookie->getValue())
            ->actingAs($this->super)->get('/dashboard')->assertStatus(302); // passe la maintenance
        $this->assertNotSame(503, $this->withUnencryptedCookie('laravel_maintenance', $cookie->getValue())->get(route('superadmin.dashboard'))->status());
        $this->sansCookies();
        $this->withUnencryptedCookie('laravel_maintenance', MaintenanceModeBypassCookie::create($secret)->getValue())
            ->actingAs($this->super)->get(route('superadmin.dashboard'))->assertOk();

        // Le lien secret pose le cookie.
        $this->sansCookies()->get('/' . $secret)->assertRedirect('/')->assertCookie('laravel_maintenance', null, false);

        // Sans cookie, le super admin peut toujours rejoindre l'interrupteur et rallumer.
        $this->sansCookies();
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->super)->get(route('superadmin.erreurs.index'))->assertOk()
            ->assertSee('Le site est en maintenance')->assertSee(url('/' . $secret));
        $this->get('/login')->assertOk();

        // Mettre à jour le message sans changer de secret.
        $this->post(route('superadmin.maintenance.activer'), ['message' => 'Nouveau message']);
        $this->assertSame($secret, ModeMaintenance::etat()['secret']);
        $this->assertSame('Nouveau message', ModeMaintenance::etat()['message']);

        $this->post(route('superadmin.maintenance.desactiver'))->assertRedirect(route('superadmin.erreurs.index'));
        $this->assertFalse(app()->isDownForMaintenance());
        $this->get('/')->assertStatus(200);
    }

    private function sansCookies(): static
    {
        $this->unencryptedCookies = [];
        $this->defaultCookies = [];

        return $this;
    }

    public function test_un_non_super_admin_ne_peut_pas_activer_la_maintenance(): void
    {
        $this->actingAs($this->admin)->post(route('superadmin.maintenance.activer'), ['message' => 'x'])->assertStatus(403);
        $this->assertFalse(app()->isDownForMaintenance());
    }
}
