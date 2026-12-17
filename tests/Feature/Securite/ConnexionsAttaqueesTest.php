<?php

namespace Tests\Feature\Securite;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Connexions attaquées : essais en rafale, super admin par code
 * d'entreprise, comptes désactivés qui gardaient l'API, jetons révoqués.
 */
class ConnexionsAttaqueesTest extends TestCase
{
    use DatabaseTransactions;
    use DeuxSocietes;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDeuxSocietes();
        RateLimiter::clear('connexion:web-ip:127.0.0.1');
        RateLimiter::clear('connexion:api-ip:127.0.0.1');
        RateLimiter::clear('connexion:entreprise-ip:127.0.0.1');
    }

    public function test_un_mot_de_passe_essaye_sur_beaucoup_de_comptes_est_freine_par_adresse_ip(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->post('/login', ['email_adresse' => "victime$i@test.ci", 'password' => 'Azerty123'])->assertSessionHasErrors('email_adresse');
        }

        // 21e essai, sur un compte existant et avec le bon mot de passe : refusé tant que l'IP est freinée.
        $this->post('/login', ['email_adresse' => 'soca-admin@test.ci', 'password' => 'Secret-123!'])
            ->assertSessionHasErrors('email_adresse');
        $this->assertGuest();

        RateLimiter::clear('connexion:web-ip:127.0.0.1');
        $this->post('/login', ['email_adresse' => 'soca-admin@test.ci', 'password' => 'Secret-123!'])->assertRedirect();
        $this->assertAuthenticatedAs($this->adminA);
    }

    public function test_api_mobile_freinee_par_adresse_ip(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/v1/login', ['email' => "victime$i@test.ci", 'password' => 'x', 'device_name' => 't'])->assertStatus(422);
        }
        $this->postJson('/api/v1/login', ['email' => 'soca-admin@test.ci', 'password' => 'Secret-123!', 'device_name' => 't'])->assertStatus(429);
    }

    public function test_le_super_admin_ne_se_connecte_pas_par_code_d_entreprise(): void
    {
        // Le super admin rattaché à la société A : code + email suffisaient pour ouvrir toute la plateforme.
        $this->superAdmin->forceFill(['company_id' => self::A])->save();

        $this->post('/login/company', ['email_adresse' => 'sa-securite@test.ci', 'company_code' => 'SOCA-CODE' . self::A])
            ->assertSessionHasErrors('email_adresse');
        $this->assertGuest();

        // L'administrateur de la société, lui, entre toujours par le code (choix du propriétaire).
        $this->post('/login/company', ['email_adresse' => 'soca-admin@test.ci', 'company_code' => 'SOCA-CODE' . self::A])->assertRedirect();
        $this->assertAuthenticatedAs($this->adminA);
    }

    public function test_un_compte_desactive_n_obtient_plus_de_jeton_et_perd_le_sien(): void
    {
        $jeton = $this->postJson('/api/v1/login', ['email' => 'soca-admin@test.ci', 'password' => 'Secret-123!', 'device_name' => 't'])
            ->assertOk()->json('token');
        $this->withToken($jeton)->getJson('/api/v1/user')->assertOk();

        $this->adminA->forceFill(['is_active' => false])->save();
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/v1/login', ['email' => 'soca-admin@test.ci', 'password' => 'Secret-123!', 'device_name' => 't'])->assertForbidden();
        $this->withToken($jeton)->getJson('/api/v1/user')->assertForbidden();
        $this->withToken($jeton)->getJson('/api/v1/entries')->assertForbidden();

        // Société bloquée : même chose pour ses membres.
        $this->app['auth']->forgetGuards();
        DB::table('companies')->where('id', self::B)->update(['is_blocked' => 1]);
        $this->postJson('/api/v1/login', ['email' => 'zzsecretb-admin@test.ci', 'password' => 'Secret-123!', 'device_name' => 't'])->assertForbidden();
    }

    public function test_un_jeton_revoque_est_refuse(): void
    {
        $jeton = $this->postJson('/api/v1/login', ['email' => 'soca-admin@test.ci', 'password' => 'Secret-123!', 'device_name' => 't'])->json('token');
        $this->withToken($jeton)->postJson('/api/v1/logout')->assertOk();
        $this->app['auth']->forgetGuards();

        $this->withToken($jeton)->getJson('/api/v1/user')->assertUnauthorized();
        $this->withToken('1|faux-jeton')->getJson('/api/v1/user')->assertUnauthorized();
    }

    public function test_une_session_web_ne_survit_pas_a_la_desactivation(): void
    {
        $this->enSociete($this->adminA, self::A)->get('/accounting_entry_list')->assertOk();

        $this->adminA->forceFill(['is_active' => false])->save();
        $this->enSociete(User::find(self::A), self::A)->get('/accounting_entry_list')->assertRedirect('/login');
        $this->assertGuest();
    }
}
