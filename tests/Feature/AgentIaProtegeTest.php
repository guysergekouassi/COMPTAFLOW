<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * POST /api/v1/agent/execute (grand livre, balance de l'assistant IA).
 *
 * Avant : aucune authentification, et la société se choisissait par un
 * paramètre libre (company_id ou un bout de nom) : n'importe qui sur Internet
 * obtenait le grand livre ou la balance de n'importe quelle société.
 *
 * Maintenant : jeton Sanctum obligatoire, société prise dans le contexte de
 * l'utilisateur (X-Company-Id vérifié ou société du compte), et toute autre
 * société demandée est refusée.
 */
class AgentIaProtegeTest extends TestCase
{
    use DatabaseTransactions;

    private User $userA;
    private Company $societeA;
    private Company $societeB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        // Aucun appel réseau, quoi qu'il arrive.
        Http::preventStrayRequests();
        Http::fake();

        $this->userA = User::factory()->create(['role' => 'admin']);
        $this->societeA = Company::create(['company_name' => 'ALPHA SARL', 'activity' => 'Test', 'juridique_form' => 'SARL', 'email_adresse' => 'alpha@test.ci', 'user_id' => $this->userA->id]);
        $this->userA->update(['company_id' => $this->societeA->id]);

        $userB = User::factory()->create(['role' => 'admin']);
        $this->societeB = Company::create(['company_name' => 'BETA SA', 'activity' => 'Test', 'juridique_form' => 'SA', 'email_adresse' => 'beta@test.ci', 'user_id' => $userB->id]);
        $userB->update(['company_id' => $this->societeB->id]);

        foreach ([[$this->societeA, $this->userA], [$this->societeB, $userB]] as [$societe, $user]) {
            $exercice = ExerciceComptable::withoutGlobalScopes()->create([
                'company_id' => $societe->id, 'user_id' => $user->id, 'intitule' => 'EXERCICE 2026',
                'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
            ]);
            $journal = CodeJournal::withoutGlobalScopes()->create(['company_id' => $societe->id, 'user_id' => $user->id, 'code_journal' => 'OD', 'intitule' => 'OD', 'traitement_analytique' => 0]);
            $c601 = PlanComptable::withoutGlobalScopes()->create(['company_id' => $societe->id, 'user_id' => $user->id, 'numero_de_compte' => '601100', 'intitule' => 'Achats']);
            $c401 = PlanComptable::withoutGlobalScopes()->create(['company_id' => $societe->id, 'user_id' => $user->id, 'numero_de_compte' => '401100', 'intitule' => 'Fournisseurs']);
            foreach ([[$c601, 1234.56, 0], [$c401, 0, 1234.56]] as [$compte, $d, $c]) {
                EcritureComptable::withoutGlobalScopes()->create([
                    'company_id' => $societe->id, 'user_id' => $user->id, 'n_saisie' => 'P1', 'date' => '2026-03-01',
                    'description_operation' => 'Achat', 'code_journal_id' => $journal->id, 'exercices_comptables_id' => $exercice->id,
                    'plan_comptable_id' => $compte->id, 'debit' => $d, 'credit' => $c, 'statut' => 'approved',
                ]);
            }
        }
    }

    private function corps(string $action, array $payload = []): array
    {
        return ['action' => $action, 'payload' => $payload + ['date_debut' => '2026-01-01', 'date_fin' => '2026-12-31']];
    }

    private function previews(): array
    {
        return glob(public_path('previews/ia_*')) ?: [];
    }

    public function test_sans_jeton_l_agent_refuse_et_ne_genere_rien(): void
    {
        $avant = $this->previews();

        $this->postJson('/api/v1/agent/execute', $this->corps('generate_grand_livre', ['company_id' => $this->societeB->id]))
            ->assertUnauthorized();
        $this->postJson('/api/v1/agent/execute', $this->corps('generate_balance', ['company_name' => 'BETA']))
            ->assertUnauthorized();

        $this->assertSame($avant, $this->previews());
    }

    public function test_une_autre_societe_demandee_dans_la_requete_est_refusee(): void
    {
        Sanctum::actingAs($this->userA);

        foreach (['generate_grand_livre', 'generate_balance'] as $action) {
            $this->postJson('/api/v1/agent/execute', $this->corps($action, ['company_id' => $this->societeB->id]))
                ->assertForbidden()->assertJsonPath('error', 'Accès refusé à cette entreprise.');
            $this->postJson('/api/v1/agent/execute', $this->corps($action, ['company_name' => 'BETA']))
                ->assertForbidden();
        }
    }

    public function test_une_autre_societe_dans_l_en_tete_est_refusee(): void
    {
        Sanctum::actingAs($this->userA);

        $this->postJson('/api/v1/agent/execute', $this->corps('generate_balance'), ['X-Company-Id' => $this->societeB->id])
            ->assertForbidden();
    }

    public function test_l_utilisateur_connecte_obtient_le_grand_livre_et_la_balance_de_sa_societe(): void
    {
        Sanctum::actingAs($this->userA);

        foreach (['generate_grand_livre', 'generate_balance'] as $action) {
            $reponse = $this->postJson('/api/v1/agent/execute', $this->corps($action));
            $reponse->assertOk()->assertJsonPath('success', true);
            $this->assertNotEmpty($reponse->json('url'));

            // Même chose en nommant sa propre société.
            $this->postJson('/api/v1/agent/execute', $this->corps($action, ['company_id' => $this->societeA->id]))
                ->assertOk();
        }
    }

    public function test_dates_obligatoires_et_action_inconnue(): void
    {
        Sanctum::actingAs($this->userA);

        $this->postJson('/api/v1/agent/execute', ['action' => 'generate_balance', 'payload' => []])
            ->assertStatus(422)->assertJsonPath('error', 'La date de début est obligatoire.');
        $this->postJson('/api/v1/agent/execute', $this->corps('supprimer_tout'))
            ->assertStatus(400);
    }
}
