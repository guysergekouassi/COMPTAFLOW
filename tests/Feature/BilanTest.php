<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\User;
use App\Services\AccountingReportingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Bilan : chaque compte est classé sur son SOLDE (un client payé n'est ni une
 * créance ni une dette), le résultat vient des classes 6/7/8, et l'écran et
 * le PDF partagent les mêmes tableaux, en couleur ou en noir et blanc.
 */
class BilanTest extends TestCase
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
            'company_name' => 'NEYD DISTRIBUTION', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'neyd@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 6,
        ]);
        $this->admin->update(['company_id' => $this->entreprise->id]);
        $this->exercice = ExerciceComptable::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        $this->journal = CodeJournal::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'code_journal' => 'OD', 'intitule' => 'Opérations diverses', 'traitement_analytique' => 0])->id;
    }

    private function piece(string $date, array $lignes): void
    {
        static $n = 0;
        $n++;
        foreach ($lignes as [$numero, $debit, $credit]) {
            $compte = PlanComptable::firstOrCreate(
                ['company_id' => $this->entreprise->id, 'numero_de_compte' => $numero],
                ['intitule' => 'Compte ' . $numero, 'user_id' => $this->admin->id]
            );
            EcritureComptable::create([
                'date' => $date, 'n_saisie' => 'P' . $n, 'description_operation' => 'Pièce ' . $n, 'reference_piece' => 'R' . $n,
                'plan_comptable_id' => $compte->id, 'code_journal_id' => $this->journal, 'debit' => $debit, 'credit' => $credit,
                'plan_analytique' => 0, 'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id,
                'exercices_comptables_id' => $this->exercice->id, 'statut' => 'approved',
            ]);
        }
    }

    private function jeuDeDonnees(): void
    {
        $this->piece('2026-01-05', [['521000', 1000, 0], ['101000', 0, 1000]]);   // capital
        $this->piece('2026-02-10', [['411000', 500, 0], ['701000', 0, 500]]);     // vente
        $this->piece('2026-03-15', [['521000', 300, 0], ['411000', 0, 300]]);     // encaissement partiel
        $this->piece('2026-04-01', [['601000', 200, 0], ['401000', 0, 200]]);     // achat
    }

    public function test_chaque_compte_est_classe_sur_son_solde(): void
    {
        $this->jeuDeDonnees();
        $d = app(AccountingReportingService::class)->getBilanData($this->exercice->id, $this->entreprise->id);

        $this->assertEquals(200, $d['actif']['circulant']['subcategories']['creances']['net']);
        $this->assertEquals(1300, $d['actif']['tresorerie']['subcategories']['banque']['net']);
        $this->assertEquals(200, $d['passif']['passif_circ']['subcategories']['fournisseurs']['total']);
        $this->assertEquals(300, $d['passif']['capitaux']['subcategories']['resultat']['total']);
        $this->assertEquals(1500, $d['actif']['total_net']);
        $this->assertEquals(1500, $d['passif']['total']);
        $this->assertTrue($d['equilibre']);
    }

    public function test_le_bilan_d_un_mois_cumule_depuis_le_debut_de_l_exercice(): void
    {
        $this->jeuDeDonnees();
        $d = app(AccountingReportingService::class)->getBilanData($this->exercice->id, $this->entreprise->id, 2);

        // Fin février : capital et vente, pas encore l'encaissement ni l'achat.
        $this->assertEquals(500, $d['actif']['circulant']['subcategories']['creances']['net']);
        $this->assertEquals(1000, $d['actif']['tresorerie']['subcategories']['banque']['net']);
        $this->assertEquals(1500, $d['passif']['total']);
    }

    public function test_une_ecriture_desequilibree_n_est_plus_masquee(): void
    {
        $this->jeuDeDonnees();
        $this->piece('2026-05-01', [['601000', 50, 0]]); // ligne sans contrepartie

        $d = app(AccountingReportingService::class)->getBilanData($this->exercice->id, $this->entreprise->id);
        $this->assertFalse($d['equilibre']);
        $this->assertEquals(50, round($d['difference']));
    }

    public function test_ecran_et_pdf_en_couleur_ou_noir_et_blanc(): void
    {
        $this->jeuDeDonnees();
        $this->actingAs($this->admin)->withSession(['current_company_id' => $this->entreprise->id]);

        $this->get(route('reporting.bilan', ['detail' => 1]))
            ->assertOk()->assertSee('TOTAL GÉNÉRAL ACTIF')->assertSee('Noir &amp; blanc', false);

        foreach (['couleur', 'nb'] as $mode) {
            $r = $this->get(route('reporting.bilan.export', ['format' => 'pdf', 'couleur' => $mode]));
            $r->assertOk();
            $this->assertStringStartsWith('%PDF', $r->getContent());
        }
    }
}
