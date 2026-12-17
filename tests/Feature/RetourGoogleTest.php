<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as UtilisateurGoogle;
use Mockery;
use Tests\TestCase;

/**
 * Retour de Google après le choix du compte.
 *
 * Le 17/12/2026, Google renvoyait sur /auth/callback (l'adresse déclarée en
 * production) alors que l'application n'écoutait que /auth/google/callback :
 * page 404 juste après la connexion.
 */
class RetourGoogleTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
    }

    private function simulerGoogle(string $email, string $id = 'g-123'): void
    {
        $googleUser = (new UtilisateurGoogle())->map([
            'id' => $id,
            'name' => 'Awa Kone',
            'email' => $email,
            'avatar' => null,
        ]);

        $pilote = Mockery::mock(\Laravel\Socialite\Two\GoogleProvider::class);
        $pilote->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($pilote);
    }

    public function test_les_deux_adresses_de_retour_existent(): void
    {
        $this->assertTrue(\Route::has('google.callback'));
        $this->assertTrue(\Route::has('google.callback.court'));
        $this->assertSame(url('/auth/callback'), route('google.callback.court'));
    }

    public function test_le_retour_court_connecte_un_compte_existant(): void
    {
        $user = User::factory()->create([
            'email_adresse' => 'awa@exemple.ci',
            'role' => 'comptable',
            'is_active' => true,
        ]);
        $this->simulerGoogle('awa@exemple.ci');

        $reponse = $this->get('/auth/callback?state=x&code=y');

        $reponse->assertRedirect(route('accountant.space'));
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_un_echec_google_ramene_a_la_connexion_sans_404(): void
    {
        $pilote = Mockery::mock(\Laravel\Socialite\Two\GoogleProvider::class);
        $pilote->shouldReceive('user')->andThrow(new \Laravel\Socialite\Two\InvalidStateException());
        Socialite::shouldReceive('driver')->with('google')->andReturn($pilote);

        $this->get('/auth/callback?state=perime&code=y')->assertRedirect(route('login'));
    }
}
