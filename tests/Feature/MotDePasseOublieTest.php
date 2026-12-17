<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\MotDePasseOublieController;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\User;
use App\Notifications\ReinitialisationImpossible;
use App\Notifications\ReinitialisationMotDePasse;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * « Mot de passe oublié » : lien par email (broker Laravel adapté à
 * email_adresse), réponse neutre, jeton à usage unique de 60 minutes, règle de
 * complexité, comptes bloqués, limitation de débit.
 */
class MotDePasseOublieTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        RateLimiter::clear('mdp-oublie-ip|127.0.0.1');
        RateLimiter::clear('mdp-reinit-ip|127.0.0.1');
        $this->user = User::factory()->create([
            'email_adresse' => 'oubli@test.ci',
            'password' => Hash::make('ancien123'),
            'role' => null,
        ]);
    }

    /** Demande un lien et renvoie le jeton en clair capté par la notification. */
    private function jeton(): string
    {
        Notification::fake();
        $this->post(route('password.email'), ['email_adresse' => 'oubli@test.ci']);
        $jeton = null;
        Notification::assertSentTo($this->user, ReinitialisationMotDePasse::class, function ($n) use (&$jeton) {
            $jeton = $n->token;
            return true;
        });

        return $jeton;
    }

    public function test_la_page_de_connexion_mene_au_mot_de_passe_oublie(): void
    {
        $this->get('/login')->assertOk()->assertSee(route('password.request'), false)->assertSee('Mot de passe oublié ?');
        $this->get(route('password.request'))->assertOk()->assertSee('Mot de passe oublié ?')->assertSee('Envoyer le lien');
    }

    public function test_l_email_est_envoye_avec_un_lien_signe(): void
    {
        Notification::fake();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email_adresse' => '  Oubli@Test.ci '])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', MotDePasseOublieController::MESSAGE_NEUTRE);

        Notification::assertSentTo($this->user, ReinitialisationMotDePasse::class, function ($n, $canaux) {
            $mail = $n->toMail($this->user);
            $lien = $mail->viewData['lien'];
            $this->assertSame(['mail'], $canaux);
            $this->assertStringContainsString('/mot-de-passe/reinitialiser/' . $n->token, $lien);
            $this->assertStringContainsString('signature=', $lien);
            $this->assertStringContainsString('expires=', $lien);
            $this->assertSame('Réinitialisation de votre mot de passe ComptaFlow', $mail->subject);
            return true;
        });
        $this->assertSame('oubli@test.ci', $this->user->routeNotificationForMail());

        // Le jeton est stocké haché, jamais en clair.
        $ligne = DB::table('password_reset_tokens')->where('email', 'oubli@test.ci')->first();
        $this->assertNotNull($ligne);
        $this->assertTrue(str_starts_with($ligne->token, '$2y$'));

        $this->assertTrue(AuditLog::where('user_id', $this->user->id)->where('action', 'PASSWORD_RESET_REQUEST')->exists());
    }

    public function test_l_email_est_rendu_par_le_mailer_configure_sans_erreur(): void
    {
        config(['mail.default' => 'array']);
        $this->post(route('password.email'), ['email_adresse' => 'oubli@test.ci'])->assertSessionHasNoErrors();

        $messages = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $html = $messages[0]->getOriginalMessage()->getHtmlBody();
        $this->assertStringContainsString('Choisir un nouveau mot de passe', $html);
        $this->assertStringContainsString('60 minutes', $html);
        $this->assertStringContainsString('cid:', $html); // logo joint
    }

    public function test_reponse_neutre_pour_un_email_inconnu(): void
    {
        Notification::fake();

        $connu = $this->from(route('password.request'))->post(route('password.email'), ['email_adresse' => 'oubli@test.ci']);
        $inconnu = $this->from(route('password.request'))->post(route('password.email'), ['email_adresse' => 'personne@test.ci']);

        $inconnu->assertRedirect(route('password.request'))->assertSessionHas('status', MotDePasseOublieController::MESSAGE_NEUTRE);
        $this->assertSame($connu->getStatusCode(), $inconnu->getStatusCode());
        Notification::assertSentTimes(ReinitialisationMotDePasse::class, 1);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'personne@test.ci']);
    }

    public function test_jeton_invalide_refuse(): void
    {
        $this->jeton();

        $url = \URL::temporarySignedRoute('password.reset', now()->addHour(), ['token' => 'faux-jeton', 'email' => 'oubli@test.ci']);
        $this->get($url)->assertOk()->assertSee('Lien invalide ou expiré');

        $this->post(route('password.update'), [
            'token' => 'faux-jeton', 'email_adresse' => 'oubli@test.ci',
            'password' => 'nouveau123', 'password_confirmation' => 'nouveau123',
        ])->assertSessionHasErrors(['token' => MotDePasseOublieController::MESSAGE_LIEN_INVALIDE]);

        $this->assertTrue(Hash::check('ancien123', $this->user->fresh()->password));
    }

    public function test_lien_non_signe_refuse(): void
    {
        $jeton = $this->jeton();
        $this->get('/mot-de-passe/reinitialiser/' . $jeton . '?email=oubli@test.ci')->assertOk()->assertSee('Lien invalide ou expiré');
    }

    public function test_jeton_expire_refuse(): void
    {
        $jeton = $this->jeton();
        $url = (new ReinitialisationMotDePasse($jeton))->lien($this->user);

        $this->get($url)->assertOk()->assertSee('Nouveau mot de passe');

        $this->travel(61)->minutes();

        $this->get($url)->assertOk()->assertSee('Lien invalide ou expiré');
        $this->post(route('password.update'), [
            'token' => $jeton, 'email_adresse' => 'oubli@test.ci',
            'password' => 'nouveau123', 'password_confirmation' => 'nouveau123',
        ])->assertSessionHasErrors('token');
        $this->assertTrue(Hash::check('ancien123', $this->user->fresh()->password));
    }

    public function test_regle_de_mot_de_passe_appliquee(): void
    {
        $jeton = $this->jeton();
        $base = ['token' => $jeton, 'email_adresse' => 'oubli@test.ci'];

        $this->post(route('password.update'), $base + ['password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh'])
            ->assertSessionHasErrors(['password' => 'Le mot de passe doit contenir des lettres et des chiffres.']);
        $this->post(route('password.update'), $base + ['password' => '12345678', 'password_confirmation' => '12345678'])
            ->assertSessionHasErrors('password');
        $this->post(route('password.update'), $base + ['password' => 'abc123', 'password_confirmation' => 'abc123'])
            ->assertSessionHasErrors(['password' => 'Le mot de passe doit contenir au moins 8 caractères.']);
        $this->post(route('password.update'), $base + ['password' => 'abcd1234', 'password_confirmation' => 'abcd9999'])
            ->assertSessionHasErrors(['password' => 'Les deux mots de passe ne correspondent pas.']);

        $this->assertTrue(Hash::check('ancien123', $this->user->fresh()->password));
    }

    public function test_reinitialisation_reussie_puis_connexion_avec_le_nouveau_mot_de_passe(): void
    {
        $jeton = $this->jeton();
        DB::table('sessions')->insert([
            'id' => 'session-ouverte-ailleurs', 'user_id' => $this->user->id, 'ip_address' => '10.0.0.1',
            'user_agent' => 'test', 'payload' => '', 'last_activity' => time(),
        ]);
        config(['session.driver' => 'database']);

        $this->post(route('password.update'), [
            'token' => $jeton, 'email_adresse' => 'oubli@test.ci',
            'password' => 'nouveau123', 'password_confirmation' => 'nouveau123',
        ])->assertRedirect(route('login'))->assertSessionHas('status');

        config(['session.driver' => 'array']);
        $this->assertTrue(Hash::check('nouveau123', $this->user->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'session-ouverte-ailleurs']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'oubli@test.ci']);
        $this->assertTrue(AuditLog::where('user_id', $this->user->id)->where('action', 'PASSWORD_RESET')->exists());

        // Le lien ne sert qu'une fois.
        $this->post(route('password.update'), [
            'token' => $jeton, 'email_adresse' => 'oubli@test.ci',
            'password' => 'autre1234', 'password_confirmation' => 'autre1234',
        ])->assertSessionHasErrors('token');

        $this->post('/login', ['email_adresse' => 'oubli@test.ci', 'password' => 'ancien123'])->assertSessionHasErrors('email_adresse');
        $this->assertGuest();
        $this->post('/login', ['email_adresse' => 'oubli@test.ci', 'password' => 'nouveau123'])->assertRedirect(route('accountant.space'));
        $this->assertAuthenticatedAs($this->user->fresh());
    }

    public function test_compte_bloque_refuse(): void
    {
        $jeton = $this->jeton();
        $this->user->update(['is_blocked' => true, 'block_reason' => 'Impayé']);

        // La demande reste neutre à l'écran ; le titulaire reçoit l'explication.
        Notification::fake();
        $this->from(route('password.request'))->post(route('password.email'), ['email_adresse' => 'oubli@test.ci'])
            ->assertSessionHas('status', MotDePasseOublieController::MESSAGE_NEUTRE);
        Notification::assertNotSentTo($this->user, ReinitialisationMotDePasse::class);
        Notification::assertSentTo($this->user, ReinitialisationImpossible::class);

        // Un lien obtenu avant le blocage ne sert plus, avec un message clair.
        $this->post(route('password.update'), [
            'token' => $jeton, 'email_adresse' => 'oubli@test.ci',
            'password' => 'nouveau123', 'password_confirmation' => 'nouveau123',
        ])->assertSessionHasErrors(['token' => $this->user->fresh()->motifBlocageConnexion()]);
        $this->assertStringContainsString('Ce compte est bloqué', $this->user->fresh()->motifBlocageConnexion());
        $this->assertTrue(Hash::check('ancien123', $this->user->fresh()->password));
    }

    public function test_entreprise_bloquee_et_compte_desactive_refuses(): void
    {
        $entreprise = Company::create([
            'company_name' => 'MDP BLOQUEE', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'mdp-bloquee@test.ci', 'user_id' => $this->user->id, 'account_digits' => 6,
        ]);
        $entreprise->forceFill(['is_blocked' => true])->save();
        $this->user->update(['company_id' => $entreprise->id]);
        $this->assertStringContainsString('entreprise est bloqué', $this->user->fresh()->motifBlocageConnexion());

        $this->user->update(['company_id' => null, 'is_active' => false]);
        Notification::fake();
        $this->post(route('password.email'), ['email_adresse' => 'oubli@test.ci']);
        Notification::assertNotSentTo($this->user, ReinitialisationMotDePasse::class);
        Notification::assertSentTo($this->user, ReinitialisationImpossible::class);
    }

    public function test_limitation_de_debit(): void
    {
        Notification::fake();
        for ($i = 0; $i < 3; $i++) {
            $this->from(route('password.request'))->post(route('password.email'), ['email_adresse' => 'oubli@test.ci'])
                ->assertSessionHasNoErrors();
        }
        // 4e demande pour la même adresse : refusée.
        $this->from(route('password.request'))->post(route('password.email'), ['email_adresse' => 'oubli@test.ci'])
            ->assertSessionHasErrors('email_adresse');
        // Le broker n'envoie qu'un lien par minute pour un même compte.
        Notification::assertSentTimes(ReinitialisationMotDePasse::class, 1);

        // Par adresse IP : 5 demandes, quelles que soient les adresses.
        $this->post(route('password.email'), ['email_adresse' => 'a@test.ci'])->assertSessionHasNoErrors();
        $this->post(route('password.email'), ['email_adresse' => 'b@test.ci'])->assertSessionHasNoErrors();
        $this->post(route('password.email'), ['email_adresse' => 'c@test.ci'])
            ->assertSessionHasErrors(['email_adresse']);
        $this->assertStringContainsString('Trop de tentatives', session('errors')->first('email_adresse'));
    }

    public function test_super_admin_peut_reinitialiser(): void
    {
        $sa = User::factory()->create(['email_adresse' => 'sa-mdp@test.ci', 'role' => 'super_admin']);
        Notification::fake();
        $this->post(route('password.email'), ['email_adresse' => 'sa-mdp@test.ci']);
        Notification::assertSentTo($sa, ReinitialisationMotDePasse::class);
    }
}
