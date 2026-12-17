<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\ExerciceComptable;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Recherche d'un compte par son e-mail : on ne doit pas pouvoir, sans être
 * administrateur ni même connecté, savoir si une adresse a un compte ni lire
 * les exercices de sa société.
 */
class RechercheParEmailTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private User $cible;
    private Company $societe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->societe = Company::create(['company_name' => 'Annuaire', 'activity' => 'T', 'juridique_form' => 'SA', 'email_adresse' => 'annuaire@test.ci', 'user_id' => $this->admin->id]);
        $this->admin->update(['company_id' => $this->societe->id]);
        $this->cible = User::factory()->create(['role' => 'admin', 'email_adresse' => 'cible@test.ci']);
        $autre = Company::create(['company_name' => 'Cible', 'activity' => 'T', 'juridique_form' => 'SA', 'email_adresse' => 'cible-sa@test.ci', 'user_id' => $this->cible->id]);
        $this->cible->update(['company_id' => $autre->id]);
        ExerciceComptable::create(['company_id' => $autre->id, 'user_id' => $this->cible->id, 'intitule' => 'EX CIBLE',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0]);
    }

    public function test_mon_espace_recherche_par_email_reservee_aux_administrateurs(): void
    {
        // Simple collaborateur : rien n'administre, refusé.
        $membre = User::factory()->create(['role' => null, 'company_id' => $this->societe->id]);
        $this->actingAs($membre)->getJson('/mon-espace/user-by-email?email=cible@test.ci')
            ->assertForbidden()->assertJsonPath('found', false);

        // Administrateur : la recherche sert à affecter un collaborateur.
        $this->actingAs($this->admin)->getJson('/mon-espace/user-by-email?email=cible@test.ci')
            ->assertOk()->assertJsonPath('found', true)->assertJsonPath('user.id', $this->cible->id)
            ->assertJsonMissingPath('user.role');
    }

    public function test_exercices_par_email_exige_une_connexion_et_sa_propre_adresse(): void
    {
        // Sans connexion : plus de réponse, ni sur l'existence du compte ni sur ses exercices.
        $this->getJson('/api/v1/exercices/by-email/cible@test.ci')->assertUnauthorized();

        // Connecté, l'adresse d'un autre répond comme une adresse inconnue.
        Sanctum::actingAs($this->admin);
        $autre = $this->getJson('/api/v1/exercices/by-email/cible@test.ci')->assertNotFound();
        $inconnue = $this->getJson('/api/v1/exercices/by-email/personne@test.ci')->assertNotFound();
        $this->assertSame($inconnue->json(), $autre->json());

        // Sa propre adresse : ses exercices.
        ExerciceComptable::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'intitule' => 'EX MOI',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0]);
        $this->getJson('/api/v1/exercices/by-email/' . $this->admin->email_adresse)
            ->assertOk()->assertJsonPath('0.intitule', 'EX MOI');
    }
}
