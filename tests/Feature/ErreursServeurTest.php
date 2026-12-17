<?php

namespace Tests\Feature;

use App\Mail\AlerteErreurServeurMail;
use App\Models\Company;
use App\Models\ErreurConsignee;
use App\Models\User;
use App\Support\Erreurs\ErreurServeur;
use App\Support\SchemaDisponible;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Erreurs serveur : journal du Super Admin (empreinte, occurrences, statut),
 * alerte par courriel (anti-spam, contenu, jamais d'erreur à son tour), page
 * Super Admin › Erreurs & maintenance (liste, filtres, détail, résolution,
 * purge, compteur du menu, droits).
 */
class ErreursServeurTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private User $super;
    private Company $entreprise;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        SchemaDisponible::oublier();

        $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Koffi', 'last_name' => 'Yao']);
        $this->entreprise = Company::create([
            'company_name' => 'PANNE SARL', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'panne@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 6,
        ]);
        $this->admin->update(['company_id' => $this->entreprise->id]);
        $this->super = User::factory()->create(['role' => 'super_admin', 'super_admin_type' => 'primary']);

        Route::middleware('web')->group(function () {
            Route::get('/_essai/panne', fn () => throw new \RuntimeException('Boum : solde introuvable'));
            Route::get('/_essai/abort500', fn () => abort(500, 'Panne volontaire'));
            Route::get('/_essai/404', fn () => abort(404));
            Route::get('/_essai/403', fn () => abort(403));
            Route::get('/_essai/419', fn () => throw new TokenMismatchException());
            Route::get('/_essai/validation', fn () => throw ValidationException::withMessages(['x' => 'Champ requis']));
            Route::get('/_essai/auth', fn () => throw new AuthenticationException());
        });
        config([
            'mail.default' => 'smtp',
            'alertes.erreurs.destinataires' => ['meledjeagnimel17@gmail.com', 'it.dcknowing@gmail.com'],
            'alertes.erreurs.periode_minutes' => 10,
        ]);
    }

    public function test_configuration_par_defaut_des_destinataires(): void
    {
        $config = require base_path('config/alertes.php');
        $this->assertSame(['meledjeagnimel17@gmail.com', 'it.dcknowing@gmail.com'], $config['erreurs']['destinataires']);
        $this->assertSame(10, $config['erreurs']['periode_minutes']);
    }

    public function test_une_panne_est_consignee_puis_incrementee(): void
    {
        Mail::fake();
        config(['app.debug' => false]);

        $this->actingAs($this->admin)->withSession(['current_company_id' => $this->entreprise->id]);
        $this->get('/_essai/panne')->assertStatus(500)
            ->assertSee('Cette page est momentanément indisponible')
            ->assertSee('Référence : CF-', false);
        $this->get('/_essai/panne')->assertStatus(500);

        $this->assertSame(1, ErreurConsignee::count());
        $e = ErreurConsignee::first();
        $this->assertSame(2, $e->occurrences);
        $this->assertSame(ErreurConsignee::A_TRAITER, $e->statut);
        $this->assertSame(\RuntimeException::class, $e->classe);
        $this->assertStringContainsString('Boum', $e->message);
        $this->assertStringStartsWith('tests/Feature/ErreursServeurTest.php', $e->fichier);
        $this->assertStringContainsString('/_essai/panne', $e->url);
        $this->assertSame('GET', $e->methode);
        $this->assertSame($this->admin->id, $e->user_id);
        $this->assertSame($this->entreprise->id, $e->company_id);
        $this->assertStringContainsString('PANNE SARL', $e->contexte['entreprise']);
        $this->assertNotEmpty($e->trace);
        $this->assertNotNull($e->premiere_occurrence_le);

        // Résolue puis revenue : elle se rouvre.
        $e->update(['statut' => ErreurConsignee::RESOLUE, 'resolue_le' => now()]);
        $this->get('/_essai/panne');
        $this->assertSame(ErreurConsignee::A_TRAITER, $e->fresh()->statut);
        $this->assertSame(3, $e->fresh()->occurrences);
    }

    public function test_un_seul_courriel_par_periode_avec_compteur(): void
    {
        Mail::fake();
        $this->actingAs($this->admin)->withSession(['current_company_id' => $this->entreprise->id]);

        $this->get('/_essai/panne');
        $this->get('/_essai/panne');
        $this->get('/_essai/panne');

        Mail::assertSent(AlerteErreurServeurMail::class, 1);
        Mail::assertSent(AlerteErreurServeurMail::class, function (AlerteErreurServeurMail $mail) {
            $e = $mail->erreur;
            $html = $mail->render();

            return $mail->hasTo('meledjeagnimel17@gmail.com') && $mail->hasTo('it.dcknowing@gmail.com')
                && str_contains($e['message'], 'Boum')
                && $e['classe'] === \RuntimeException::class
                && str_starts_with($e['fichier'], 'tests/Feature/') && $e['ligne'] > 0
                && str_contains($e['url'], '/_essai/panne') && $e['methode'] === 'GET'
                && str_contains($e['utilisateur'], 'Koffi') && str_contains($e['entreprise'], 'PANNE SARL')
                && $e['date'] && $e['trace'] !== ''
                && str_contains($html, 'Boum') && str_contains($html, 'PANNE SARL') && str_contains($html, '/_essai/panne');
        });

        // Après la période : un nouveau courriel, qui annonce les occurrences intermédiaires.
        $this->travel(11)->minutes();
        $this->get('/_essai/panne');
        Mail::assertSent(AlerteErreurServeurMail::class, 2);
        $dernier = Mail::sent(AlerteErreurServeurMail::class)->last();
        $this->assertSame(3, $dernier->erreur['occurrences_periode']);
        $this->assertStringContainsString('(×3)', $dernier->envelope()->subject);
        $this->assertNotNull(ErreurConsignee::first()->derniere_alerte_le);
    }

    public function test_cache_indisponible_le_cache_fichier_prend_le_relais(): void
    {
        Mail::fake();
        $fichier = \Illuminate\Support\Facades\Cache::store('file');
        $fichier->flush();
        // Cache en base dont la table manque (la base en panne, par exemple).
        config(['cache.default' => 'database', 'cache.stores.database.table' => 'table_de_cache_absente']);

        $this->get('/_essai/panne');
        $this->get('/_essai/panne');
        $this->get('/_essai/panne');

        Mail::assertSent(AlerteErreurServeurMail::class, 1);
        $fichier->flush();
    }

    public function test_pas_de_courriel_sans_service_d_envoi_reel(): void
    {
        Mail::fake();
        config(['mail.default' => 'log']);
        $this->get('/_essai/panne');

        Mail::assertNothingSent();
        $this->assertSame(1, ErreurConsignee::count()); // le journal, lui, est tenu
    }

    public function test_ni_journal_ni_courriel_pour_404_403_419_validation_authentification(): void
    {
        Mail::fake();
        $this->get('/_essai/404')->assertNotFound();
        $this->get('/_essai/403')->assertForbidden();
        $this->get('/_essai/419')->assertStatus(419);
        $this->get('/_essai/validation')->assertRedirect();
        $this->get('/_essai/auth')->assertRedirect();
        $this->get('/page-qui-n-existe-pas')->assertNotFound();

        Mail::assertNothingSent();
        $this->assertSame(0, ErreurConsignee::count());

        $this->assertFalse(ErreurServeur::estUne(new \Symfony\Component\HttpKernel\Exception\HttpException(503)));
        $this->assertTrue(ErreurServeur::estUne(new \Symfony\Component\HttpKernel\Exception\HttpException(502)));
        $this->assertTrue(ErreurServeur::estUne(new \TypeError('x')));
    }

    public function test_abort_500_est_aussi_signale(): void
    {
        Mail::fake();
        config(['app.debug' => false]);
        $this->get('/_essai/abort500')->assertStatus(500)->assertSee('momentanément indisponible');

        $this->assertSame(1, ErreurConsignee::count());
        Mail::assertSent(AlerteErreurServeurMail::class, 1);
    }

    public function test_l_envoi_qui_echoue_ne_provoque_pas_d_erreur(): void
    {
        config(['app.debug' => false]);
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('Serveur SMTP injoignable'));

        $this->get('/_essai/panne')->assertStatus(500)->assertSee('momentanément indisponible');
        $this->assertSame(1, ErreurConsignee::count());
    }

    public function test_sans_la_table_du_journal_le_courriel_part_quand_meme(): void
    {
        Mail::fake();
        \Illuminate\Support\Facades\Schema::drop('erreurs_serveur');
        SchemaDisponible::oublier();

        $this->get('/_essai/panne')->assertStatus(500);
        Mail::assertSent(AlerteErreurServeurMail::class, 1);

        $this->actingAs($this->super);
        $this->get(route('superadmin.erreurs.index'))->assertOk()->assertSee('Journal des erreurs pas encore installé');
        SchemaDisponible::oublier();
    }

    public function test_page_super_admin_liste_filtres_detail_resolution_et_purge(): void
    {
        Mail::fake();
        config(['app.debug' => false]);
        $this->actingAs($this->admin);
        $this->get('/_essai/panne');
        $this->get('/_essai/abort500');
        $panne = ErreurConsignee::where('classe', \RuntimeException::class)->first();
        $autre = ErreurConsignee::where('id', '!=', $panne->id)->first();

        $this->actingAs($this->super);
        $this->get(route('superadmin.erreurs.index'))->assertOk()
            ->assertSee('Journal des erreurs serveur')->assertSee($panne->reference)->assertSee('Boum')
            ->assertSee('Message affiché aux utilisateurs');
        // Compteur du menu : deux erreurs à traiter.
        $this->get(route('superadmin.erreurs.index'))->assertSee('title="Erreurs à traiter">2</span>', false);

        // Filtre texte.
        $this->get(route('superadmin.erreurs.index', ['q' => 'solde introuvable']))->assertSee($panne->reference)->assertDontSee('>' . $autre->reference . '</span></b>', false);

        // Détail avec la trace.
        $this->get(route('superadmin.erreurs.show', $panne->id))->assertOk()->assertSee('Trace')->assertSee('#0', false)->assertSee('/_essai/panne');

        // Marquer résolue, puis rouvrir.
        $this->post(route('superadmin.erreurs.resoudre', $panne->id))->assertRedirect();
        $this->assertSame(ErreurConsignee::RESOLUE, $panne->fresh()->statut);
        $this->assertNotNull($panne->fresh()->resolue_par);
        $ligne = '>' . $panne->reference . '</span></b>'; // la ligne du tableau (le message flash cite aussi la référence)
        $this->get(route('superadmin.erreurs.index'))->assertDontSee($ligne, false);
        $this->get(route('superadmin.erreurs.index', ['statut' => 'resolue']))->assertSee($panne->reference);
        $this->post(route('superadmin.erreurs.rouvrir', $panne->id));
        $this->assertSame(ErreurConsignee::A_TRAITER, $panne->fresh()->statut);

        // Purge des résolues : seules celles-ci partent.
        $this->post(route('superadmin.erreurs.resoudre', $panne->id));
        $this->post(route('superadmin.erreurs.purger'), ['quoi' => 'resolues'])->assertRedirect();
        $this->assertNull($panne->fresh());
        $this->assertNotNull($autre->fresh());
        $this->post(route('superadmin.erreurs.purger'), ['quoi' => 'tout']);
        $this->assertSame(0, ErreurConsignee::count());
    }

    public function test_correctif_deploye_resout_l_erreur(): void
    {
        $e = ErreurConsignee::create([
            'empreinte' => str_repeat('a', 64), 'reference' => 'CF-X', 'classe' => 'Exception', 'message' => 'x',
            'fichier' => 'app/Models/User.php', 'ligne' => 1, 'empreinte_fichier' => sha1('ancienne version'),
            'occurrences' => 1, 'statut' => ErreurConsignee::A_TRAITER, 'derniere_occurrence_le' => now(),
        ]);
        $this->actingAs($this->super)->get(route('superadmin.erreurs.index'))->assertOk();
        $this->assertSame(ErreurConsignee::RESOLUE, $e->fresh()->statut);
        $this->assertStringContainsString('Correctif', $e->fresh()->resolue_par);
    }

    public function test_droits_et_menu(): void
    {
        // Un administrateur d'entreprise n'y a pas accès.
        $this->actingAs($this->admin)->get(route('superadmin.erreurs.index'))->assertStatus(403);

        // Super admin secondaire : seulement si l'espace lui est confié.
        $sans = User::factory()->create(['role' => 'super_admin', 'super_admin_type' => 'secondary', 'is_active' => true,
            'habilitations' => ['pilotage.activite' => '1']]);
        $avec = User::factory()->create(['role' => 'super_admin', 'super_admin_type' => 'secondary', 'is_active' => true,
            'habilitations' => ['pilotage.erreurs' => '1']]);
        $this->assertNotSame(200, $this->actingAs($sans)->get(route('superadmin.erreurs.index'))->status());
        $this->actingAs($avec)->get(route('superadmin.erreurs.index'))->assertOk();
        $this->assertSame('pilotage.erreurs', \App\Support\DroitsSuperAdmin::espaceDe('superadmin.maintenance.activer'));

        // Entrée de menu dans Pilotage.
        $this->actingAs($this->super)->get(route('superadmin.dashboard'))->assertOk()->assertSee('Erreurs &amp; maintenance', false);
    }
}
