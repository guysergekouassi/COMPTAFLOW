<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * L'API lue par le FlowHub (/api/companies, /api/dashboard/*) n'ouvre qu'au
 * jeton du .env, jamais à une valeur écrite dans le code.
 *
 * Elle s'ouvrait à « super_secret_123 » dès que HUB_SHARED_TOKEN manquait ou
 * que la configuration était en cache : la liste de toutes les entreprises et
 * leurs chiffres étaient lisibles avec une clé publiée dans le dépôt.
 */
class JetonHubTest extends TestCase
{
    private const JETON = 'jeton-hub-de-test-0123456789abcdef-0123';

    protected function setUp(): void
    {
        parent::setUp();

        // Une route neutre derrière le filtre : on éprouve le filtre seul, sans base.
        Route::middleware('verify.hub.token')->get('/_epreuve/jeton-hub', fn () => response()->json(['ok' => true]));
    }

    public function test_sans_jeton_configure_l_api_hub_refuse_tout_meme_l_ancienne_valeur_par_defaut(): void
    {
        config(['flowhub.shared_token' => null]);

        foreach (['/api/companies', '/api/dashboard/kpis?company_id=1', '/api/dashboard/exercices?company_id=1'] as $url) {
            $this->withHeaders(['X-Hub-Token' => 'super_secret_123', 'Accept' => 'application/json'])
                ->get($url)
                ->assertStatus(503)
                ->assertJson(['status' => 'error']);
        }
    }

    public function test_un_jeton_de_moins_de_32_caracteres_ne_suffit_pas(): void
    {
        config(['flowhub.shared_token' => 'super_secret_123']);

        $this->withHeaders(['X-Hub-Token' => 'super_secret_123'])
            ->getJson('/_epreuve/jeton-hub')
            ->assertStatus(503);
    }

    public function test_seul_le_jeton_configure_ouvre_l_api(): void
    {
        config(['flowhub.shared_token' => self::JETON]);

        $this->getJson('/_epreuve/jeton-hub')->assertUnauthorized();

        foreach (['', 'super_secret_123', self::JETON . 'x', substr(self::JETON, 0, -1)] as $mauvais) {
            $this->withHeaders(['X-Hub-Token' => $mauvais])
                ->getJson('/_epreuve/jeton-hub')
                ->assertUnauthorized();
        }

        $this->withHeaders(['X-Hub-Token' => self::JETON])
            ->getJson('/_epreuve/jeton-hub')
            ->assertOk()
            ->assertJson(['ok' => true]);
    }

    public function test_les_routes_du_hub_passent_par_le_filtre(): void
    {
        config(['flowhub.shared_token' => self::JETON]);

        foreach (['/api/companies', '/api/dashboard/kpis?company_id=1', '/api/dashboard/exercices?company_id=1'] as $url) {
            $this->withHeaders(['X-Hub-Token' => 'super_secret_123'])->getJson($url)->assertUnauthorized();
        }
    }

    public function test_aucun_jeton_hub_n_est_ecrit_dans_le_code(): void
    {
        $fautifs = [];

        foreach (['app', 'config', 'routes'] as $dossier) {
            $fichiers = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($dossier), \FilesystemIterator::SKIP_DOTS));

            foreach ($fichiers as $fichier) {
                // L'ancienne valeur comme chaîne PHP ; la citer dans un commentaire reste permis.
                if ($fichier->getExtension() === 'php' && preg_match('/[\'"]super_secret_123[\'"]/', file_get_contents($fichier->getPathname()))) {
                    $fautifs[] = substr($fichier->getPathname(), strlen(base_path()) + 1);
                }
            }
        }

        $this->assertSame([], $fautifs, 'Le jeton Hub ne doit venir que du .env (HUB_SHARED_TOKEN).');
    }
}
