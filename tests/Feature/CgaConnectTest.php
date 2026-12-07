<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Cga\CgaConnect;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * CGA Connect : l'application CGA obtient, avec sa clé, un lien signé qui
 * ouvre la session ComptaFlow d'un utilisateur sans mot de passe.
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

    public function test_sans_cle_aucun_lien(): void
    {
        CgaConnect::genererCle();

        $this->getJson("/api/cga_connect/link/{$this->user->id}")->assertStatus(401);
        $this->getJson("/api/cga_connect/link/{$this->user->id}", ['X-CGA-Key' => 'cga_faux'])->assertStatus(401);
    }

    public function test_le_lien_ouvre_la_session(): void
    {
        $cle = CgaConnect::genererCle();

        $reponse = $this->getJson("/api/cga_connect/link/{$this->user->id}", ['X-CGA-Key' => $cle])
            ->assertOk()->assertJsonStructure(['url', 'expire_le', 'duree_minutes']);

        $this->get($reponse->json('url'))->assertRedirect(route('accountant.space'));
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_un_lien_non_signe_est_refuse(): void
    {
        CgaConnect::genererCle();

        $this->get("/cga_connect/{$this->user->id}")->assertStatus(403);
        $this->assertGuest();
    }

    public function test_le_retrait_coupe_meme_les_liens_deja_emis(): void
    {
        $cle = CgaConnect::genererCle();
        $url = $this->getJson("/api/cga_connect/link/{$this->user->id}", ['X-CGA-Key' => $cle])->json('url');

        CgaConnect::retirer();

        $this->get($url)->assertRedirect(route('login'));
        $this->assertGuest();
        $this->getJson("/api/cga_connect/link/{$this->user->id}", ['X-CGA-Key' => $cle])->assertStatus(403);

        CgaConnect::reactiver();
        $this->getJson("/api/cga_connect/link/{$this->user->id}", ['X-CGA-Key' => $cle])->assertOk();
    }

    public function test_compte_desactive_et_super_admin_refuses(): void
    {
        $cle = CgaConnect::genererCle();
        $inactif = User::factory()->create(['is_active' => false]);
        $super = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);

        $this->getJson("/api/cga_connect/link/{$inactif->id}", ['X-CGA-Key' => $cle])->assertStatus(403);
        $this->getJson("/api/cga_connect/link/{$super->id}", ['X-CGA-Key' => $cle])->assertStatus(403);
        $this->getJson('/api/cga_connect/link/999999', ['X-CGA-Key' => $cle])->assertStatus(404);
    }

    public function test_la_page_du_super_admin(): void
    {
        $super = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
        $this->actingAs($super);

        $this->post(route('superadmin.cga.cle'))->assertSessionHas('cle_cga');
        $this->get(route('superadmin.cga.index'))->assertOk()->assertSee('Active')->assertSee('Tester la connexion');
        $this->post(route('superadmin.cga.tester'), ['email' => $this->user->email_adresse])
            ->assertSessionHas('test_cga', fn ($t) => $t['lien'] !== null && collect($t['etapes'])->every(fn ($e) => $e[1]));
        $this->post(route('superadmin.cga.retirer'));
        $this->get(route('superadmin.cga.index'))->assertSee('Retirée')->assertSee('Réactiver');
    }
}
