<?php

namespace Tests\Feature;

use App\Models\AxeAnalytique;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\SectionAnalytique;
use App\Models\User;
use App\Services\TableauDeBordService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Tableaux de bord : indicateurs N, N-1, sections analytiques, et pages
 * personnelle et administrateur affichées sans erreur (SQLite compris).
 */
class TableauDeBordTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $entreprise;
    private ExerciceComptable $exercice;
    private int $journal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->entreprise = Company::create([
            'company_name' => 'TEST TDB', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'tdb@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 6,
        ]);
        $this->admin->update(['company_id' => $this->entreprise->id]);
        $this->exercice = ExerciceComptable::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        $this->journal = CodeJournal::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'code_journal' => 'OD', 'intitule' => 'OD', 'traitement_analytique' => 0])->id;
    }

    private function ligne(string $numero, float $debit, float $credit, array $ventilations = []): void
    {
        $compte = PlanComptable::firstOrCreate(
            ['company_id' => $this->entreprise->id, 'numero_de_compte' => $numero],
            ['intitule' => 'Compte ' . $numero, 'user_id' => $this->admin->id]
        );
        $e = EcritureComptable::create([
            'date' => '2026-03-01', 'n_saisie' => 'P1', 'description_operation' => 'Test', 'reference_piece' => 'R1',
            'plan_comptable_id' => $compte->id, 'code_journal_id' => $this->journal, 'debit' => $debit, 'credit' => $credit,
            'plan_analytique' => 0, 'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id,
            'exercices_comptables_id' => $this->exercice->id, 'statut' => 'approved',
        ]);
        foreach ($ventilations as $sectionId => $montant) {
            $e->ventilations()->create(['section_id' => $sectionId, 'montant' => $montant, 'pourcentage' => 0]);
        }
    }

    public function test_indicateurs_et_sections(): void
    {
        $axe = AxeAnalytique::create(['company_id' => $this->entreprise->id, 'code' => 'AGE', 'libelle' => 'Agences']);
        $nord = SectionAnalytique::create(['company_id' => $this->entreprise->id, 'axe_id' => $axe->id, 'code' => 'N', 'libelle' => 'Nord']);
        $sud = SectionAnalytique::create(['company_id' => $this->entreprise->id, 'axe_id' => $axe->id, 'code' => 'S', 'libelle' => 'Sud']);

        $this->ligne('701000', 0, 1000, [$nord->id => 700, $sud->id => 300]);
        $this->ligne('411000', 1000, 0);
        $this->ligne('601000', 400, 0, [$sud->id => 400]);
        $this->ligne('521000', 0, 400);
        $this->ligne('661000', 100, 0);
        $this->ligne('521000', 0, 100);

        $d = app(TableauDeBordService::class)->calculer($this->entreprise->id, $this->exercice);

        $this->assertEquals(1000, $d['kpi']['ca']);
        $this->assertEquals(500, $d['kpi']['charges']);
        $this->assertEquals(500, $d['kpi']['resultat']);
        $this->assertEquals(-500, $d['kpi']['tresorerie']);
        $this->assertEquals(1000, $d['kpi']['creances']);
        $this->assertEquals(1000, collect($d['mensuel'])->firstWhere('cle', '2026-03')['ca']);
        $this->assertEquals('Nord', $d['analytique']['sections'][0]['libelle']);
        $this->assertEquals(700, $d['analytique']['sections'][0]['marge']);
        $this->assertEquals(-100, $d['analytique']['sections'][1]['marge']);
        $this->assertNull($d['precedent']);
    }

    public function test_pages_tableaux_de_bord(): void
    {
        $this->ligne('701000', 0, 1000);
        $this->ligne('411000', 1000, 0);
        $session = ['current_company_id' => $this->entreprise->id, 'exercice_actif_id' => $this->exercice->id];

        $this->actingAs($this->admin)->withSession($session)->get('/dashboard-compta')
            ->assertOk()->assertSee("Chiffre d'affaires", false)->assertSee('Comparatif', false);
        $this->actingAs($this->admin)->withSession($session)->get('/admin/performance')
            ->assertOk()->assertSee('Activité de saisie', false);
    }
}
