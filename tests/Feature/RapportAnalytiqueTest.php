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
use App\Services\Analytique\RapportAnalytique;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Rapport analytique : chaque section reçoit sa part ventilée, la colonne
 * « Non ventilé » porte le reste, et le total égale la comptabilité générale.
 */
class RapportAnalytiqueTest extends TestCase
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
            'company_name' => 'TEST ANA', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'ana@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 6,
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

    public function test_sections_non_ventile_et_total(): void
    {
        $axe = AxeAnalytique::create(['company_id' => $this->entreprise->id, 'code' => 'AGE', 'libelle' => 'Agences']);
        $nord = SectionAnalytique::create(['company_id' => $this->entreprise->id, 'axe_id' => $axe->id, 'code' => 'N', 'libelle' => 'Nord']);
        $sud = SectionAnalytique::create(['company_id' => $this->entreprise->id, 'axe_id' => $axe->id, 'code' => 'S', 'libelle' => 'Sud']);

        $this->ligne('701000', 0, 1000, [$nord->id => 600, $sud->id => 300]); // 100 non ventilé
        $this->ligne('411000', 1000, 0);
        $this->ligne('601000', 400, 0, [$nord->id => 400]);
        $this->ligne('401000', 0, 400);

        $axes = app(RapportAnalytique::class)->calculer($this->entreprise->id, $this->exercice->id)['axes'];
        $a = $axes[0];

        $this->assertEquals(600, $a['valeurs']['ca'][$nord->id]);
        $this->assertEquals(300, $a['valeurs']['ca'][$sud->id]);
        $this->assertEquals(100, $a['valeurs']['ca']['nv']);
        $this->assertEquals(1000, $a['valeurs']['ca']['total']);
        $this->assertEquals(-400, $a['valeurs']['achats'][$nord->id]);
        $this->assertEquals(200, $a['soldes']['rn'][$nord->id]);
        $this->assertEquals(600, $a['soldes']['rn']['total']);
        $this->assertEquals(
            $a['soldes']['rn']['total'],
            $a['soldes']['rn'][$nord->id] + $a['soldes']['rn'][$sud->id] + $a['soldes']['rn']['nv']
        );
        $this->assertTrue($a['ventile']);
    }

    public function test_les_trois_affichages_et_le_pdf(): void
    {
        $axe = AxeAnalytique::create(['company_id' => $this->entreprise->id, 'code' => 'AGE', 'libelle' => 'Agences']);
        $nord = SectionAnalytique::create(['company_id' => $this->entreprise->id, 'axe_id' => $axe->id, 'code' => 'N', 'libelle' => 'Nord']);
        $this->ligne('701000', 0, 1000, [$nord->id => 1000]);
        $this->ligne('411000', 1000, 0);

        $this->actingAs($this->admin)->withSession(['current_company_id' => $this->entreprise->id]);
        foreach (['a', 'b', 'c'] as $vue) {
            $this->get(route('analytique.rapport', ['vue' => $vue]))->assertOk()->assertSee('Nord');
            foreach (['couleur', 'nb'] as $mode) {
                $r = $this->get(route('analytique.rapport.pdf', ['vue' => $vue, 'couleur' => $mode]));
                $r->assertOk();
                $this->assertStringStartsWith('%PDF', $r->getContent());
            }
        }
    }
}
