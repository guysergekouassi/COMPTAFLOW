<?php

namespace Tests\Feature\Securite;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Routes à secret partagé freinées, appel sortant réservé au super admin,
 * et protection CSRF réellement active sur les formulaires web.
 *
 * Les intégrations à clé (clé d'un autre dossier, clé révoquée ou inconnue,
 * rejeu de nonce, en-têtes anti-rejeu absents, dossier non lié) sont
 * couvertes par LiaisonCleParEntrepriseTest et IntegrationBearerSecurityTest.
 */
class IntegrationsEtJetonsTest extends TestCase
{
    use DatabaseTransactions;
    use DeuxSocietes;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDeuxSocietes();
        config(['external_sync.external_sync_secret' => 'le-vrai-secret-partage-0123456789']);
    }

    public function test_deviner_le_secret_partage_est_freine(): void
    {
        foreach (['/api/external/list-companies', '/api/external/company-info'] as $route) {
            cache()->flush();
            $statuts = [];
            for ($i = 0; $i < 35; $i++) {
                $statuts[] = $this->postJson($route, ['secret' => 'essai-' . $i, 'company_id' => self::B])->status();
            }
            $this->assertContains(429, $statuts, $route);
            $this->assertNotContains(200, $statuts, $route);
        }

        cache()->flush();
        $statuts = [];
        for ($i = 0; $i < 65; $i++) {
            $statuts[] = $this->getJson('/api/external/status?secret=essai-' . $i)->status();
        }
        $this->assertContains(429, $statuts);
    }

    public function test_la_liste_des_modeles_gemini_reste_au_super_admin(): void
    {
        $this->enSociete($this->adminA, self::A)->get('/gemini/list-models')->assertForbidden();
        $this->enSociete($this->comptableA, self::A)->get('/gemini/list-models')->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_un_formulaire_web_sans_jeton_csrf_est_refuse(): void
    {
        // Le groupe web contient bien le contrôle, sans aucune adresse exemptée.
        $groupe = $this->app['router']->getMiddlewareGroups()['web'];
        $this->assertContains(ValidateCsrfToken::class, $groupe);
        $controle = $this->app->make(ValidateCsrfToken::class);
        $this->assertSame([], (fn () => $this->except)->call($controle));

        // Hors tests (où Laravel le saute), une écriture sans jeton est refusée.
        $reel = new class($this->app, $this->app['encrypter']) extends ValidateCsrfToken {
            protected function runningUnitTests()
            {
                return false;
            }
        };
        $requete = Request::create('/accounting_entry_real_goupes/supprimer/P' . self::A, 'DELETE');
        $requete->setLaravelSession($this->app['session']->driver());
        $this->expectException(TokenMismatchException::class);
        $reel->handle($requete, fn () => response('passé'));
    }
}
