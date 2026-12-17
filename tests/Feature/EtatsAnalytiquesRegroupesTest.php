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
use App\Services\Analytique\EtatsAnalytiques;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * États analytiques : seuls les comptes ventilés y figurent, la part non
 * ventilée de l'axe est à part, et chaque état s'affiche et s'imprime.
 */
class EtatsAnalytiquesRegroupesTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $entreprise;
    private ExerciceComptable $exercice;
    private int $journal;
    private int $axe;
    private int $nord;
    private int $sud;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->entreprise = Company::create([
            'company_name' => 'TEST ETATS', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'etats@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 6,
        ]);
        $this->admin->update(['company_id' => $this->entreprise->id]);
        $this->exercice = ExerciceComptable::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        $this->journal = CodeJournal::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'code_journal' => 'OD', 'intitule' => 'OD', 'traitement_analytique' => 0])->id;
        $this->axe = AxeAnalytique::create(['company_id' => $this->entreprise->id, 'code' => 'AGE', 'libelle' => 'Agences'])->id;
        $this->nord = SectionAnalytique::create(['company_id' => $this->entreprise->id, 'axe_id' => $this->axe, 'code' => 'N', 'libelle' => 'Nord'])->id;
        $this->sud = SectionAnalytique::create(['company_id' => $this->entreprise->id, 'axe_id' => $this->axe, 'code' => 'S', 'libelle' => 'Sud'])->id;

        // Vente 1000 (900 ventilés), achat 400 (Nord), immobilisation 300 (Sud), règlements en banque.
        $this->ligne('2026-02-10', '701000', 0, 1000, [$this->nord => 600, $this->sud => 300]);
        $this->ligne('2026-02-10', '521000', 1000, 0);
        $this->ligne('2026-03-05', '601000', 400, 0, [$this->nord => 400]);
        $this->ligne('2026-03-05', '521000', 0, 400);
        $this->ligne('2026-04-01', '241000', 300, 0, [$this->sud => 300]);
        $this->ligne('2026-04-01', '521000', 0, 300);
    }

    private function ligne(string $date, string $numero, float $debit, float $credit, array $ventilations = []): void
    {
        $compte = PlanComptable::firstOrCreate(
            ['company_id' => $this->entreprise->id, 'numero_de_compte' => $numero],
            ['intitule' => 'Compte ' . $numero, 'user_id' => $this->admin->id]
        );
        $e = EcritureComptable::create([
            'date' => $date, 'n_saisie' => 'P1', 'description_operation' => 'Test', 'reference_piece' => 'R1',
            'plan_comptable_id' => $compte->id, 'code_journal_id' => $this->journal, 'debit' => $debit, 'credit' => $credit,
            'plan_analytique' => 0, 'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id,
            'exercices_comptables_id' => $this->exercice->id, 'statut' => 'approved',
        ]);
        foreach ($ventilations as $sectionId => $montant) {
            $e->ventilations()->create(['section_id' => $sectionId, 'montant' => $montant, 'pourcentage' => 0]);
        }
    }

    private function etat(string $etat, ?int $section = null): array
    {
        return app(EtatsAnalytiques::class)->calculer($etat, $this->entreprise->id, $this->exercice, $this->axe, $section);
    }

    public function test_balance_et_non_ventile(): void
    {
        $nord = $this->etat('balance', $this->nord);
        $this->assertEquals(400, $nord['total']['debit']);
        $this->assertEquals(600, $nord['total']['credit']);

        $tout = $this->etat('balance');
        $this->assertCount(2, $tout['groupes']);
        $this->assertEquals(100, $tout['non_ventile']['credit']); // 1000 de ventes − 900 ventilés
        $this->assertEquals(0, $tout['non_ventile']['debit']);
    }

    public function test_exploitation_mensuelle_et_resultat(): void
    {
        $e = $this->etat('exploitation', $this->nord);
        $this->assertEquals(600, $e['valeurs']['ca'][1]);      // février
        $this->assertEquals(-400, $e['valeurs']['achats'][2]); // mars
        $this->assertEquals(200, array_sum($e['soldes']['rn']));

        $r = $this->etat('resultat');
        $this->assertEquals([500, 100, 600], $r['soldes']['rn']); // ventilé, non ventilé, général
    }

    public function test_bilan_et_tft_de_la_section(): void
    {
        $b = $this->etat('bilan', $this->sud);
        $this->assertEquals(300, $b['data']['actif']['total_net']);                                     // l'immobilisation ventilée
        $this->assertEquals(300, $b['data']['passif']['capitaux']['subcategories']['resultat']['total']); // la vente ventilée
        // Général : actif = banque 300 + immobilisation 300 ; passif = résultat 600.
        // L'axe ventile l'immobilisation (300) et un résultat de 500 : le reste est non ventilé.
        $this->assertEquals(600, $b['general']['actif']);
        $this->assertEquals(300, $b['non_ventile']['actif']);
        $this->assertEquals(100, $b['non_ventile']['passif']);

        $t = $this->etat('tft', $this->sud);
        $this->assertEquals(300, $t['flux']['caf']);
        $this->assertEquals(-300, $t['flux']['invest']);
        $this->assertEquals(0, $t['flux']['variation']);
    }

    public function test_pages_et_pdf(): void
    {
        $this->actingAs($this->admin)->withSession(['current_company_id' => $this->entreprise->id]);
        foreach (array_keys(EtatsAnalytiques::ETATS) as $etat) {
            $this->get(route('analytique.etats', ['onglet' => $etat]))->assertOk()->assertSee('Toutes (consolidé)');
            $this->get(route('analytique.etat', ['etat' => $etat, 'section_id' => $this->nord, 'detail' => 1]))->assertOk();
            foreach (['couleur', 'nb'] as $mode) {
                $r = $this->get(route('analytique.etats.pdf', ['etat' => $etat, 'couleur' => $mode]));
                $r->assertOk();
                $this->assertStringStartsWith('%PDF', $r->getContent());
            }
        }
    }

    public function test_balance_analytique_avec_le_detail_des_ecritures(): void
    {
        $this->actingAs($this->admin)->withSession(['current_company_id' => $this->entreprise->id, 'current_exercice_id' => $this->exercice->id]);
        $donnees = ['axe_id' => $this->axe, 'toutes_sections' => 1, 'toute_periode' => 1];

        $this->post(route('analytique.balance.apercu'), $donnees)->assertOk()->assertDontSee('ab-mvt');
        $this->post(route('analytique.balance.apercu'), $donnees + ['detail' => 1])->assertOk()->assertSee('ab-mvt')->assertSee('R1');
    }
}
