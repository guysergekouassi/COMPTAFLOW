<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\User;
use App\Services\CompteResultatSyscohada;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Compte de résultat SYSCOHADA : chaque compte tombe sur sa ligne TA…RS
 * (préfixe le plus long), les soldes XA…XI s'enchaînent, page et exports.
 */
class CompteResultatSyscohadaTest extends TestCase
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
            'company_name' => 'TEST CR', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'cr@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 6,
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

    public function test_lignes_et_soldes(): void
    {
        $this->ligne('701100', 0, 1000);   // TA
        $this->ligne('706000', 0, 500);    // TC
        $this->ligne('601100', 400, 0);    // RA
        $this->ligne('603100', 0, 50);     // RB (stock final > initial)
        $this->ligne('781000', 0, 20);     // TI
        $this->ligne('787000', 0, 5);      // TM, pas TI
        $this->ligne('622000', 100, 0);    // RH
        $this->ligne('661000', 200, 0);    // RK
        $this->ligne('681000', 30, 0);     // RL
        $this->ligne('797000', 0, 7);      // TL, pas TJ
        $this->ligne('671000', 12, 0);     // RM
        $this->ligne('821000', 0, 60);     // TN
        $this->ligne('811000', 40, 0);     // RO
        $this->ligne('891000', 100, 0);    // RS
        $this->ligne('521000', 0, 0);

        $cr = app(CompteResultatSyscohada::class)->calculer($this->exercice, $this->entreprise->id)['lignes'];
        $m = fn ($r) => round($cr[$r]['montant'], 2);

        $this->assertEquals(1000, $m('TA'));
        $this->assertEquals(-400, $m('RA'));
        $this->assertEquals(50, $m('RB'));
        $this->assertEquals(650, $m('XA'));
        $this->assertEquals(1500, $m('XB'));
        $this->assertEquals(20, $m('TI'));
        $this->assertEquals(5, $m('TM'));
        $this->assertEquals(7, $m('TL'));
        $this->assertEquals(0, $m('TJ'));
        $this->assertEquals(1500 - 400 + 50 + 20 - 100, $m('XC'));
        $this->assertEquals(1070 - 200, $m('XD'));
        $this->assertEquals(870 - 30, $m('XE'));
        $this->assertEquals(5 + 7 - 12, $m('XF'));
        $this->assertEquals(20, $m('XH'));
        $this->assertEquals(840 + 0 + 20 - 100, $m('XI'));
        // Produits − charges, toutes classes confondues.
        $this->assertEquals((1000 + 500 + 50 + 20 + 5 + 7 + 60) - (400 + 100 + 200 + 30 + 12 + 40 + 100), $m('XI'));
    }

    public function test_page_et_telechargements(): void
    {
        $this->ligne('701000', 0, 1000);
        $this->ligne('411000', 1000, 0);
        $session = ['current_company_id' => $this->entreprise->id, 'current_exercice_id' => $this->exercice->id];

        $this->actingAs($this->admin)->withSession($session)->get('/reporting/resultat')
            ->assertOk()->assertSee('MARGE COMMERCIALE', false)->assertSee('RÉSULTAT NET', false);
        $pdf = $this->actingAs($this->admin)->withSession($session)->get('/reporting/resultat/export?format=pdf&couleur=nb');
        $pdf->assertOk();
        $this->assertStringContainsString('pdf', $pdf->headers->get('content-type'));
        $this->actingAs($this->admin)->withSession($session)->get('/reporting/resultat/export?format=excel&detail=1')->assertOk();
    }
}
