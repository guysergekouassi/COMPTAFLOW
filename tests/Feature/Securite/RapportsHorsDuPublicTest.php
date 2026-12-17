<?php

namespace Tests\Feature\Securite;

use App\Models\GrandLivre;
use App\Support\RapportsEnregistres;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Grands livres, balances (générales et tiers), rapports analytiques et
 * aperçus de trésorerie étaient écrits dans public/ sous un nom devinable
 * (l'heure, les numéros de compte) : n'importe qui sur Internet pouvait les
 * télécharger sans compte. Les aperçus passent par les rapports privés ; les
 * documents enregistrés restent à la même adresse, servie par une route qui
 * exige la connexion et la société propriétaire.
 */
class RapportsHorsDuPublicTest extends TestCase
{
    use DatabaseTransactions;
    use DeuxSocietes;

    private array $avant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDeuxSocietes();
        $this->avant = $this->fichiersPublics();
    }

    private function fichiersPublics(): array
    {
        $tout = [];
        foreach (['previews', 'grand_livres', 'grand_livres_tiers', 'balances', 'balances_tiers', 'rapports_analytiques'] as $d) {
            foreach (glob(public_path($d) . '/*') ?: [] as $f) {
                $tout[] = $f;
            }
        }

        return $tout;
    }

    private function aucunNouveauFichierPublic(): void
    {
        $nouveaux = array_diff($this->fichiersPublics(), $this->avant);
        array_map('unlink', $nouveaux);
        $this->assertSame([], array_values($nouveaux), 'Rapport écrit dans public/ (servi sans connexion).');
    }

    public function test_les_apercus_ne_vont_plus_dans_public(): void
    {
        $periode = ['date_debut' => '2026-01-01', 'date_fin' => '2026-12-31'];
        $appels = [
            ['/accounting_ledger_tiers/previsualisation', $periode + ['plan_tiers_id_1' => self::A, 'plan_tiers_id_2' => self::A]],
            ['/accounting_balance_tiers/previsualisation', $periode + ['plan_tiers_id_1' => self::A, 'plan_tiers_id_2' => self::A]],
            ['/analytique/balance/preview', $periode],
            ['/analytique/grand-livre/preview', $periode],
        ];

        foreach ($appels as [$adresse, $donnees]) {
            $r = $this->enSociete($this->adminA, self::A)->postJson($adresse, $donnees);
            $url = (string) $r->json('url');
            $this->assertStringContainsString('/rapports/', $url, "$adresse : " . $r->getContent());
            $this->assertStringNotContainsString('/previews/', $url);

            // Lisible par A, pas par B.
            $chemin = parse_url($url, PHP_URL_PATH);
            $this->enSociete($this->adminA, self::A)->get($chemin)->assertOk();
            $this->app['auth']->forgetGuards();
            $this->enSociete($this->adminB, self::B)->get($chemin)->assertNotFound();
            $this->app['auth']->forgetGuards();
        }

        $r = $this->enSociete($this->adminA, self::A)->getJson('/previsualisation/poste?' . http_build_query(['start_date' => '2026-01-01', 'end_date' => '2026-12-31']));
        $this->assertStringContainsString('/rapports/', (string) $r->json('url'), $r->getContent());

        $this->aucunNouveauFichierPublic();
    }

    public function test_un_grand_livre_enregistre_n_est_servi_qu_a_sa_societe(): void
    {
        $this->enSociete($this->adminA, self::A)->post('/accounting_ledger', [
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'plan_comptable_id_1' => self::A,
            'plan_comptable_id_2' => self::A + 1, 'format_fichier' => 'pdf',
        ])->assertRedirect();

        $doc = GrandLivre::withoutGlobalScopes()->where('company_id', self::A)->latest('id')->firstOrFail();
        $prive = RapportsEnregistres::dossier('grand_livres') . '/' . $doc->grand_livre;
        $this->assertFileExists($prive);
        $this->aucunNouveauFichierPublic();

        $adresse = '/grand_livres/' . rawurlencode($doc->grand_livre);
        $this->enSociete($this->adminA, self::A)->get($adresse)->assertOk();

        $this->app['auth']->forgetGuards();
        $this->enSociete($this->adminB, self::B)->get($adresse)->assertNotFound();
        // B qui force la société A dans sa session : pas son dossier.
        $this->app['auth']->forgetGuards();
        $this->assertContains($this->enSociete($this->adminB, self::A)->get($adresse)->status(), [403, 404]);

        $this->app['auth']->forgetGuards();
        $this->get($adresse)->assertRedirect('/login');

        // Traversée de dossier : refusée.
        $this->app['auth']->forgetGuards();
        $this->enSociete($this->adminA, self::A)->get('/grand_livres/..%2F..%2F.env')->assertNotFound();

        @unlink($prive);
    }

    public function test_la_commande_range_les_anciens_rapports_publics(): void
    {
        @mkdir(public_path('balances'), 0755, true);
        $ancien = public_path('balances/balance_test_securite_ancien.pdf');
        file_put_contents($ancien, '%PDF-1.4 test');

        $this->artisan('rapports:proteger')->assertSuccessful();

        $this->assertFileDoesNotExist($ancien);
        $range = RapportsEnregistres::dossier('balances') . '/balance_test_securite_ancien.pdf';
        $this->assertFileExists($range);
        @unlink($range);
        $this->assertFileExists(public_path('balances/.gitkeep'));
    }
}
