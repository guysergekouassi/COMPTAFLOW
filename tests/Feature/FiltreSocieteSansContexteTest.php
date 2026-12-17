<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * TenantScope : sans société en contexte (compte connecté sans société
 * principale ni dossier ouvert), le filtre disparaissait et les requêtes
 * renvoyaient les données de toutes les sociétés. Elles ne renvoient plus
 * rien, sauf pour la console / les intégrations (personne de connecté) et le
 * Super Admin.
 */
class FiltreSocieteSansContexteTest extends TestCase
{
    use DatabaseTransactions;

    private Company $a;
    private Company $b;
    private User $createur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        $this->createur = User::factory()->create(['role' => null]);
        $this->a = Company::create(['company_name' => 'SCOPE A', 'activity' => 'T', 'juridique_form' => 'SA', 'email_adresse' => 'scope-a@test.ci', 'user_id' => $this->createur->id]);
        $this->b = Company::create(['company_name' => 'SCOPE B', 'activity' => 'T', 'juridique_form' => 'SA', 'email_adresse' => 'scope-b@test.ci', 'user_id' => $this->createur->id]);

        foreach ([$this->a, $this->b] as $c) {
            $ex = ExerciceComptable::withoutTenant()->create(['company_id' => $c->id, 'user_id' => $this->createur->id, 'intitule' => 'EX',
                'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0]);
            $j = CodeJournal::withoutTenant()->create(['company_id' => $c->id, 'user_id' => $this->createur->id, 'code_journal' => 'OD', 'intitule' => 'Divers', 'traitement_analytique' => 0]);
            $compte = PlanComptable::withoutTenant()->create(['company_id' => $c->id, 'user_id' => $this->createur->id, 'numero_de_compte' => '601100', 'intitule' => 'Achats']);
            EcritureComptable::withoutTenant()->create(['date' => '2026-03-01', 'n_saisie' => 'P-' . $c->id, 'description_operation' => 'X',
                'code_journal_id' => $j->id, 'plan_comptable_id' => $compte->id, 'debit' => 10, 'credit' => 0, 'plan_analytique' => 0,
                'company_id' => $c->id, 'user_id' => $this->createur->id, 'exercices_comptables_id' => $ex->id, 'statut' => 'approved']);
        }
    }

    public function test_connecte_sans_societe_ne_voit_rien(): void
    {
        $sansSociete = User::factory()->create(['role' => null, 'company_id' => null]);
        Auth::setUser($sansSociete);

        $this->assertSame(0, EcritureComptable::count());
        $this->assertSame(0, PlanComptable::count());
        $this->assertSame(0, ExerciceComptable::count());
    }

    public function test_api_mobile_la_societe_vient_de_l_en_tete_verifie(): void
    {
        // Membre d'un cabinet : pas de société principale, rattaché à B.
        $membre = User::factory()->create(['role' => null, 'company_id' => null]);
        \DB::table('company_user')->insert(['company_id' => $this->b->id, 'user_id' => $membre->id, 'role' => 'collaborateur']);
        Sanctum::actingAs($membre);

        // L'en-tête vérifié fixe la société : les exercices de B, et eux seuls.
        $this->getJson('/api/v1/exercices', ['X-Company-Id' => $this->b->id])->assertOk()->assertJsonCount(1)
            ->assertJsonPath('0.company_id', $this->b->id);
        // Une société à laquelle il n'a pas droit : refusée.
        $this->getJson('/api/v1/exercices', ['X-Company-Id' => $this->a->id])->assertForbidden();
        // Sans en-tête ni société principale : rien.
        $this->getJson('/api/v1/exercices')->assertOk()->assertJsonCount(0);
    }

    public function test_avec_une_societe_en_contexte_le_filtre_s_applique(): void
    {
        $this->actingAs($this->createur)->withSession(['current_company_id' => $this->a->id]);
        session(['current_company_id' => $this->a->id]);

        $this->assertSame([$this->a->id], EcritureComptable::pluck('company_id')->map(fn ($id) => (int) $id)->unique()->values()->all());
    }

    public function test_console_integrations_et_super_admin_voient_tout(): void
    {
        // Personne de connecté : console, file d'attente, intégration à clé.
        $this->assertFalse(Auth::check());
        $this->assertSame(2, EcritureComptable::whereIn('company_id', [$this->a->id, $this->b->id])->count());

        // Super Admin hors bascule : sa console est faite pour tout voir.
        Auth::setUser(User::factory()->create(['role' => 'super_admin', 'company_id' => null]));
        $this->assertSame(2, EcritureComptable::whereIn('company_id', [$this->a->id, $this->b->id])->count());
    }

    public function test_mon_espace_compte_les_ecritures_du_dossier_vise_pas_celui_ouvert(): void
    {
        // Dossier A ouvert en session, suppression de B demandée depuis Mon
        // Espace : B contient une écriture, la suppression doit être refusée.
        $this->actingAs($this->createur)->withSession(['current_company_id' => $this->a->id])
            ->delete(route('accountant.space.company.destroy', $this->b->id))
            ->assertRedirect()->assertSessionHas('error');

        $this->assertNotNull(Company::find($this->b->id));
        $this->assertSame(1, EcritureComptable::withoutTenant()->where('company_id', $this->b->id)->count());
    }
}
