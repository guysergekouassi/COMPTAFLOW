<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Aperçus du grand livre et de la balance.
 *
 * Avant : écrits dans public/previews sous un nom devinable
 * (preview_balance_4_<heure>.pdf, preview_grand_livre_<heure>.pdf), donc
 * téléchargeables par n'importe qui sur Internet.
 *
 * Maintenant : rangés hors du dossier public, par société, sous un nom
 * aléatoire, et servis par /rapports/{fichier} qui exige la connexion et
 * l'accès à la société ouverte.
 */
class ApercusEtatsProtegesTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $societe;
    private ExerciceComptable $exercice;
    private PlanComptable $c401;
    private PlanComptable $c601;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->societe = Company::create(['company_name' => 'SOC A', 'activity' => 'Test', 'juridique_form' => 'SA', 'email_adresse' => 'a@test.ci', 'user_id' => $this->admin->id]);
        $this->admin->update(['company_id' => $this->societe->id]);

        $this->exercice = ExerciceComptable::create([
            'company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        $journal = CodeJournal::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'code_journal' => 'ACH', 'intitule' => 'Achats', 'type' => 'Achats', 'traitement_analytique' => 0]);
        $this->c401 = PlanComptable::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'numero_de_compte' => '401100', 'intitule' => 'Fournisseurs']);
        $this->c601 = PlanComptable::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'numero_de_compte' => '601100', 'intitule' => 'Achats']);
        foreach ([[$this->c601, 1500.25, 0], [$this->c401, 0, 1500.25]] as [$compte, $d, $c]) {
            EcritureComptable::create([
                'company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'n_saisie' => 'P1', 'date' => '2026-03-01',
                'description_operation' => 'Achat', 'code_journal_id' => $journal->id, 'exercices_comptables_id' => $this->exercice->id,
                'plan_comptable_id' => $compte->id, 'debit' => $d, 'credit' => $c, 'statut' => 'approved',
            ]);
        }
    }

    protected function tearDown(): void
    {
        foreach (glob(storage_path('app/private/rapports/' . $this->societe->id . '/*')) ?: [] as $f) {
            @unlink($f);
        }
        @rmdir(storage_path('app/private/rapports/' . $this->societe->id));

        parent::tearDown();
    }

    private function sessionSociete(): array
    {
        return ['current_company_id' => $this->societe->id, 'current_exercice_id' => $this->exercice->id];
    }

    private function previews(): array
    {
        return glob(public_path('previews/*')) ?: [];
    }

    private function formulaire(array $extra = []): array
    {
        return $extra + [
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31',
            'plan_comptable_id_1' => $this->c401->id, 'plan_comptable_id_2' => $this->c601->id,
        ];
    }

    public static function apercus(): array
    {
        return [
            'balance PDF' => ['accounting_balance.previewBalance', ['type' => '4'], 'application/pdf'],
            'balance Excel (aperçu HTML)' => ['accounting_balance.previewBalance', ['type' => '4', 'format_fichier' => 'excel'], 'text/html; charset=UTF-8'],
            'grand livre PDF' => ['accounting_ledger.previewGrandLivre', [], 'application/pdf'],
            // GrandLivreReportExport déclarait deux fois formatDate() : erreur fatale.
            'grand livre Excel (aperçu HTML)' => ['accounting_ledger.previewGrandLivre', ['format_fichier' => 'excel'], 'text/html; charset=UTF-8'],
        ];
    }

    #[DataProvider('apercus')]
    public function test_l_apercu_est_prive_et_reserve_a_la_societe(string $route, array $extra, string $type): void
    {
        $avant = $this->previews();

        $reponse = $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->postJson(route($route), $this->formulaire($extra));
        $reponse->assertOk()->assertJsonPath('success', true);

        $url = $reponse->json('url');
        $this->assertMatchesRegularExpression('#/rapports/[A-Za-z0-9]{40}\.(pdf|html)$#', $url);
        $this->assertSame($avant, $this->previews(), 'Plus rien dans public/previews.');

        $chemin = parse_url($url, PHP_URL_PATH);

        // Le comptable de la société l'affiche.
        $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->get($chemin)->assertOk()->assertHeader('Content-Type', $type);

        // Un utilisateur sans lien avec la société, même en forçant la session : refusé
        // (la session forcée est ramenée à sa propre société, où le fichier n'existe pas).
        $etranger = User::factory()->create(['role' => 'admin']);
        $sienne = Company::create(['company_name' => 'SOC X', 'activity' => 'Test', 'juridique_form' => 'SA', 'email_adresse' => 'x@test.ci', 'user_id' => $etranger->id]);
        $etranger->update(['company_id' => $sienne->id]);
        $this->assertContains($this->actingAs($etranger)->withSession($this->sessionSociete())->get($chemin)->status(), [403, 404]);

        // Depuis sa propre société : le fichier n'existe pas pour lui.
        $this->actingAs($etranger)->withSession(['current_company_id' => $sienne->id])->get($chemin)->assertNotFound();
    }

    public function test_sans_connexion_le_rapport_n_est_pas_servi(): void
    {
        $url = $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->postJson(route('accounting_balance.previewBalance'), $this->formulaire(['type' => '4']))
            ->json('url');

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get(parse_url($url, PHP_URL_PATH))->assertRedirect(route('login'));
    }

    public function test_un_nom_de_fichier_trafique_ne_sort_pas_du_dossier(): void
    {
        $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->get('/rapports/..%2F..%2F..%2F.env')->assertNotFound();
        $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->get('/rapports/' . str_repeat('a', 40) . '.php')->assertNotFound();
    }
}
