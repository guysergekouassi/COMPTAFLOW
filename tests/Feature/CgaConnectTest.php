<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\LoginController;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * CGA Connect, tel que fourni : l'API délivre un lien signé, le lien ouvre la
 * session sans mot de passe et mène à l'espace de l'utilisateur.
 */
class CgaConnectTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->user = User::factory()->create(['role' => null, 'is_active' => true]);
    }

    public function test_le_lien_ouvre_la_session_et_mene_a_l_espace(): void
    {
        $url = $this->get("/api/cga_connect/link/{$this->user->id}")->assertOk()->getContent();

        $this->get($url, ['Referer' => 'https://cga.example.ci/tableau'])->assertRedirect(route('accountant.space'));
        $this->assertAuthenticatedAs($this->user);
        $this->assertSame('https://cga.example.ci/tableau', session(LoginController::SESSION_RETOUR_CGA));
    }

    public function test_un_lien_non_signe_est_refuse(): void
    {
        $this->get("/cga_connect/{$this->user->id}")->assertStatus(403);
        $this->assertGuest();
    }

    public function test_compte_desactive_et_inconnu_renvoyes_au_login(): void
    {
        $inactif = User::factory()->create(['is_active' => false]);

        $this->get($this->get("/api/cga_connect/link/{$inactif->id}")->getContent())
            ->assertRedirect(route('login'))->assertSessionHas('error');
        $this->get($this->get('/api/cga_connect/link/999999')->getContent())
            ->assertRedirect(route('login'))->assertSessionHas('error', 'Utilisateur introuvable.');
        $this->assertGuest();
    }

    public function test_le_bouton_retour_seulement_pour_ceux_venus_de_cga(): void
    {
        $page = fn () => $this->get(route('accountant.space'))->getContent();

        $this->actingAs($this->user);
        $this->assertStringNotContainsString('Retour à CGA Connect', $page());

        $this->withSession([LoginController::SESSION_RETOUR_CGA => 'https://cga.example.ci']);
        $this->assertStringContainsString('Retour à CGA Connect', $page());
    }
}
