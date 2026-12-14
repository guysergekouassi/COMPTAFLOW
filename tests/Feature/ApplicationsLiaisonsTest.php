<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Support\CodeLiaison;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Applications & liaisons : liaison d'application à application par le code
 * NOMAPP:CODE, association des dossiers, anciennes adresses et contrats de payload.
 */
class ApplicationsLiaisonsTest extends TestCase
{
    use DatabaseTransactions;

    private User $superAdmin;
    private Company $dossierA;
    private Company $dossierB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->superAdmin = User::factory()->create(['role' => 'super_admin']);
        $this->dossierA = Company::create(['company_name' => 'DOSSIER A', 'activity' => 'Test', 'juridique_form' => 'SARL', 'email_adresse' => 'a@liaison.ci', 'is_active' => true]);
        $this->dossierB = Company::create(['company_name' => 'DOSSIER B', 'activity' => 'Test', 'juridique_form' => 'SARL', 'email_adresse' => 'b@liaison.ci', 'is_active' => true]);
    }

    /** Le Super Admin connecte une app maison ; renvoie [id, code affiché]. */
    private function connecter(string $nom = 'RH-FLOW', string $url = 'https://rh.example.com'): array
    {
        $reponse = $this->actingAs($this->superAdmin)->post(route('superadmin.applications.store'), [
            'name' => $nom, 'type' => 'maison', 'app_url' => $url,
        ]);
        $reponse->assertRedirect();
        $flash = session('integration_pairing_code');
        $id = (int) DB::table('integration_applications')->where('name', $nom)->value('id');

        return [$id, $flash['code']];
    }

    public function test_le_code_est_genere_au_format_nomapp_code_et_seule_son_empreinte_est_gardee(): void
    {
        [$id, $affiche] = $this->connecter('Contact Flow', 'https://contact.example.com');

        $this->assertMatchesRegularExpression('/^CONTACT-FLOW:cf_link_[A-Za-z0-9]{48}$/', $affiche);
        [, $code] = CodeLiaison::decomposer($affiche);
        $app = DB::table('integration_applications')->find($id);
        $this->assertSame(hash('sha256', $code), $app->pairing_code_hash);
        $this->assertNull($app->pairing_code_used_at);
        $this->assertStringNotContainsString($code, json_encode($app));
    }

    public function test_la_poignee_de_main_etablit_la_liaison_et_garde_le_code_partenaire(): void
    {
        [$id, $affiche] = $this->connecter();

        $this->postJson('/api/integration/pairing/redeem', [
            'pairing_code' => "  {$affiche}\n",
            'app_url' => 'https://rh.example.com/accueil',
            'partner_code' => 'COMPTAFLOW:code-de-rh-flow-123',
        ])->assertOk()
            ->assertJsonPath('linked', true)
            ->assertJsonPath('application.name', 'RH-FLOW')
            ->assertJsonStructure(['client_id', 'client_secret', 'api_base_url']);

        $app = DB::table('integration_applications')->find($id);
        $this->assertNotNull($app->pairing_code_used_at);
        $this->assertSame(hash('sha256', 'code-de-rh-flow-123'), $app->partner_code_hash);
        $this->assertNotSame('code-de-rh-flow-123', $app->partner_code_encrypted);
    }

    public function test_un_mauvais_code_une_autre_url_ou_une_autre_application_sont_refuses(): void
    {
        [$id, $affiche] = $this->connecter();
        [, $code] = CodeLiaison::decomposer($affiche);

        $this->postJson('/api/integration/pairing/redeem', ['pairing_code' => 'RH-FLOW:cf_link_faux'])
            ->assertUnauthorized()->assertJsonPath('reason', 'unknown_code');
        $this->postJson('/api/integration/pairing/redeem', ['pairing_code' => $affiche, 'app_url' => 'https://pirate.example.net'])
            ->assertUnauthorized()->assertJsonPath('reason', 'url_mismatch');
        $this->postJson('/api/integration/pairing/redeem', ['pairing_code' => 'SELFLOW:' . $code])
            ->assertUnauthorized()->assertJsonPath('reason', 'application_mismatch');

        $this->assertNull(DB::table('integration_applications')->where('id', $id)->value('pairing_code_used_at'));
    }

    public function test_un_nouveau_code_invalide_l_ancien(): void
    {
        [$id, $ancien] = $this->connecter();
        $this->actingAs($this->superAdmin)->post(route('superadmin.applications.code', $id))->assertRedirect();
        $nouveau = session('integration_pairing_code')['code'];

        $this->assertNotSame($ancien, $nouveau);
        $this->postJson('/api/integration/pairing/redeem', ['pairing_code' => $ancien])->assertUnauthorized();
        $this->postJson('/api/integration/pairing/redeem', ['pairing_code' => $nouveau])->assertOk();
    }

    public function test_association_des_dossiers_et_isolation_entre_applications(): void
    {
        Http::fake([
            'https://rh.example.com/api/integration/companies' => Http::response(['data' => [['id' => 12, 'name' => 'RH Douze'], ['id' => 13, 'name' => 'RH Treize']]]),
            'https://contact.example.com/api/integration/companies' => Http::response(['data' => [['id' => 'c1', 'name' => 'Contact Un']]]),
        ]);
        [$rh, $codeRh] = $this->connecter();
        [$contact, $codeContact] = $this->connecter('Contact Flow', 'https://contact.example.com');

        // Avant la poignée de main, la cible ne lit rien.
        $this->getJson('/api/integration/dossiers', ['X-Integration-Pairing-Code' => $codeRh])->assertUnauthorized();
        $this->postJson('/api/integration/pairing/redeem', ['pairing_code' => $codeRh])->assertOk();
        $this->postJson('/api/integration/pairing/redeem', ['pairing_code' => $codeContact])->assertOk();

        // Le catalogue de la cible est lu par COMPTAFLOW avec le code.
        $this->actingAs($this->superAdmin)->getJson(route('superadmin.applications.partner_companies', $rh))
            ->assertOk()->assertJsonPath('data.0.name', 'RH Douze');
        Http::assertSent(fn ($r) => $r->url() === 'https://rh.example.com/api/integration/companies'
            && $r->hasHeader('X-Integration-Pairing-Code', CodeLiaison::decomposer($codeRh)[1]));

        $this->actingAs($this->superAdmin)->post(route('superadmin.applications.link', $rh), [
            'company_id' => $this->dossierA->id, 'partner_company_id' => '12', 'partner_company_name' => 'RH Douze',
        ])->assertSessionHas('success');
        // Le même dossier RH-FLOW ne peut pas servir à un second dossier COMPTAFLOW.
        $this->actingAs($this->superAdmin)->post(route('superadmin.applications.link', $rh), [
            'company_id' => $this->dossierB->id, 'partner_company_id' => '12', 'partner_company_name' => 'RH Douze',
        ])->assertSessionHas('error');
        // Un dossier inconnu du catalogue distant est refusé.
        $this->actingAs($this->superAdmin)->post(route('superadmin.applications.link', $rh), [
            'company_id' => $this->dossierB->id, 'partner_company_id' => '99', 'partner_company_name' => 'Inventé',
        ])->assertSessionHas('error');
        $this->actingAs($this->superAdmin)->post(route('superadmin.applications.link', $contact), [
            'company_id' => $this->dossierB->id, 'partner_company_id' => 'c1', 'partner_company_name' => 'Contact Un',
        ])->assertSessionHas('success');

        // Chaque application ne lit que ses propres paires.
        $lus = $this->getJson('/api/integration/dossiers', ['X-Integration-Pairing-Code' => $codeRh])->assertOk()->json('data');
        $this->assertCount(1, $lus);
        $this->assertSame($this->dossierA->id, $lus[0]['comptaflow_company_id']);
        $this->assertSame('12', $lus[0]['partner_company_id']);
        $lus = $this->getJson('/api/integration/dossiers', ['X-Integration-Pairing-Code' => $codeContact])->assertOk()->json('data');
        $this->assertSame([$this->dossierB->id], array_column($lus, 'comptaflow_company_id'));

        $this->getJson('/api/integration/dossiers', ['X-Integration-Pairing-Code' => 'RH-FLOW:cf_link_faux'])->assertUnauthorized();
        $this->getJson('/api/integration/dossiers')->assertUnauthorized();

        // Délier retire la paire.
        $this->actingAs($this->superAdmin)->delete(route('superadmin.applications.unlink', [$rh, $this->dossierA->id]))->assertSessionHas('success');
        $this->assertSame([], $this->getJson('/api/integration/dossiers', ['X-Integration-Pairing-Code' => $codeRh])->json('data'));
    }

    public function test_la_page_et_les_anciennes_adresses(): void
    {
        [$id] = $this->connecter();
        $this->actingAs($this->superAdmin)->get(route('superadmin.applications.index'))->assertOk()->assertSee('Apps maison')->assertSee('RH-FLOW');
        $this->actingAs($this->superAdmin)->get(route('superadmin.applications.index', ['onglet' => 'externes']))->assertOk()->assertSee('Apps externes');

        $this->actingAs($this->superAdmin)->get('/superadmin/liaison-compta-apk')->assertRedirect(route('superadmin.applications.index'));
        $this->actingAs($this->superAdmin)->get('/superadmin/liaison-compta-apk/maison?application=' . $id)->assertRedirect(route('superadmin.applications.index', ['application' => $id]));
        $this->actingAs($this->superAdmin)->get('/superadmin/liaison-compta-apk/externe')->assertRedirect(route('superadmin.applications.index', ['onglet' => 'externes']));

        $admin = User::factory()->create(['role' => 'admin', 'company_id' => $this->dossierA->id]);
        $this->actingAs($admin)->get(route('superadmin.applications.index'))->assertForbidden();
    }

    public function test_les_contrats_de_payload_se_telechargent(): void
    {
        $this->actingAs($this->superAdmin)->get(route('superadmin.payloads.index'))->assertOk()->assertSee('Déverser des écritures');
        foreach (['liaison' => 'LIAISON', 'referentiel' => 'RÉFÉRENTIEL', 'ecritures' => 'DÉVERSER DES ÉCRITURES', 'pieces' => 'PIÈCES'] as $type => $attendu) {
            $reponse = $this->actingAs($this->superAdmin)->get(route('superadmin.payloads.download', $type));
            $reponse->assertOk();
            $this->assertStringContainsString('text/plain', $reponse->headers->get('Content-Type'));
            $this->assertStringContainsString($attendu, file_get_contents($reponse->baseResponse->getFile()->getPathname()));
        }
        $this->actingAs($this->superAdmin)->get(route('superadmin.payloads.download', 'inconnu'))->assertNotFound();
        $this->actingAs($this->superAdmin)->get(route('superadmin.integration-docs.index'))->assertOk()->assertSee('À faire côté application cible');
    }

    public function test_chaque_route_citee_par_les_contrats_existe(): void
    {
        $routes = collect(app('router')->getRoutes()->getRoutes())
            ->flatMap(fn ($r) => array_map(fn ($m) => $m . ' /' . $r->uri(), $r->methods()))->all();
        foreach (\App\Http\Controllers\Super\SuperAdminPayloadController::CONTRATS as $contrat) {
            foreach ($contrat['routes'] as $route) {
                $this->assertContains($route, $routes, "Route citée mais absente : $route");
            }
        }
    }
}
