<?php

namespace Tests\Feature;

use App\Mail\InscriptionConfirmeeMail;
use App\Models\Abonnement;
use App\Models\Cabinet;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as UtilisateurGoogle;
use Mockery;
use Tests\TestCase;

/**
 * Inscription par Google : même parcours que le formulaire classique.
 *
 * 1. nom de l'entreprise, 2. choix du pack, puis compte ouvert avec son essai
 * gratuit et un seul courriel de confirmation. Rien n'est créé et aucun
 * courriel ne part avant le choix du pack ; jamais de nom provisoire.
 */
class InscriptionGoogleTest extends TestCase
{
    use DatabaseTransactions;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        Mail::fake();
        $this->superAdmin = User::factory()->create([
            'role' => 'super_admin', 'super_admin_type' => 'primary', 'is_active' => true,
            'email_adresse' => 'superadmin@dck.ci',
        ]);
    }

    private function retourGoogle(string $email = 'awa@exemple.ci'): \Illuminate\Testing\TestResponse
    {
        $googleUser = (new UtilisateurGoogle())->map([
            'id' => 'g-' . md5($email), 'name' => 'Awa Koné', 'email' => $email, 'avatar' => null,
        ]);
        $pilote = Mockery::mock(\Laravel\Socialite\Two\GoogleProvider::class);
        $pilote->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($pilote);

        return $this->get('/auth/callback?state=x&code=y');
    }

    public function test_nouveau_compte_google_demande_d_abord_le_nom_sans_rien_creer(): void
    {
        $this->retourGoogle()->assertRedirect(route('inscription.google.entreprise'));

        $this->assertDatabaseMissing('users', ['email_adresse' => 'awa@exemple.ci']);
        $this->assertGuest();
        Mail::assertNothingSent();

        $this->get(route('inscription.google.entreprise'))
            ->assertOk()->assertSee('Étape 1 sur 2')->assertSee('awa@exemple.ci')->assertSee('value="Awa"', false);
    }

    public function test_apres_le_nom_on_arrive_au_choix_du_pack_toujours_sans_courriel(): void
    {
        $this->retourGoogle();
        $this->post(route('inscription.google.entreprise.enregistrer'), [
            'entreprise' => 'IVOIRE NEGOCE SARL', 'prenom' => 'Awa', 'nom' => 'Koné',
        ])->assertRedirect(route('inscription.google.pack'));

        $this->get(route('inscription.google.pack'))
            ->assertOk()->assertSee('Étape 2 sur 2')->assertSee('IVOIRE NEGOCE SARL')
            ->assertSee('Choisir le Pack Entreprise')->assertSee('Choisir le Pack Cabinet');

        $this->assertDatabaseMissing('users', ['email_adresse' => 'awa@exemple.ci']);
        Mail::assertNothingSent();
    }

    public function test_le_nom_est_obligatoire(): void
    {
        $this->retourGoogle();
        $this->post(route('inscription.google.entreprise.enregistrer'), ['entreprise' => '', 'prenom' => 'Awa'])
            ->assertSessionHasErrors('entreprise');
        $this->get(route('inscription.google.pack'))->assertRedirect(route('inscription.google.entreprise'));
    }

    public function test_le_choix_du_pack_ouvre_le_compte_avec_l_essai_et_un_seul_courriel(): void
    {
        $this->retourGoogle();
        $this->post(route('inscription.google.entreprise.enregistrer'), [
            'entreprise' => 'IVOIRE NEGOCE SARL', 'prenom' => 'Awa', 'nom' => 'Koné', 'juridique_form' => 'SARL',
        ]);

        $this->post(route('inscription.google.pack.choisir'), ['pack' => 'entreprise'])
            ->assertRedirect(route('app.dashboard'));

        $user = User::where('email_adresse', 'awa@exemple.ci')->firstOrFail();
        $this->assertTrue((bool) $user->is_active);
        $this->assertSame('admin', $user->role);
        $this->assertAuthenticatedAs($user);
        $company = Company::findOrFail($user->company_id);
        $this->assertSame('IVOIRE NEGOCE SARL', $company->company_name);
        $this->assertSame($company->id, session('current_company_id'));
        if (\App\Services\Abonnements\GestionAbonnements::essaiEnPlace()) {
            $this->assertTrue(Abonnement::where('company_id', $company->id)->exists());
        }

        Mail::assertSent(InscriptionConfirmeeMail::class, fn ($m) => $m->hasTo('awa@exemple.ci') && $m->structure === 'IVOIRE NEGOCE SARL');
        Mail::assertSentCount(1);
        Mail::assertNotSent(InscriptionConfirmeeMail::class, fn ($m) => $m->hasTo('superadmin@dck.ci'));
    }

    public function test_pack_cabinet_ouvre_un_cabinet_a_son_nom(): void
    {
        $this->retourGoogle('cab@exemple.ci');
        $this->post(route('inscription.google.entreprise.enregistrer'), ['entreprise' => 'CABINET KONE & ASSOCIES', 'prenom' => 'Awa']);
        $this->post(route('inscription.google.pack.choisir'), ['pack' => 'cabinet'])->assertRedirect(route('app.dashboard'));

        $user = User::where('email_adresse', 'cab@exemple.ci')->firstOrFail();
        $this->assertNull($user->company_id);
        $this->assertTrue((bool) $user->is_active);
        $this->assertSame('CABINET KONE & ASSOCIES', Cabinet::where('user_id', $user->id)->value('nom'));
    }

    public function test_un_inscrit_qui_revient_par_google_est_connecte(): void
    {
        $this->retourGoogle();
        $this->post(route('inscription.google.entreprise.enregistrer'), ['entreprise' => 'IVOIRE NEGOCE SARL', 'prenom' => 'Awa']);
        $this->post(route('inscription.google.pack.choisir'), ['pack' => 'entreprise']);
        auth()->logout();

        $this->retourGoogle()->assertRedirect(route('accountant.space'));
        $this->assertAuthenticated();
        $this->assertSame(1, User::where('email_adresse', 'awa@exemple.ci')->count());
    }
}
