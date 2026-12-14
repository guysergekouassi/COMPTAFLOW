<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\InternalNotification;
use App\Models\SuperAdminPageRule;
use App\Models\User;
use App\Services\Superadmin\MesuresPerformance;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Super Admin › Pilotage : tableau de bord de la plateforme, page unique
 * Activité & performance (et mesure des temps d'exécution), notifications,
 * configuration, suppression des tâches super admin, menu en deux rubriques.
 */
class SuperAdminPilotageTest extends TestCase
{
    use DatabaseTransactions;

    private User $super;
    private User $admin;
    private Company $entreprise;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->super = User::factory()->create(['role' => 'super_admin', 'super_admin_type' => 'primary']);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->entreprise = Company::create([
            'company_name' => 'PILOTAGE TEST', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'pilotage@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 6,
        ]);
        $this->admin->update(['company_id' => $this->entreprise->id]);
    }

    public function test_le_tableau_de_bord_decrit_la_plateforme(): void
    {
        $this->actingAs($this->super)->get(route('superadmin.dashboard'))
            ->assertOk()
            ->assertSee('Entreprises clientes')
            ->assertSee('Points d\'attention', false)
            ->assertSee('Entreprises qui travaillent, jour par jour')
            ->assertSee('PILOTAGE TEST')
            ->assertDontSee('Taux de Complétion');
    }

    public function test_le_tableau_de_bord_est_reserve_au_super_admin(): void
    {
        $this->actingAs($this->admin)->get(route('superadmin.dashboard'))->assertForbidden();
    }

    public function test_la_page_activite_et_performance_a_ses_deux_sections(): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $this->admin->id, 'company_id' => $this->entreprise->id, 'action' => 'CREATE',
            'model_type' => 'App\\Models\\PlanTiers', 'model_id' => 999999, 'description' => 'Tiers',
            'payload' => json_encode(['cree' => ['numero_de_tiers' => '411TEST', 'intitule' => 'CLIENT TEST']]),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->super)->get(route('superadmin.activite'))
            ->assertOk()
            ->assertSee('Par entreprise')
            ->assertSee('Par utilisateur')
            ->assertSee('Fil d\'activité', false)
            ->assertSee('PILOTAGE TEST');

        MesuresPerformance::enregistrer('accounting_balance', 'page', $this->entreprise->id, $this->admin->id, 1500);
        $this->actingAs($this->super)->get(route('superadmin.activite', ['onglet' => 'performance']))
            ->assertOk()
            ->assertSee('Pages et actions les plus lentes')
            ->assertSee('accounting_balance')
            ->assertSee('PILOTAGE TEST');
    }

    public function test_les_anciennes_adresses_redirigent_vers_la_page_unique(): void
    {
        $this->actingAs($this->super)->get('/superadmin/activities')
            ->assertRedirect(route('superadmin.activite', ['onglet' => 'activite']));
        $this->actingAs($this->super)->get('/superadmin/reports')
            ->assertRedirect(route('superadmin.activite', ['onglet' => 'performance']));
    }

    public function test_le_middleware_enregistre_les_temps_agreges(): void
    {
        DB::table(MesuresPerformance::TABLE)->delete();

        $this->actingAs($this->admin)->withSession(['current_company_id' => $this->entreprise->id])
            ->get(route('notifications.index'));
        $this->actingAs($this->admin)->withSession(['current_company_id' => $this->entreprise->id])
            ->get(route('notifications.index'));

        $ligne = DB::table(MesuresPerformance::TABLE)
            ->where('route', 'notifications.index')->where('user_id', $this->admin->id)->first();
        $this->assertNotNull($ligne, 'La requête doit être mesurée.');
        $this->assertSame($this->entreprise->id, (int) $ligne->company_id);
        $this->assertSame(2, (int) $ligne->nb, 'Deux requêtes, une seule ligne agrégée.');
        $this->assertSame(2, (int) $ligne->t100 + (int) $ligne->t300 + (int) $ligne->t1000 + (int) $ligne->t3000 + (int) $ligne->tplus);

        // Les appels en boucle (compteur de la cloche) ne sont pas mesurés.
        $this->actingAs($this->admin)->getJson(route('api.notifications.unread_count'));
        $this->assertFalse(DB::table(MesuresPerformance::TABLE)->where('route', 'api.notifications.unread_count')->exists());

        // Les visiteurs non connectés non plus.
        auth()->logout();
        $this->get('/login');
        $this->assertSame(1, DB::table(MesuresPerformance::TABLE)->count());
    }

    public function test_estimation_du_95e_centile(): void
    {
        $this->assertSame('≤ 300 ms', MesuresPerformance::p95(['nb' => 100, 't100' => 50, 't300' => 46, 't1000' => 4]));
        $this->assertSame('> 3 s', MesuresPerformance::p95(['nb' => 10, 't100' => 5, 'tplus' => 5]));
        $this->assertSame('t1000', MesuresPerformance::tranche(301));
    }

    public function test_les_taches_super_admin_ont_disparu(): void
    {
        foreach (['index', 'create', 'store', 'show', 'edit', 'update', 'destroy', 'assign', 'status'] as $nom) {
            $this->assertFalse(Route::has('superadmin.tasks.' . $nom), "superadmin.tasks.$nom existe encore");
        }
        $this->assertFileDoesNotExist(app_path('Http/Controllers/Super/SuperAdminTaskController.php'));
        $this->assertFileDoesNotExist(resource_path('views/superadmin/tasks.blade.php'));
        $this->actingAs($this->super)->get('/superadmin/tasks')->assertNotFound();
        // Les tâches des entreprises restent en place.
        $this->assertTrue(Route::has('admin.taches'));
        $this->assertTrue(class_exists(\App\Models\AdminTask::class));
    }

    public function test_le_menu_super_admin_n_a_que_deux_rubriques(): void
    {
        $html = $this->actingAs($this->super)->get(route('superadmin.dashboard'))->assertOk()->getContent();
        preg_match_all('/<div class="menu-section"[^>]*data-section-id="([a-z_]+)"/', $html, $m);
        $this->assertSame(['pilotage', 'gouvernance'], array_values(array_unique($m[1])));
        $this->assertStringContainsString('Activité &amp; performance', $html);
        $this->assertStringNotContainsString('Tâches Administratives', $html);
    }

    public function test_notifications_du_super_admin_et_annonce_aux_entreprises(): void
    {
        $this->actingAs($this->super)->get(route('notifications.index'))
            ->assertOk()->assertSee('Nouvelle annonce')->assertSee('Annonces envoyées');

        $this->actingAs($this->super)->post(route('superadmin.notifications.annonce'), [
            'titre' => 'Maintenance', 'message' => 'Coupure samedi soir.', 'type' => 'warning',
            'cible' => 'choix', 'company_ids' => [$this->entreprise->id], 'destinataires' => 'admins',
        ])->assertRedirect(route('notifications.index'));

        $n = InternalNotification::where('receiver_id', $this->admin->id)->where('title', 'Maintenance')->first();
        $this->assertNotNull($n);
        $this->assertSame($this->entreprise->id, (int) $n->company_id);

        // L'administrateur la voit dans les notifications de son entreprise.
        $this->actingAs($this->admin)->withSession(['current_company_id' => $this->entreprise->id])
            ->get(route('notifications.index'))->assertOk()->assertSee('Coupure samedi soir.');

        // Un administrateur ne peut pas diffuser d'annonce.
        $this->actingAs($this->admin)->post(route('superadmin.notifications.annonce'), [
            'titre' => 'X', 'message' => 'Y', 'type' => 'info', 'cible' => 'toutes', 'destinataires' => 'tous',
        ])->assertForbidden();
    }

    public function test_configuration_regroupe_visibilite_des_pages_et_ia(): void
    {
        $this->actingAs($this->super)->get(route('superadmin.configuration'))
            ->assertOk()->assertSee('Visibilité des pages')->assertSee('Balance');
        $this->actingAs($this->super)->get(route('superadmin.pages.index'))->assertOk()->assertSee('Régler');
        $this->actingAs($this->super)->get(route('superadmin.ia.index'))->assertOk()->assertSee('Entreprises liées à l');

        $this->actingAs($this->super)->post(route('superadmin.pages.rules.store'), [
            'route_name' => 'accounting_balance', 'scope' => 'company', 'company_ids' => [$this->entreprise->id],
            'is_visible' => 0, 'reason' => 'Test',
        ])->assertRedirect(route('superadmin.configuration', ['onglet' => 'pages']));
        $this->assertTrue(SuperAdminPageRule::where('route_name', 'accounting_balance')->where('company_id', $this->entreprise->id)->where('is_visible', false)->exists());

        $this->actingAs($this->super)->get(route('superadmin.configuration'))->assertSee('Masquée pour 1 entreprise(s)');
    }
}
