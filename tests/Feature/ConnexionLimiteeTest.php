<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Connexion : on ne laisse plus essayer des mots de passe (ou des codes
 * d'entreprise) à l'infini, et la session change d'identifiant à la connexion.
 *
 * Avant : /login, /login/company et /api/v1/login acceptaient un nombre
 * illimité d'essais, et l'identifiant de session d'avant la connexion restait
 * valable après (fixation de session).
 */
class ConnexionLimiteeTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        RateLimiter::clear('connexion:web:jean@cabinet.ci|127.0.0.1');
        RateLimiter::clear('connexion:entreprise:jean@cabinet.ci|127.0.0.1');
        RateLimiter::clear('connexion:entreprise-ip:127.0.0.1');
        RateLimiter::clear('connexion:api:jean@cabinet.ci|127.0.0.1');

        $this->user = User::factory()->create([
            'email_adresse' => 'jean@cabinet.ci',
            'password' => Hash::make('bon-mot-de-passe'),
            'role' => 'comptable',
        ]);
    }

    public function test_cinq_mauvais_mots_de_passe_bloquent_meme_le_bon(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'email_adresse' => 'jean@cabinet.ci',
                'password' => 'essai-' . $i,
            ])->assertSessionHasErrors(['email_adresse' => 'Identifiants incorrects']);
        }

        // Sixième essai, même avec le bon mot de passe : refusé, délai annoncé.
        $reponse = $this->from('/login')->post('/login', [
            'email_adresse' => 'jean@cabinet.ci',
            'password' => 'bon-mot-de-passe',
        ]);

        $reponse->assertRedirect('/login');
        $erreur = session('errors')->first('email_adresse');
        $this->assertStringContainsString('Trop de tentatives de connexion', $erreur);
        $this->assertMatchesRegularExpression('/Réessayez dans \d+ secondes?\./', $erreur);
        $this->assertGuest();
    }

    public function test_les_essais_sont_comptes_par_email_et_ne_bloquent_pas_les_autres(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->from('/login')->post('/login', [
                'email_adresse' => 'autre@cabinet.ci',
                'password' => 'x',
            ]);
        }

        $this->from('/login')->post('/login', [
            'email_adresse' => 'jean@cabinet.ci',
            'password' => 'bon-mot-de-passe',
        ])->assertRedirect(route('accountant.space'));

        $this->assertAuthenticatedAs($this->user);
        RateLimiter::clear('connexion:web:autre@cabinet.ci|127.0.0.1');
    }

    public function test_une_connexion_reussie_remet_le_compteur_a_zero(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->from('/login')->post('/login', ['email_adresse' => 'jean@cabinet.ci', 'password' => 'x']);
        }

        $this->post('/login', ['email_adresse' => 'jean@cabinet.ci', 'password' => 'bon-mot-de-passe'])
            ->assertRedirect(route('accountant.space'));

        $this->assertSame(0, RateLimiter::attempts('connexion:web:jean@cabinet.ci|127.0.0.1'));
    }

    public function test_la_connexion_change_l_identifiant_et_le_jeton_de_session(): void
    {
        $nomCookie = config('session.cookie');
        $idAvant = str_repeat('a', 40);

        // Un mauvais essai ne connecte pas et ne change rien.
        $this->withCookie($nomCookie, $idAvant)->from('/login')
            ->post('/login', ['email_adresse' => 'jean@cabinet.ci', 'password' => 'x']);
        $this->assertSame($idAvant, $this->app['session.store']->getId());

        // La connexion réussie donne un nouvel identifiant et un nouveau jeton
        // CSRF : ce qu'un tiers connaissait avant la connexion ne sert plus.
        $this->withSession(['_token' => 'jeton-connu-avant'])
            ->withCookie($nomCookie, $idAvant)
            ->post('/login', [
                '_token' => 'jeton-connu-avant',
                'email_adresse' => 'jean@cabinet.ci',
                'password' => 'bon-mot-de-passe',
            ])->assertRedirect(route('accountant.space'));

        $this->assertAuthenticatedAs($this->user);
        $this->assertNotSame($idAvant, $this->app['session.store']->getId(),
            "L'identifiant de session connu avant la connexion ne doit plus servir après.");
        $this->assertNotSame('jeton-connu-avant', $this->app['session.store']->token(),
            'Le jeton CSRF connu avant la connexion ne doit plus servir après.');
    }

    public function test_connexion_par_code_entreprise_limitee_et_session_renouvelee(): void
    {
        $societe = Company::create([
            'company_name' => 'Société A', 'company_code' => 'CODE-A-2026',
            'activity' => 'Test', 'juridique_form' => 'SARL',
        ]);
        $this->user->update(['company_id' => $societe->id]);

        // On devine des codes : 5 échecs, puis blocage, même avec le bon code.
        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login/company', [
                'email_adresse' => 'jean@cabinet.ci',
                'company_code' => 'CODE-FAUX-' . $i,
            ])->assertSessionHasErrors('company_code');
        }

        $this->from('/login')->post('/login/company', [
            'email_adresse' => 'jean@cabinet.ci',
            'company_code' => 'CODE-A-2026',
        ])->assertRedirect('/login');
        $this->assertStringContainsString('Trop de tentatives de connexion',
            session('errors')->first('company_code'));
        $this->assertGuest();

        // Le délai passé, la connexion par code marche toujours sans mot de
        // passe (décision du propriétaire), avec une session neuve.
        RateLimiter::clear('connexion:entreprise:jean@cabinet.ci|127.0.0.1');
        RateLimiter::clear('connexion:entreprise-ip:127.0.0.1');

        $nomCookie = config('session.cookie');
        $idAvant = str_repeat('b', 40);
        $this->withSession(['_token' => 'jeton-connu-avant'])
            ->withCookie($nomCookie, $idAvant)->post('/login/company', [
                '_token' => 'jeton-connu-avant',
                'email_adresse' => 'jean@cabinet.ci',
                'company_code' => 'CODE-A-2026',
            ])->assertRedirect();

        $this->assertAuthenticatedAs($this->user);
        $this->assertSame($societe->id, session('current_company_id'));
        $this->assertNotSame($idAvant, $this->app['session.store']->getId());
        $this->assertNotSame('jeton-connu-avant', $this->app['session.store']->token());
    }

    public function test_changer_d_email_a_chaque_essai_de_code_bute_sur_la_limite_par_ip(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->from('/login')->post('/login/company', [
                'email_adresse' => "essai{$i}@pirate.ci",
                'company_code' => 'CODE-' . $i,
            ]);
        }

        $this->from('/login')->post('/login/company', [
            'email_adresse' => 'encore@pirate.ci',
            'company_code' => 'CODE-X',
        ]);
        $this->assertStringContainsString('Trop de tentatives de connexion',
            session('errors')->first('company_code'));

        for ($i = 0; $i < 20; $i++) {
            RateLimiter::clear("connexion:entreprise:essai{$i}@pirate.ci|127.0.0.1");
        }
    }

    public function test_api_login_limitee_avec_reponse_429(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/login', [
                'email' => 'jean@cabinet.ci', 'password' => 'x', 'device_name' => 'test',
            ])->assertStatus(422);
        }

        $reponse = $this->postJson('/api/v1/login', [
            'email' => 'jean@cabinet.ci', 'password' => 'bon-mot-de-passe', 'device_name' => 'test',
        ]);

        $reponse->assertStatus(429)->assertHeader('Retry-After');
        $this->assertStringContainsString('Trop de tentatives de connexion', $reponse->json('message'));
        $this->assertArrayNotHasKey('token', $reponse->json());
    }

    public function test_api_login_normale_fonctionne(): void
    {
        $this->postJson('/api/v1/login', [
            'email' => 'jean@cabinet.ci', 'password' => 'bon-mot-de-passe', 'device_name' => 'test',
        ])->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'email']]);
    }
}
