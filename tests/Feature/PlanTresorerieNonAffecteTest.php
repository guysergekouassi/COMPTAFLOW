<?php

namespace Tests\Feature;

use App\Http\Controllers\Compte\PosteTresorController;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\CompteTresorerie;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\TreasuryCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Plan de trésorerie mensuel par poste : les lignes de classe 5 sans poste
 * apparaissent sur une ligne « Non affecté », avec une page pour les affecter.
 */
class PlanTresorerieNonAffecteTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $entreprise;
    private Company $autre;
    private ExerciceComptable $exercice;
    private int $journal;
    private CompteTresorerie $poste;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->entreprise = Company::create([
            'company_name' => 'TRESO SARL', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'treso@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 6,
        ]);
        $this->autre = Company::create([
            'company_name' => 'AUTRE SA', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'autre-treso@test.ci', 'account_digits' => 6,
        ]);
        $this->admin->update(['company_id' => $this->entreprise->id]);
        $this->exercice = ExerciceComptable::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        $this->journal = CodeJournal::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'code_journal' => 'BQ', 'intitule' => 'Banque', 'traitement_analytique' => 0])->id;
        $categorie = TreasuryCategory::create(['company_id' => $this->entreprise->id, 'name' => 'I. Flux de trésorerie des activités opérationnelles']);
        TreasuryCategory::create(['company_id' => $this->entreprise->id, 'name' => 'III. Flux de trésorerie des activités de financement']);
        $this->poste = CompteTresorerie::create(['company_id' => $this->entreprise->id, 'name' => 'Loyers', 'category_id' => $categorie->id, 'solde_initial' => 0, 'solde_actuel' => 0]);

        // Janvier : encaissement banque sans poste ; février : décaissement avec poste.
        $this->ligne('521000', '2026-01-15', 1000, 0, ['description_operation' => 'Encaissement sans poste']);
        $this->ligne('701000', '2026-01-15', 0, 1000);
        $this->ligne('521000', '2026-02-10', 0, 300, ['poste_tresorerie_id' => $this->poste->id]);
        $this->ligne('622000', '2026-02-10', 300, 0);
        // Virement interne (58) : jamais « non affecté ».
        $this->ligne('581000', '2026-03-01', 50, 0, ['description_operation' => 'Virement interne']);
        // Hors période.
        $this->ligne('571000', '2025-12-31', 70, 0);
        // Autre entreprise.
        $this->ligne('521000', '2026-01-20', 999, 0, ['description_operation' => 'LIGNE ETRANGERE'], $this->autre->id);

        $this->actingAs($this->admin)->withSession([
            'current_company_id' => $this->entreprise->id,
            'current_exercice_id' => $this->exercice->id,
        ]);
    }

    private function ligne(string $numero, string $date, float $debit, float $credit, array $extra = [], ?int $companyId = null): EcritureComptable
    {
        $companyId ??= $this->entreprise->id;
        $compte = PlanComptable::withoutGlobalScopes()->firstOrCreate(
            ['company_id' => $companyId, 'numero_de_compte' => $numero],
            ['intitule' => 'Compte ' . $numero, 'user_id' => $this->admin->id]
        );
        return EcritureComptable::create(array_merge([
            'date' => $date, 'n_saisie' => 'P' . uniqid(), 'description_operation' => 'Op', 'reference_piece' => 'R1',
            'plan_comptable_id' => $compte->id, 'code_journal_id' => $this->journal, 'debit' => $debit, 'credit' => $credit,
            'plan_analytique' => 0, 'company_id' => $companyId, 'user_id' => $this->admin->id,
            'exercices_comptables_id' => $this->exercice->id, 'statut' => 'approved',
        ], $extra));
    }

    private function donnees(): array
    {
        $m = new \ReflectionMethod(PosteTresorController::class, 'getMonthlyCashFlowData');
        $m->setAccessible(true);
        return $m->invoke(app(PosteTresorController::class), $this->entreprise->id, '2026-01-01', '2026-03-31');
    }

    public function test_ligne_non_affecte_par_mois(): void
    {
        $d = $this->donnees();
        $this->assertCount(3, $d['periods']);
        $na = $d['nonAffecte'];
        $this->assertSame(1, $na['nombre']);
        $this->assertEquals([1000.0, 0.0, 0.0], $na['raw_net']);
        $this->assertStringContainsString('/poste/non-affectes', $na['url']);

        // Le poste (catégorie I.) reste dans les décaissements opérationnels.
        $this->assertSame('Loyers', $d['productionExpenses'][0]['name']);
        $this->assertEquals([0.0, 300.0, 0.0], $d['productionExpenses'][0]['raw_totals']);

        // La variation nette retombe sur le mouvement réel des comptes de trésorerie.
        $this->assertEquals(700.0, $d['grandVariationGlobale']);
    }

    public function test_pdf_apercu_et_csv(): void
    {
        $q = ['start_date' => '2026-01-01', 'end_date' => '2026-03-31'];
        $this->get(route('generate_cash_flow_pdf', $q))->assertOk()->assertHeader('content-type', 'application/pdf');

        $apercu = $this->getJson(route('preview_cash_flow_pdf', $q))->assertOk()->assertJson(['success' => true]);
        @unlink(public_path('previews/' . basename($apercu->json('url'))));

        $csv = $this->get(route('export_cash_flow_csv', $q))->assertOk()->getContent();
        $this->assertStringContainsString('"Non affecté";1000.00', $csv);
        $this->assertStringContainsString('Loyers', $csv);

        $html = view('Tresor.cashflow_pdf', $this->donnees())->render();
        $this->assertStringContainsString('Non affecté', $html);
        $this->assertStringContainsString('/poste/non-affectes', $html);
    }

    public function test_page_des_lignes_non_affectees_et_affectation(): void
    {
        $r = $this->get(route('postetresorerie.non_affectes', ['start_date' => '2026-01-01', 'end_date' => '2026-03-31']));
        $r->assertOk();
        $r->assertSee('Encaissement sans poste');
        $r->assertDontSee('LIGNE ETRANGERE');
        $r->assertDontSee('Virement interne');

        $this->get(route('postetresorerie.index'))->assertOk()->assertSee('ligne(s) de trésorerie sans poste');

        // Affectation par le mécanisme existant (le même que la liste des écritures).
        $ligne = EcritureComptable::where('description_operation', 'Encaissement sans poste')->first();
        $this->postJson(route('postetresorerie.store_quick'), [
            'name' => 'Loyers', 'category_id' => $this->poste->category_id, 'ecriture_id' => $ligne->id,
        ])->assertOk()->assertJson(['success' => true]);

        $d = $this->donnees();
        $this->assertSame(0, $d['nonAffecte']['nombre']);
        $this->assertEquals([1000.0, 0.0, 0.0], $d['incomes'][0]['raw_totals']);
        $this->assertEquals(700.0, $d['grandVariationGlobale']);
        $this->get(route('postetresorerie.non_affectes', ['start_date' => '2026-01-01', 'end_date' => '2026-03-31']))
            ->assertSee('Aucune ligne sans poste');
    }
}
