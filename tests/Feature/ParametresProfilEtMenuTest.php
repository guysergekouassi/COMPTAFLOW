<?php

namespace Tests\Feature;

use App\Models\Cabinet;
use App\Models\Company;
use App\Models\PlanComptable;
use App\Models\User;
use App\Support\MenuLateral;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Paramètres, profil, corbeille de Mon espace, menu décidé par le serveur,
 * et réponses claires quand la session a expiré.
 */
class ParametresProfilEtMenuTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $entreprise;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Awa', 'last_name' => 'KONE']);
        $this->entreprise = Company::create([
            'company_name' => 'NEYD DISTRIBUTION', 'activity' => 'Commerce', 'juridique_form' => 'SARL',
            'email_adresse' => 'neyd' . uniqid() . '@test.ci', 'user_id' => $this->admin->id,
        ]);
        $this->admin->update(['company_id' => $this->entreprise->id]);
    }

    private function ouvrir(): self
    {
        return $this->actingAs($this->admin)->withSession(['current_company_id' => $this->entreprise->id]);
    }

    public function test_le_profil_ne_montre_que_l_essentiel(): void
    {
        $this->ouvrir()->get(route('user.profile'))
            ->assertOk()
            ->assertSee('Informations personnelles', false)
            ->assertSee('Mot de passe', false)
            ->assertSee('Sessions et sécurité', false)
            ->assertSee('NEYD DISTRIBUTION', false)
            ->assertDontSee('Habilitations Actives', false)
            ->assertDontSee('Ancienneté', false);
    }

    public function test_les_parametres_regroupent_entreprise_fiscal_et_liaison(): void
    {
        $page = $this->ouvrir()->get(route('user.settings'))->assertOk();
        $page->assertSee('Fiche entreprise', false)
            ->assertSee('Identification fiscale', false)
            ->assertSee('Liaison avec les outils externes', false)
            ->assertSee('SELFLOW', false);

        $source = file_get_contents(resource_path('views/user/settings.blade.php'));
        $this->assertStringContainsString(
            "@includeIf('parametres.partials.identification_fiscale', ['company' => \$company])",
            $source
        );
    }

    public function test_la_liaison_dit_oui_et_ne_revele_jamais_la_cle(): void
    {
        $this->entreprise->forceFill([
            'selflow_company_id' => 42,
            'selflow_sync_status' => 'active',
            'selflow_sync_key_hash' => hash('sha256', 'cle-secrete-xyz'),
            'selflow_linked_at' => now()->subDays(3),
            'selflow_last_deposit_at' => now()->subHour(),
        ])->save();

        $this->ouvrir()->get(route('user.settings', ['onglet' => 'liaison']))
            ->assertOk()
            ->assertSee('Liaison active', false)
            ->assertSee('#42', false)
            ->assertSee(strtoupper(substr(hash('sha256', 'cle-secrete-xyz'), 0, 8)), false)
            ->assertDontSee('cle-secrete-xyz', false);
    }

    public function test_le_cabinet_est_mentionne_dans_les_parametres_mais_pas_dans_le_menu(): void
    {
        $cabinet = Cabinet::create(['nom' => 'DC-KNOWING', 'code' => 'CAB' . rand(1000, 9999), 'user_id' => $this->admin->id]);
        $this->entreprise->forceFill(['cabinet_id' => $cabinet->id])->save();

        $page = $this->ouvrir()->get(route('user.settings'))->assertOk();
        $page->assertSee('Comptabilité gérée par le cabinet', false);

        $menu = $this->ouvrir()->get(route('user.profile'))->getContent();
        preg_match('/<div class="brand-text">(.*?)<\/div>\s*<\/div>\s*<\/div>/s', $menu, $bloc);
        $this->assertStringContainsString('NEYD DISTRIBUTION', $bloc[1] ?? '');
        $this->assertStringNotContainsString('DC-KNOWING', $bloc[1] ?? '');
    }

    public function test_les_anciennes_pages_redirigent_vers_les_parametres(): void
    {
        $this->ouvrir()->get('/compagny_information')->assertRedirect(route('user.settings', ['onglet' => 'entreprise']));
        $this->ouvrir()->get('/admin/config/hub')->assertRedirect(route('user.settings', ['onglet' => 'liaison']));
        $this->assertFileDoesNotExist(resource_path('views/admin/config/hub.blade.php'));
        $this->assertArrayNotHasKey('admin.config.hub', config('accounting_permissions.permissions')['Paramétrage comptable']);
    }

    public function test_le_menu_ne_propose_plus_de_masquer_les_options_et_porte_le_nouveau_nom(): void
    {
        $page = $this->ouvrir()->get(route('user.profile'))->getContent();
        $this->assertStringNotContainsString('Masquer les options', $page);
        $this->assertStringContainsString('Paramétrage comptable', $page);
        $this->assertStringNotContainsString('Configuration Entreprise', $page);
        $this->assertStringContainsString('Retour à mes entreprises', $page);
    }

    public function test_le_serveur_choisit_la_rubrique_de_la_page_ouverte(): void
    {
        $html = '<div class="menu-section"><div class="menu-section-header">Pilotage</div>'
            . '<a href="/tdb" class="menu-link-new ">TdB</a></div>'
            . '<div class="menu-section" data-section-id="configuration"><div class="menu-section-header">Paramétrage comptable</div>'
            . '<a href="/plan" class="menu-link-new active">Plan</a><a href="/masquee" class="menu-link-new ">X</a></div>'
            . '<div class="menu-section"><div class="menu-section-header">Rapports</div><a href="/gl" class="menu-link-new ">GL</a></div>';

        $r = MenuLateral::preparer($html, ['/masquee'], 'pilotage');

        $this->assertSame('configuration', $r['courante']);
        $this->assertSame(['pilotage' => '/tdb', 'configuration' => '/plan'], $r['rubriques']);
        $this->assertStringContainsString('data-section-id="configuration" data-rubrique-courante="1"', $r['html']);
        $this->assertStringContainsString('data-menu-masque="1"', $r['html']);
        // Les blocs sans onglet propre (Rapports) vont sous Pilotage.
        $this->assertSame(2, substr_count($r['html'], 'data-section-id="pilotage"'));

        // Page hors menu : la dernière rubrique ouverte est gardée.
        $sansActif = str_replace('menu-link-new active', 'menu-link-new ', $html);
        $this->assertSame('configuration', MenuLateral::preparer($sansActif, [], 'configuration')['courante']);
    }

    public function test_la_page_rendue_cache_les_autres_rubriques_des_le_serveur(): void
    {
        $page = $this->ouvrir()->withSession(['current_company_id' => $this->entreprise->id])
            ->get(route('admin.config.plan_comptable'))->assertOk()->getContent();

        $this->assertStringContainsString('data-section-id="configuration" data-rubrique-courante="1"', $page);
        $this->assertMatchesRegularExpression('/class="nav-h-item active"\s+data-target="configuration"/', $page);
        $this->assertStringStartsWith('<!DOCTYPE html>', ltrim(preg_replace('/^\s*/', '', $page)));
    }

    public function test_corbeille_de_mon_espace_liste_et_restaure_ses_propres_entreprises(): void
    {
        $aJeter = Company::create([
            'company_name' => 'A JETER', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'jeter' . uniqid() . '@test.ci', 'user_id' => $this->admin->id,
        ]);
        DB::table('company_user')->insert(['company_id' => $aJeter->id, 'user_id' => $this->admin->id, 'role' => 'admin', 'created_at' => now(), 'updated_at' => now()]);
        PlanComptable::create(['company_id' => $aJeter->id, 'user_id' => $this->admin->id, 'numero_de_compte' => '60100000', 'intitule' => 'ACHATS']);

        $autre = User::factory()->create(['role' => 'admin']);
        $etrangere = Company::create([
            'company_name' => 'PAS A MOI', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'autre' . uniqid() . '@test.ci', 'user_id' => $autre->id,
        ]);
        $etrangere->delete();

        $this->actingAs($this->admin)->delete(route('accountant.space.company.destroy', $aJeter->id))->assertRedirect();
        $this->assertSoftDeleted('companies', ['id' => $aJeter->id]);

        $this->actingAs($this->admin)->get(route('accountant.space', ['page' => 'corbeille']))
            ->assertOk()
            ->assertSee('A JETER', false)
            ->assertDontSee('PAS A MOI', false)
            ->assertSee('page-section active" id="section-corbeille', false);

        // Pas de restauration de l'entreprise d'un autre.
        $this->actingAs($this->admin)->post(route('accountant.space.corbeille.restaurer', $etrangere->id));
        $this->assertSoftDeleted('companies', ['id' => $etrangere->id]);

        $this->actingAs($this->admin)->post(route('accountant.space.corbeille.restaurer', $aJeter->id))->assertRedirect();
        $this->assertNotSoftDeleted('companies', ['id' => $aJeter->id]);
        $this->assertTrue(PlanComptable::withoutGlobalScopes()->where('company_id', $aJeter->id)->where('numero_de_compte', '60100000')->exists());
        $this->assertTrue(DB::table('company_user')->where('company_id', $aJeter->id)->where('user_id', $this->admin->id)->exists());
    }

    public function test_corbeille_effacement_definitif(): void
    {
        $aJeter = Company::create([
            'company_name' => 'A EFFACER', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'eff' . uniqid() . '@test.ci', 'user_id' => $this->admin->id,
        ]);
        $aJeter->delete();

        $this->actingAs($this->admin)->delete(route('accountant.space.corbeille.supprimer', $aJeter->id))->assertRedirect();
        $this->assertDatabaseMissing('companies', ['id' => $aJeter->id]);
    }

    public function test_session_expiree_en_ajax_repond_en_francais(): void
    {
        $this->withMiddleware();
        $reponse = $this->actingAs($this->admin)
            ->withHeaders(['Accept' => 'application/json'])
            ->post(route('notifications.tout_lire'), ['_token' => 'faux']);

        // En test, le jeton n'est pas vérifié : on vérifie la réponse du gestionnaire directement.
        $exception = new \Illuminate\Session\TokenMismatchException('CSRF token mismatch.');
        $requete = \Illuminate\Http\Request::create('/x', 'POST', [], [], [], ['HTTP_ACCEPT' => 'application/json']);
        $rendu = app(\Illuminate\Contracts\Debug\ExceptionHandler::class)->render($requete, $exception);
        $this->assertSame(419, $rendu->getStatusCode());
        $this->assertStringContainsString('session a expir', json_decode($rendu->getContent(), true)['message']);
    }

    public function test_les_pages_d_erreur_sont_en_francais(): void
    {
        $this->get('/une-page-qui-n-existe-pas')->assertNotFound()->assertSee('Page introuvable', false);
        $this->assertFileExists(resource_path('views/errors/419.blade.php'));
        $this->assertFileExists(resource_path('views/errors/503.blade.php'));
    }
}
