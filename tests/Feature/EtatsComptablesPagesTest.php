<?php

namespace Tests\Feature;

use App\Models\Balance;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\GrandLivre;
use App\Models\PlanComptable;
use App\Models\PlanTiers;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Grand livre, grand livre des tiers, balance, balance des tiers : page commune
 * (critères + documents générés), sans rien montrer d'une autre entreprise.
 */
class EtatsComptablesPagesTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $entreprise;
    private Company $autre;
    private ExerciceComptable $exercice;
    private PlanComptable $banque;
    private PlanComptable $vente;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->entreprise = Company::create([
            'company_name' => 'ETATS SARL', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'etats@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 6,
        ]);
        $this->autre = Company::create([
            'company_name' => 'AUTRE SA', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'autre@test.ci', 'account_digits' => 6,
        ]);
        $this->admin->update(['company_id' => $this->entreprise->id]);
        $this->exercice = ExerciceComptable::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        $this->banque = PlanComptable::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'numero_de_compte' => '521000', 'intitule' => 'Banque test']);
        $this->vente = PlanComptable::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'numero_de_compte' => '701000', 'intitule' => 'Ventes test']);
        PlanComptable::create(['company_id' => $this->autre->id, 'user_id' => $this->admin->id, 'numero_de_compte' => '999111', 'intitule' => 'COMPTE ETRANGER']);
        PlanTiers::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'type_de_tiers' => 'Client', 'numero_de_tiers' => '411CLI', 'intitule' => 'Client maison']);
        PlanTiers::create(['company_id' => $this->autre->id, 'user_id' => $this->admin->id, 'type_de_tiers' => 'Client', 'numero_de_tiers' => '411ETR', 'intitule' => 'TIERS ETRANGER']);

        $journal = CodeJournal::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'code_journal' => 'VT', 'intitule' => 'Ventes', 'traitement_analytique' => 0]);
        foreach ([[$this->banque, 1000, 0], [$this->vente, 0, 1000]] as [$compte, $d, $c]) {
            EcritureComptable::create([
                'date' => '2026-03-10', 'n_saisie' => 'P1', 'description_operation' => 'Vente', 'reference_piece' => 'F1',
                'plan_comptable_id' => $compte->id, 'code_journal_id' => $journal->id, 'debit' => $d, 'credit' => $c,
                'plan_analytique' => 0, 'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id,
                'exercices_comptables_id' => $this->exercice->id, 'statut' => 'approved',
            ]);
        }

        $this->actingAs($this->admin)->withSession([
            'current_company_id' => $this->entreprise->id,
            'current_exercice_id' => $this->exercice->id,
        ]);
    }

    public function test_les_quatre_pages_affichent_criteres_et_documents(): void
    {
        foreach (['accounting_ledger' => 'Grand', 'accounting_ledger_tiers' => 'tiers', 'accounting_balance' => 'Balance', 'accounting_balance_tiers' => 'Balance des'] as $route => $titre) {
            $r = $this->get(route($route));
            $r->assertOk();
            $r->assertSee("Critères de l'état", false);
            $r->assertSee('Prévisualiser');
            $r->assertSee('documents générés');
            $r->assertSee('js/etats_comptables.js', false);
            $r->assertDontSee('COMPTE ETRANGER');
            $r->assertDontSee('TIERS ETRANGER');
        }
        $this->get(route('accounting_balance'))->assertSee('8 colonnes');
        $this->get(route('accounting_ledger_tiers'))->assertSee('411CLI');
    }

    public function test_documents_generes_de_l_entreprise_seulement(): void
    {
        GrandLivre::create(['date_debut' => '2026-01-01', 'date_fin' => '2026-06-30', 'plan_comptable_id_1' => $this->banque->id,
            'plan_comptable_id_2' => $this->vente->id, 'format' => 'pdf', 'grand_livre' => 'gl_maison.pdf',
            'user_id' => $this->admin->id, 'company_id' => $this->entreprise->id]);
        $etranger = GrandLivre::withoutGlobalScopes()->create(['date_debut' => '2026-01-01', 'date_fin' => '2026-06-30', 'plan_comptable_id_1' => $this->banque->id,
            'plan_comptable_id_2' => $this->vente->id, 'format' => 'pdf', 'grand_livre' => 'gl_etranger.pdf',
            'user_id' => $this->admin->id, 'company_id' => $this->autre->id]);

        $r = $this->get(route('accounting_ledger'));
        $r->assertSee('gl_maison.pdf');
        $r->assertSee('521000');
        $r->assertDontSee('gl_etranger.pdf');

        // Pas de suppression d'un document d'une autre entreprise.
        $this->delete(route('accounting_ledger.destroy', $etranger->id));
        $this->assertNotNull(GrandLivre::withoutGlobalScopes()->find($etranger->id));
    }

    public function test_previsualisation_et_generation_de_la_balance(): void
    {
        $donnees = ['date_debut' => '2026-01-01', 'date_fin' => '2026-12-31',
            'plan_comptable_id_1' => $this->banque->id, 'plan_comptable_id_2' => $this->vente->id,
            'type' => '4', 'display_mode' => 'comptaflow', 'format_fichier' => 'pdf'];

        $this->postJson(route('accounting_balance.previewBalance'), $donnees)
            ->assertOk()->assertJson(['success' => true]);

        $this->from(route('accounting_balance'))->post(route('accounting_balance.generateBalance'), $donnees)
            ->assertRedirect(route('accounting_balance'))->assertSessionHas('success');
        $doc = Balance::where('company_id', $this->entreprise->id)->latest('id')->first();
        $this->assertNotNull($doc);
        $this->get(route('accounting_balance'))->assertSee($doc->balance);
        @unlink(\App\Support\RapportsEnregistres::dossier('balances') . '/' . $doc->balance);
    }

    public function test_un_compte_d_une_autre_entreprise_est_refuse(): void
    {
        $etranger = PlanComptable::withoutGlobalScopes()->where('company_id', $this->autre->id)->first();
        $r = $this->postJson(route('accounting_ledger.previewGrandLivre'), [
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31',
            'plan_comptable_id_1' => $etranger->id, 'plan_comptable_id_2' => $this->vente->id,
        ]);
        $this->assertFalse((bool) $r->json('success'));
    }
}
