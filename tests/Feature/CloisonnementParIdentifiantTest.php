<?php

namespace Tests\Feature;

use App\Models\AdminTask;
use App\Models\Approval;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\RapportBalanceAnalytique;
use App\Models\RapportGrandLivreAnalytique;
use App\Models\User;
use App\Models\tresoreries\Tresoreries;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Accès à un autre dossier par identifiant (IDOR) : il suffisait de changer
 * un entier dans l'adresse pour supprimer le rapport analytique, la
 * trésorerie, la tâche ou la demande de validation d'une autre société, ou
 * pour imputer une ligne sur le compte d'une autre société. Tout est filtré
 * par la société consultée : 404 (ou refus de validation) sinon.
 */
class CloisonnementParIdentifiantTest extends TestCase
{
    use DatabaseTransactions;

    private User $adminA;
    private User $adminB;
    private Company $a;
    private Company $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        $this->adminA = User::factory()->create(['role' => 'admin']);
        $this->adminB = User::factory()->create(['role' => 'admin']);
        $this->a = Company::create(['company_name' => 'IDOR A', 'activity' => 'T', 'juridique_form' => 'SA', 'email_adresse' => 'idor-a@test.ci', 'user_id' => $this->adminA->id]);
        $this->b = Company::create(['company_name' => 'IDOR B', 'activity' => 'T', 'juridique_form' => 'SA', 'email_adresse' => 'idor-b@test.ci', 'user_id' => $this->adminB->id]);
        $this->adminA->update(['company_id' => $this->a->id]);
        $this->adminB->update(['company_id' => $this->b->id]);
    }

    private function enA()
    {
        return $this->actingAs($this->adminA)->withSession(['current_company_id' => $this->a->id]);
    }

    private function referentiel(Company $c, User $u): array
    {
        $ex = ExerciceComptable::create(['company_id' => $c->id, 'user_id' => $u->id, 'intitule' => 'EX 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0]);
        $j = CodeJournal::create(['company_id' => $c->id, 'user_id' => $u->id, 'code_journal' => 'OD', 'intitule' => 'Divers', 'traitement_analytique' => 0]);
        $c6 = PlanComptable::create(['company_id' => $c->id, 'user_id' => $u->id, 'numero_de_compte' => '601100', 'intitule' => 'Achats']);
        $c4 = PlanComptable::create(['company_id' => $c->id, 'user_id' => $u->id, 'numero_de_compte' => '401100', 'intitule' => 'Fournisseurs']);

        return [$ex, $j, $c6, $c4];
    }

    private function ligne(Company $c, User $u, array $ref, PlanComptable $compte, float $d, float $cr, string $n = 'P1'): EcritureComptable
    {
        return EcritureComptable::withoutGlobalScopes()->create(['date' => '2026-03-01', 'n_saisie' => $n, 'description_operation' => 'Achat',
            'code_journal_id' => $ref[1]->id, 'plan_comptable_id' => $compte->id, 'debit' => $d, 'credit' => $cr,
            'plan_analytique' => 0, 'company_id' => $c->id, 'user_id' => $u->id,
            'exercices_comptables_id' => $ref[0]->id, 'statut' => 'approved']);
    }

    public function test_rapports_analytiques_d_une_autre_societe_ne_se_suppriment_pas(): void
    {
        $balance = RapportBalanceAnalytique::create(['company_id' => $this->b->id, 'user_id' => $this->adminB->id, 'format' => 'pdf', 'fichier' => 'b.pdf']);
        $gl = RapportGrandLivreAnalytique::create(['company_id' => $this->b->id, 'user_id' => $this->adminB->id, 'format' => 'pdf', 'fichier' => 'gl.pdf']);

        $this->enA()->delete('/analytique/balance/' . $balance->id)->assertNotFound();
        $this->enA()->delete('/analytique/grand-livre/' . $gl->id)->assertNotFound();
        $this->assertNotNull(RapportBalanceAnalytique::find($balance->id));
        $this->assertNotNull(RapportGrandLivreAnalytique::find($gl->id));

        // Les siens, eux, se suppriment.
        $mien = RapportBalanceAnalytique::create(['company_id' => $this->a->id, 'user_id' => $this->adminA->id, 'format' => 'pdf', 'fichier' => 'a.pdf']);
        $this->enA()->delete('/analytique/balance/' . $mien->id)->assertRedirect();
        $this->assertNull(RapportBalanceAnalytique::find($mien->id));
    }

    public function test_tresorerie_d_une_autre_societe(): void
    {
        [, , , $c4B] = $this->referentiel($this->b, $this->adminB);
        $treso = Tresoreries::create(['code_journal' => 'BQB', 'intitule' => 'Banque B', 'compte_de_contrepartie' => $c4B->id,
            'user_id' => $this->adminB->id, 'company_id' => $this->b->id]);

        $this->enA()->delete('/tresorerie/' . $treso->id)->assertNotFound();
        $this->enA()->put('/tresorerie/' . $treso->id, ['code_journal' => 'PIRATE', 'intitule' => 'X', 'compte_de_contrepartie' => '401100'])->assertNotFound();
        $this->assertSame('BQB', $treso->fresh()->code_journal);
    }

    public function test_modifier_une_ligne_avec_le_compte_d_une_autre_societe_est_refuse(): void
    {
        $refA = $this->referentiel($this->a, $this->adminA);
        $refB = $this->referentiel($this->b, $this->adminB);
        $ligneA = $this->ligne($this->a, $this->adminA, $refA, $refA[2], 1000, 0);
        $this->ligne($this->a, $this->adminA, $refA, $refA[3], 0, 1000);
        $ligneB = $this->ligne($this->b, $this->adminB, $refB, $refB[2], 500, 0);

        $donnees = fn (PlanComptable $compte) => ['date' => '2026-03-01', 'description_operation' => 'Achat',
            'compte_general' => $compte->id, 'plan_analytique' => 0, 'debit' => 1000, 'credit' => 0];

        // Compte de B sur une ligne de A : refusé par la validation.
        $this->enA()->put('/accounting_entry_real_goupes/' . $ligneA->id, $donnees($refB[2]))->assertSessionHasErrors('compte_general');
        $this->enA()->put('/plan_comptable_ecritures/' . $ligneA->id, $donnees($refB[2]))->assertSessionHasErrors('compte_general');
        $this->enA()->put('/plan_tiers_ecritures/' . $ligneA->id, $donnees($refB[2]))->assertSessionHasErrors('compte_general');
        $this->assertSame($refA[2]->id, (int) $ligneA->fresh()->plan_comptable_id);

        // Ligne de B : n'existe pas pour A.
        $this->enA()->put('/accounting_entry_real_goupes/' . $ligneB->id, $donnees($refA[2]))->assertNotFound();
        $this->assertSame($refB[2]->id, (int) EcritureComptable::withoutGlobalScopes()->find($ligneB->id)->plan_comptable_id);

        // Modèle de saisie avec un compte de B : refusé.
        $this->enA()->postJson('/ecriture-modeles', ['nom' => 'M', 'lignes' => [['plan_comptable_id' => $refB[2]->id, 'debit' => 1]]])
            ->assertStatus(422);
    }

    public function test_api_mobile_validations_et_taches_d_une_autre_societe(): void
    {
        $refB = $this->referentiel($this->b, $this->adminB);
        $ligneB = $this->ligne($this->b, $this->adminB, $refB, $refB[2], 500, 0);
        $ligneB->update(['statut' => 'pending']);
        $demandeB = Approval::create(['approvable_type' => EcritureComptable::class, 'approvable_id' => $ligneB->id,
            'type' => 'accounting_entry', 'status' => 'pending', 'requested_by' => $this->adminB->id, 'data' => ['n_saisie' => 'P1']]);

        $membreB = User::factory()->create(['company_id' => $this->b->id, 'role' => null]);
        $tacheB = AdminTask::create(['title' => 'Tâche B', 'assigned_by' => $this->adminB->id, 'company_id' => $this->b->id, 'status' => 'pending', 'priority' => 'medium']);
        $tacheB->assignees()->attach($this->adminA->id); // même s'il y figure, elle n'est pas de son dossier

        Sanctum::actingAs($this->adminA);

        $this->getJson('/api/v1/approvals')->assertOk()->assertJsonMissing(['id' => $demandeB->id]);
        $this->postJson('/api/v1/approvals/' . $demandeB->id . '/handle', ['status' => 'approved'])->assertNotFound();
        $this->assertSame('pending', $demandeB->fresh()->status);
        $this->assertSame('pending', EcritureComptable::withoutGlobalScopes()->find($ligneB->id)->statut);

        $this->deleteJson('/api/v1/tasks/' . $tacheB->id)->assertNotFound();
        $this->postJson('/api/v1/tasks/' . $tacheB->id . '/complete')->assertNotFound();
        $this->assertNotNull(AdminTask::find($tacheB->id));

        // Confier une tâche à quelqu'un d'une autre société : refusé.
        $this->postJson('/api/v1/tasks', ['title' => 'T', 'assigned_to' => [$membreB->id], 'priority' => 'low'])
            ->assertStatus(422)->assertJsonValidationErrors('assigned_to.0');

        // Suppression générique du référentiel d'une autre société.
        $this->deleteJson('/api/v1/accounting/plan-comptable/' . $refB[3]->id)->assertNotFound();
        $this->assertNotNull(PlanComptable::withoutGlobalScopes()->find($refB[3]->id));
    }
}
