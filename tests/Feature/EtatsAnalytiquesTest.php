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
use App\Models\VentilationAnalytique;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Balance et grand livre analytiques : pages sur le modèle de la balance
 * générale, aperçu à l'écran, et fichiers Excel qui se produisent vraiment.
 */
class EtatsAnalytiquesTest extends TestCase
{
    use DatabaseTransactions;

    private Company $company;
    private AxeAnalytique $agences;
    private SectionAnalytique $nord;
    private SectionAnalytique $sud;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        $user = User::factory()->create(['role' => 'admin']);
        $this->company = Company::create(['company_name' => 'ETATS SA', 'activity' => 'Test', 'juridique_form' => 'SA', 'email_adresse' => 'etats@test.ci', 'user_id' => $user->id]);
        $user->update(['company_id' => $this->company->id]);
        $ex = ExerciceComptable::create(['company_id' => $this->company->id, 'user_id' => $user->id, 'intitule' => 'EX 2026', 'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => 1, 'cloturer' => 0]);
        $j = CodeJournal::create(['company_id' => $this->company->id, 'user_id' => $user->id, 'code_journal' => 'VTE', 'intitule' => 'Ventes', 'traitement_analytique' => 1]);
        $charge = PlanComptable::create(['company_id' => $this->company->id, 'user_id' => $user->id, 'numero_de_compte' => '60110000', 'intitule' => 'ACHATS']);
        $produit = PlanComptable::create(['company_id' => $this->company->id, 'user_id' => $user->id, 'numero_de_compte' => '70110000', 'intitule' => 'VENTES']);

        $this->agences = AxeAnalytique::create(['company_id' => $this->company->id, 'code' => 'AGE', 'libelle' => 'Agences', 'type' => 'divers']);
        $projets = AxeAnalytique::create(['company_id' => $this->company->id, 'code' => 'PRJ', 'libelle' => 'Projets', 'type' => 'projet']);
        $this->nord = SectionAnalytique::create(['company_id' => $this->company->id, 'axe_id' => $this->agences->id, 'code' => '0101', 'libelle' => 'Agence Nord']);
        $this->sud = SectionAnalytique::create(['company_id' => $this->company->id, 'axe_id' => $this->agences->id, 'code' => '0102', 'libelle' => 'Agence Sud']);
        $chantier = SectionAnalytique::create(['company_id' => $this->company->id, 'axe_id' => $projets->id, 'code' => 'P-A', 'libelle' => 'Chantier A']);

        foreach ([[$this->nord, $charge, 1000, 0], [$this->nord, $produit, 0, 5000], [$this->sud, $charge, 2000, 0], [$chantier, $charge, 700, 0]] as $i => [$section, $compte, $d, $c]) {
            $e = EcritureComptable::withoutGlobalScopes()->create(['company_id' => $this->company->id, 'user_id' => $user->id, 'n_saisie' => 'ECR' . $i, 'code_journal_id' => $j->id, 'exercices_comptables_id' => $ex->id, 'date' => '2026-03-1' . $i, 'description_operation' => 'Op ' . $i, 'plan_comptable_id' => $compte->id, 'debit' => $d, 'credit' => $c, 'statut' => 'approved']);
            VentilationAnalytique::create(['ecriture_id' => $e->id, 'section_id' => $section->id, 'montant' => $d ?: $c, 'pourcentage' => 100]);
        }

        $this->actingAs($user);
        session(['current_company_id' => $this->company->id, 'current_exercice_id' => $ex->id]);
    }

    public function test_les_deux_pages_saffichent(): void
    {
        $this->get(route('analytique.balance'))->assertOk()->assertSee('Générer Balance')->assertSee('États analytiques');
        $this->get(route('analytique.grand_livre'))->assertOk()->assertSee('Générer Grand Livre');
    }

    public function test_lapercu_de_la_balance_suit_laxe_et_la_section(): void
    {
        $this->post(route('analytique.balance.apercu'), ['axe_id' => $this->agences->id, 'toutes_sections' => 1, 'toute_periode' => 1])
            ->assertOk()->assertSee('Agence Nord')->assertSee('Agence Sud')->assertDontSee('Chantier A');

        $this->post(route('analytique.balance.apercu'), ['tous_axes' => 1, 'toutes_sections' => 1, 'toute_periode' => 1])
            ->assertOk()->assertSee('Chantier A')->assertSee('Axe Projets');

        $this->post(route('analytique.balance.apercu'), ['axe_id' => $this->agences->id, 'section_id' => $this->sud->id, 'toute_periode' => 1])
            ->assertOk()->assertSee('Agence Sud')->assertDontSee('Agence Nord');
    }

    public function test_lapercu_du_grand_livre_suit_la_plage_de_sections(): void
    {
        $this->post(route('analytique.grand_livre.apercu'), ['axe_id' => $this->agences->id, 'section_de_id' => $this->nord->id, 'section_a_id' => $this->nord->id, 'toute_periode' => 1])
            ->assertOk()->assertSee('Op 0')->assertSee('Op 1')->assertDontSee('Op 2');
    }

    public function test_les_fichiers_excel_se_produisent(): void
    {
        $this->post(route('analytique.grand_livre.generate'), ['axe_id' => $this->agences->id, 'toutes_sections' => 1, 'toute_periode' => 1, 'format' => 'excel'])
            ->assertSessionHas('success');
        $this->post(route('analytique.balance.generate'), ['tous_axes' => 1, 'toutes_sections' => 1, 'toute_periode' => 1, 'format' => 'excel'])
            ->assertSessionHas('success');
    }
}
