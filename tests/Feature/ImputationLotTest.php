<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\PlanTiers;
use App\Models\User;
use App\Services\IA\ConfigurationIa;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

require_once __DIR__ . '/AssistantIaOutilsTest.php';

/** Imputation des factures par lot : facture + règlement si payée, validation avant enregistrement. */
class ImputationLotTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $entreprise;
    private ExerciceComptable $exercice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->entreprise = Company::create(['company_name' => 'LOT TEST', 'activity' => 'Test', 'juridique_form' => 'SARL', 'email_adresse' => 'lot@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 6]);
        $this->admin->update(['company_id' => $this->entreprise->id]);
        $this->exercice = ExerciceComptable::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        foreach (['ACH' => 'Achats', 'BQ' => 'Banque'] as $code => $lib) {
            CodeJournal::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'code_journal' => $code, 'intitule' => $lib, 'traitement_analytique' => 0]);
        }
        foreach (['605100' => 'Électricité', '401100' => 'Fournisseurs', '521100' => 'Banque', '445200' => 'TVA récupérable'] as $n => $lib) {
            PlanComptable::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'numero_de_compte' => $n, 'intitule' => $lib]);
        }
        PlanTiers::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'numero_de_tiers' => 'F0001', 'intitule' => 'CIE',
            'type_de_tiers' => 'Fournisseur',
            'compte_general' => PlanComptable::where('company_id', $this->entreprise->id)->where('numero_de_compte', '401100')->value('id'),
        ]);
        ConfigurationIaDeTest::$consignations = [];
        $this->app->instance(ConfigurationIa::class, new ConfigurationIaDeTest());
        $this->actingAs($this->admin)->withSession(['current_company_id' => $this->entreprise->id, 'current_exercice_id' => $this->exercice->id]);
    }

    private function lecture(bool $paye): array
    {
        return [
            'tiers' => 'CIE', 'date' => '2026-03-05', 'reference' => 'FACT 77', 'montant_ttc' => 118000, 'journal' => 'ACH',
            'ecriture' => [
                ['compte' => '605100', 'intitule' => 'Électricité', 'debit' => 100000, 'credit' => 0],
                ['compte' => '445200', 'intitule' => 'TVA', 'debit' => 18000, 'credit' => 0],
                ['compte' => '401100', 'intitule' => 'CIE', 'debit' => 0, 'credit' => 118000],
            ],
            'paiement' => ['paye' => $paye, 'mode' => $paye ? 'virement' : null, 'date' => $paye ? '2026-03-06' : null, 'montant' => $paye ? 118000 : 0],
        ];
    }

    public function test_page_s_affiche(): void
    {
        $this->get(route('ecriture.bulk-scan'))->assertOk()->assertSee('Imputation des factures par lot');
    }

    public function test_facture_non_payee_donne_une_seule_piece(): void
    {
        $r = $this->postJson(route('ecriture.bulk-scan.preparer'), ['donnees' => $this->lecture(false), 'journal_reglement' => 'BQ', 'compte_reglement' => '521100'])->assertOk();
        $this->assertCount(1, $r->json('pieces'));
        $this->assertSame([], $r->json('erreurs'));
        $this->assertSame('F0001', $r->json('pieces.0.lignes.2.tiers'));
    }

    public function test_facture_payee_genere_le_reglement_et_s_enregistre(): void
    {
        $r = $this->postJson(route('ecriture.bulk-scan.preparer'), ['donnees' => $this->lecture(true), 'journal_reglement' => 'BQ', 'compte_reglement' => '521100'])->assertOk();
        $pieces = $r->json('pieces');
        $this->assertCount(2, $pieces);
        $this->assertSame('reglement', $pieces[1]['type']);
        $this->assertEquals(118000, $pieces[1]['lignes'][0]['debit']); // fournisseur soldé au débit
        $this->assertEquals(118000, $pieces[1]['lignes'][1]['credit']); // banque au crédit

        $avant = EcritureComptable::where('company_id', $this->entreprise->id)->count();
        $pieces[0]['lignes'][0]['libelle'] = 'Électricité mars (corrigé)';
        $e = $this->postJson(route('ecriture.bulk-scan.enregistrer'), ['pieces' => $pieces, 'proposees' => $r->json('pieces'), 'ia_log_id' => null])->assertOk();
        $this->assertCount(2, $e->json('n_saisie'));
        $this->assertSame($avant + 5, EcritureComptable::where('company_id', $this->entreprise->id)->count());

        $mesure = collect(ConfigurationIaDeTest::$consignations)->last();
        $this->assertSame('scan_lot', $mesure['usage'] ?? null);
    }

    public function test_piece_desequilibree_refusee(): void
    {
        $lecture = $this->lecture(false);
        $lecture['ecriture'][0]['debit'] = 90000;
        $pieces = $this->postJson(route('ecriture.bulk-scan.preparer'), ['donnees' => $lecture])->json('pieces');
        $this->postJson(route('ecriture.bulk-scan.enregistrer'), ['pieces' => $pieces])->assertStatus(422)->assertJsonPath('success', false);
        $this->assertSame(0, EcritureComptable::where('company_id', $this->entreprise->id)->count());
    }
}
