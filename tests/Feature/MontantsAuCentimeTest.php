<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * ANO-CF-09 — « Aucun arrondi sur les montants : les montants de fin doivent
 * être les mêmes que ceux de départ. » Une écriture de 1 000,55 doit se lire
 * 1 000,55 (et non 1 001) dans la réimputation, la balance, le bilan, le compte
 * de résultat, le TFT, la copie d'écritures et les brouillons, et le résultat
 * garde ses centimes. La liasse DGI, elle, arrondit volontairement : hors sujet.
 */
class MontantsAuCentimeTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $entreprise;
    private ExerciceComptable $exercice;
    private CodeJournal $journal;
    private PlanComptable $banque;
    private PlanComptable $vente;
    private PlanComptable $achat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->entreprise = Company::create([
            'company_name' => 'CENTIMES SARL', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'centimes@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 6,
        ]);
        $this->admin->update(['company_id' => $this->entreprise->id]);
        $this->exercice = ExerciceComptable::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        $this->banque = $this->compte('521000', 'Banque test');
        $this->vente = $this->compte('701000', 'Ventes test');
        $this->achat = $this->compte('601000', 'Achats test');
        $this->journal = CodeJournal::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id,
            'code_journal' => 'VT', 'intitule' => 'Ventes', 'traitement_analytique' => 0]);

        // Vente de 1 000,55 encaissée, achat de 0,10 payé : résultat 1 000,45.
        $this->ecriture($this->banque, 1000.55, 0, 'P1');
        $this->ecriture($this->vente, 0, 1000.55, 'P1');
        $this->ecriture($this->achat, 0.10, 0, 'P2');
        $this->ecriture($this->banque, 0, 0.10, 'P2');

        $this->actingAs($this->admin)->withSession([
            'current_company_id' => $this->entreprise->id,
            'current_exercice_id' => $this->exercice->id,
        ]);
    }

    private function compte(string $numero, string $intitule): PlanComptable
    {
        return PlanComptable::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id,
            'numero_de_compte' => $numero, 'intitule' => $intitule]);
    }

    private function ecriture(PlanComptable $compte, float $debit, float $credit, string $piece): EcritureComptable
    {
        return EcritureComptable::create([
            'date' => '2026-03-10', 'n_saisie' => $piece, 'description_operation' => 'Opération ' . $piece,
            'reference_piece' => 'F-' . $piece, 'plan_comptable_id' => $compte->id, 'code_journal_id' => $this->journal->id,
            'debit' => $debit, 'credit' => $credit, 'plan_analytique' => 0, 'company_id' => $this->entreprise->id,
            'user_id' => $this->admin->id, 'exercices_comptables_id' => $this->exercice->id, 'statut' => 'approved',
        ]);
    }

    private function ecrituresDeLaSociete()
    {
        return EcritureComptable::with('planComptable')->where('company_id', $this->entreprise->id)->get();
    }

    public function test_les_montants_en_base_ne_sont_pas_modifies(): void
    {
        $this->assertSame('1000.55', number_format((float) EcritureComptable::where('plan_comptable_id', $this->vente->id)->value('credit'), 2, '.', ''));
    }

    public function test_reimputation_affiche_les_centimes(): void
    {
        $r = $this->get(route('adjustment.reimputation'));
        $r->assertOk();
        $r->assertSee('1 000,55');
        $r->assertDontSee('1 001');
        // Le récapitulatif de confirmation (JavaScript) ne coupe plus les centimes.
        $r->assertSee('minimumFractionDigits: 2', false);
        $r->assertDontSee("fmt.format(totalDebit)", false);
    }

    public function test_balance_pdf_4_6_8_colonnes_garde_les_centimes(): void
    {
        foreach (['balance', 'balance_6', 'balance_8'] as $vue) {
            $html = view($vue, [
                'company_name' => 'CENTIMES SARL', 'ecritures' => $this->ecrituresDeLaSociete(),
                'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'compte' => '521000', 'compte_2' => '701000',
                'user' => $this->admin, 'titre' => 'Balance', 'display_mode' => 'comptaflow',
            ])->render();
            $this->assertStringContainsString('1 000,55', $html, $vue);
            $this->assertStringContainsString('1 000,45', $html, $vue . ' : solde banque au centime');
            $this->assertStringContainsString('0,10', $html, $vue);
            $this->assertStringNotContainsString('1 001', $html, $vue);
        }
    }

    public function test_balance_excel_et_csv_gardent_les_centimes(): void
    {
        $export = new \App\Exports\BalanceReportExport($this->ecrituresDeLaSociete(), '4');
        $lignes = collect($export->previewData()['rows']);
        $banque = $lignes->firstWhere(0, '521000');
        $this->assertSame([1000.55, 0.10, 1000.45], array_slice($banque, 2, 3));
        $this->assertEquals(0, $banque[5]);
        $total = $lignes->last();
        $this->assertSame(1000.65, $total[2]);
        $this->assertSame(1000.65, $total[3]);

        $csv = (new \App\Exports\BalanceExport($this->ecrituresDeLaSociete()))->collection();
        $this->assertSame(1000.45, $csv->firstWhere('compte', '521000')->solde_debit);
    }

    public function test_bilan_ecran_garde_les_centimes_et_le_resultat(): void
    {
        $r = $this->get(route('reporting.bilan', ['exercice_id' => $this->exercice->id]));
        $r->assertOk();
        $r->assertSee('1 000,45');            // banque et résultat de l'exercice
        $r->assertDontSee('1 000 ', false);   // aucun montant tronqué à l'unité
        $r->assertSee('Équilibré');
    }

    public function test_bilan_excel_garde_les_centimes(): void
    {
        $service = app(\App\Services\AccountingReportingService::class);
        $data = $service->getBilanData($this->exercice->id, $this->entreprise->id, null, true);
        $lignes = (new \App\Exports\BilanExport($data, $this->exercice))->collection();
        $this->assertSame(1000.45, $lignes->firstWhere('section', 'TOTAL ACTIF')->montant);
        $this->assertSame(1000.45, $lignes->firstWhere('section', 'TOTAL PASSIF')->montant);
    }

    public function test_compte_de_resultat_ecran_pdf_et_excel_gardent_les_centimes(): void
    {
        $r = $this->get(route('reporting.resultat', ['exercice_id' => $this->exercice->id]));
        $r->assertOk();
        $r->assertSee('1 000,55');   // ventes
        $r->assertSee('0,10');       // achats
        $r->assertSee('1 000,45');   // résultat net, centimes compris
        $r->assertDontSee('1 001');

        $periode = app(\App\Services\AccountingReportingService::class)->resolvePeriode($this->exercice, null);
        $service = app(\App\Services\CompteResultatSyscohada::class);
        $cr = $service->calculer($this->exercice, $this->entreprise->id, $periode['debut'], $periode['fin']);
        $this->assertEqualsWithDelta(1000.45, $cr['lignes']['XI']['montant'], 0.001);

        $html = view('reporting.pdf.resultat', [
            'cr' => $cr, 'crN1' => null, 'exercice' => $this->exercice, 'exerciceN1' => null,
            'periode' => $periode, 'detail' => true, 'mono' => false,
        ])->render();
        $this->assertStringContainsString('1 000,45', $html);
        $this->assertStringNotContainsString('1 001', $html);

        $export = new \App\Exports\CompteResultatExport($cr, null, $this->exercice, null, $periode);
        $xi = collect($export->array())->firstWhere(0, 'XI');
        $this->assertSame(1000.45, $xi[4]);
    }

    public function test_tft_et_resultat_mensuel_gardent_les_centimes(): void
    {
        $r = $this->get(route('reporting.tft', ['exercice_id' => $this->exercice->id]));
        $r->assertOk();
        $r->assertSee('1 000,45');   // variation de trésorerie : 1 000,55 − 0,10
        $r->assertDontSee('1 000 ', false);

        $r = $this->get(route('reporting.monthly_resultat', ['exercice_id' => $this->exercice->id]));
        $r->assertOk();
        $r->assertSee('1 000,55');
        $r->assertSee('1 000,45');
        $r->assertDontSee('1 001');
    }

    public function test_tft_pdf_garde_les_centimes(): void
    {
        $this->get(route('reporting.tft.export', ['exercice_id' => $this->exercice->id, 'format' => 'pdf']))->assertOk();
        $data = app(\App\Services\AccountingReportingService::class)->getTFTMatrixData($this->exercice->id, $this->entreprise->id, true);
        $html = view('reporting.pdf.tft', ['data' => $data, 'dataN1' => null, 'exercice' => $this->exercice, 'exerciceN1' => null,
            'month' => null, 'detail' => true, 'detailed' => true, 'monthFrom' => 1, 'monthTo' => 12])->render();
        $this->assertStringContainsString('1 000,45', $html);
        $this->assertStringNotContainsString('1 000 ', $html);

        $excel = new \App\Exports\TFTMatrixExport($data, $this->exercice, true, null, null, 1, 12);
        $this->assertStringContainsString('1000.45', $excel->view()->render());
    }

    public function test_copie_d_ecritures_affiche_les_centimes_et_l_ecart(): void
    {
        $r = $this->get(route('adjustment.copie', ['journal_source' => $this->journal->id, 'mois_source' => '2026-03']));
        $r->assertOk();
        $r->assertSee('1 000,55');
        $r->assertSee('0,10');
        $r->assertDontSee('1 001');

        // Une demi-pièce cochée : l'écart annoncé garde ses centimes.
        $ligneBanque = EcritureComptable::where('plan_comptable_id', $this->banque->id)->where('n_saisie', 'P1')->first();
        $apercu = \App\Services\CopieDesEcritures::apercu($this->entreprise->id, [$ligneBanque->id], $this->journal->id, ['2026-04']);
        $this->assertStringContainsString('1 000,55', implode(' ', $apercu['desequilibrees']));
    }

    public function test_brouillons_et_rejetees_gardent_les_centimes(): void
    {
        \App\Models\Brouillon::create([
            'batch_id' => 'lot-centimes', 'source' => 'manuel', 'date' => '2026-03-11', 'description_operation' => 'Brouillon centimes',
            'plan_comptable_id' => $this->banque->id, 'code_journal_id' => $this->journal->id, 'exercices_comptables_id' => $this->exercice->id,
            'debit' => 2500.75, 'credit' => 0, 'plan_analytique' => 0, 'user_id' => $this->admin->id, 'company_id' => $this->entreprise->id,
        ]);
        foreach ([[$this->banque, 1000.55, 0], [$this->vente, 0, 1000.55]] as [$compte, $d, $c]) {
            $e = $this->ecriture($compte, $d, $c, 'REJ1');
            $e->update(['statut' => 'rejected']);
        }

        $r = $this->get(route('ecriture.a_reprendre', ['section' => 'brouillons']));
        $r->assertOk();
        $r->assertSee('2 500,75');
        $r->assertSee('1 000,55 FCFA');
        $r->assertDontSee('1 001');
    }
}
