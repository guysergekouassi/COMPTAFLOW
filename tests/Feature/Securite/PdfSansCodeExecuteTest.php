<?php

namespace Tests\Feature\Securite;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Exécution de code sur le serveur par un PDF (faille critique).
 *
 * DOMPDF tourne avec isPhpEnabled (numéros de page) : tout <script
 * type="text/php"> du document est exécuté par le serveur. Deux portes :
 * - le nom de l'utilisateur était recopié dans une chaîne PHP entre
 *   guillemets : un nom « {${…}} » exécutait du code à chaque balance ou
 *   grand livre imprimé par lui ;
 * - le grand livre de l'assistant (API) affichait brut le n° de saisie, le
 *   journal, le compte et le tiers : un n° de saisie contenant un script PHP
 *   s'exécutait.
 * Les deux sont neutralisés ; les documents se génèrent toujours.
 */
class PdfSansCodeExecuteTest extends TestCase
{
    use DatabaseTransactions;
    use DeuxSocietes;

    private string $temoin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDeuxSocietes();
        $this->temoin = sys_get_temp_dir() . '/cf_pdf_rce_temoin';
        @unlink($this->temoin);
    }

    protected function tearDown(): void
    {
        @unlink($this->temoin);
        parent::tearDown();
    }

    /** Code PHP sans guillemets : crée le fichier témoin dans le dossier temporaire. */
    private function codeSansGuillemets(): string
    {
        $chr = implode('.', array_map(fn ($c) => 'chr(' . ord($c) . ')', str_split('/cf_pdf_rce_temoin')));

        return 'touch(sys_get_temp_dir().' . $chr . ')';
    }

    public function test_un_nom_d_utilisateur_piege_n_execute_rien_dans_la_balance_ni_le_grand_livre(): void
    {
        $nom = '{${' . $this->codeSansGuillemets() . '}}';
        $this->adminA->forceFill(['name' => $nom])->save();

        Sanctum::actingAs($this->adminA);
        foreach (['generate_balance', 'generate_grand_livre'] as $action) {
            $this->postJson('/api/v1/agent/execute', ['action' => $action, 'payload' => ['date_debut' => '2026-01-01', 'date_fin' => '2026-12-31']])
                ->assertOk()->assertJson(['success' => true]);
            $this->assertFileDoesNotExist($this->temoin, "Le nom de l'utilisateur a été exécuté ($action).");
        }

        // Balance de l'écran (BalanceController), mêmes vues.
        $this->app['auth']->forgetGuards();
        $this->enSociete($this->adminA->fresh(), self::A)->postJson('/accounting_balance/previsualisation', [
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'plan_comptable_id_1' => self::A,
            'plan_comptable_id_2' => self::A + 1, 'type' => '4',
        ])->assertOk();
        $this->assertFileDoesNotExist($this->temoin);
    }

    public function test_un_numero_de_saisie_ou_un_journal_piege_n_execute_rien_dans_le_grand_livre(): void
    {
        $script = '<script type="text/php">' . $this->codeSansGuillemets() . ';</script>';
        DB::table('ecriture_comptables')->whereIn('id', [self::A, self::A + 1])->update(['n_saisie' => $script]);
        DB::table('code_journals')->where('id', self::A)->update(['code_journal' => $script]);
        DB::table('plan_comptables')->where('id', self::A)->update(['numero_original' => $script]);

        Sanctum::actingAs($this->adminA);
        $this->postJson('/api/v1/agent/execute', ['action' => 'generate_grand_livre', 'payload' => ['date_debut' => '2026-01-01', 'date_fin' => '2026-12-31']])
            ->assertOk()->assertJson(['success' => true]);

        $this->assertFileDoesNotExist($this->temoin, 'Un n° de saisie a été exécuté comme du PHP.');
    }

    public function test_le_grand_livre_affiche_toujours_les_numeros_et_l_origine(): void
    {
        $service = new \App\Services\GrandLivrePaginationService();
        $resoudre = (new \ReflectionClass($service))->getMethod('resolveDisplay');

        $this->assertSame('601100', $resoudre->invoke($service, '601100', '', 'comptaflow'));
        $this->assertSame('601100<br><span style="color:#555;font-size:8px">(6011)</span>', $resoudre->invoke($service, '601100', '6011', 'both'));
        $this->assertSame('&lt;b&gt;', $resoudre->invoke($service, '601100', '<b>', 'origine'));
    }
}
