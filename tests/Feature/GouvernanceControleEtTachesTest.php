<?php

namespace Tests\Feature;

use App\Models\AdminTask;
use App\Models\Approval;
use App\Models\ArchivedRecord;
use App\Models\AuditLog;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\PlanTiers;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Gouvernance : « Contrôle & audit » (journal lisible, IA, éléments supprimés)
 * et « Tâches & validations » (mes tâches, tâches confiées, validations).
 * Chaque entreprise ne voit et ne touche que ce qui est à elle.
 */
class GouvernanceControleEtTachesTest extends TestCase
{
    use DatabaseTransactions;

    private User $adminA;
    private User $adminB;
    private User $comptableA;
    private Company $a;
    private Company $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        [$this->adminA, $this->a] = $this->entreprise('ALPHA');
        [$this->adminB, $this->b] = $this->entreprise('BETA');
        $this->comptableA = User::factory()->create([
            'role' => 'comptable', 'company_id' => $this->a->id, 'name' => 'Awa', 'last_name' => 'Koné',
            'habilitations' => ['tasks.view_daily' => '1'],
        ]);
    }

    private function entreprise(string $nom): array
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin', 'last_name' => $nom]);
        $societe = Company::create([
            'company_name' => $nom . ' SARL', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => strtolower($nom) . '@test.ci', 'user_id' => $admin->id, 'account_digits' => 8,
        ]);
        $admin->update(['company_id' => $societe->id]);

        return [$admin->fresh(), $societe];
    }

    private function comme(User $u, Company $c)
    {
        return $this->actingAs($u)->withSession(['current_company_id' => $c->id]);
    }

    private function ecriture(Company $c, User $u, string $numero): EcritureComptable
    {
        $exercice = ExerciceComptable::create([
            'company_id' => $c->id, 'user_id' => $u->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        $journal = CodeJournal::create(['company_id' => $c->id, 'user_id' => $u->id, 'code_journal' => 'OD', 'intitule' => 'OD', 'traitement_analytique' => 0]);
        $compte = PlanComptable::create(['company_id' => $c->id, 'user_id' => $u->id, 'numero_de_compte' => '60110000', 'intitule' => 'ACHATS']);

        return EcritureComptable::create([
            'date' => '2026-03-01', 'n_saisie' => $numero, 'description_operation' => 'Achat ' . $numero, 'reference_piece' => 'R1',
            'plan_comptable_id' => $compte->id, 'code_journal_id' => $journal->id, 'debit' => 1000, 'credit' => 0,
            'plan_analytique' => 0, 'company_id' => $c->id, 'user_id' => $u->id,
            'exercices_comptables_id' => $exercice->id, 'statut' => 'pending',
        ]);
    }

    private function demande(EcritureComptable $e, User $par): Approval
    {
        return Approval::create([
            'approvable_type' => EcritureComptable::class, 'approvable_id' => $e->id, 'type' => 'accounting_entry',
            'status' => 'pending', 'requested_by' => $par->id, 'data' => ['n_saisie' => $e->n_saisie],
        ]);
    }

    // ───────────── Contrôle & audit ─────────────

    public function test_le_journal_ne_montre_que_l_entreprise_consultee(): void
    {
        AuditLog::create(['company_id' => $this->a->id, 'user_id' => $this->adminA->id, 'action' => 'IMPORT', 'description' => 'Importation du fichier ALPHA-JANVIER']);
        AuditLog::create(['company_id' => $this->b->id, 'user_id' => $this->adminB->id, 'action' => 'IMPORT', 'description' => 'Importation du fichier BETA-SECRET']);

        $this->comme($this->adminA, $this->a)->get(route('admin.controle'))
            ->assertOk()
            ->assertSee('ALPHA-JANVIER')
            ->assertDontSee('BETA-SECRET');

        // L'export suit la même règle.
        $this->comme($this->adminA, $this->a)->get(route('admin.controle.export'))->assertOk();
    }

    public function test_le_journal_parle_francais_avec_avant_apres(): void
    {
        $this->comme($this->adminA, $this->a)->get(route('admin.controle'));
        $tiers = PlanTiers::create(['numero_de_tiers' => '411SOTRA', 'intitule' => 'SOTRA SA', 'type_de_tiers' => 'Client', 'user_id' => $this->adminA->id, 'company_id' => $this->a->id]);
        $tiers->update(['intitule' => 'SOTRA Abidjan']);

        $page = $this->comme($this->adminA, $this->a)->get(route('admin.controle'))->assertOk();

        $page->assertSee('a créé le tiers 411SOTRA — SOTRA SA', false)
            ->assertSee('a modifié le tiers 411SOTRA — SOTRA Abidjan', false)
            ->assertSee('Intitulé')
            ->assertSee('SOTRA Abidjan')
            ->assertDontSeeText('PlanTiers')
            ->assertDontSee('App\\Models', false)
            ->assertDontSee('{"old"', false);
    }

    public function test_le_filtre_utilisateur_ignore_un_membre_d_une_autre_entreprise(): void
    {
        AuditLog::create(['company_id' => $this->a->id, 'user_id' => $this->adminA->id, 'action' => 'IMPORT', 'description' => 'Trace ALPHA visible']);

        // Filtrer sur l'admin de B ne vide pas la liste et ne révèle rien de B.
        $this->comme($this->adminA, $this->a)->get(route('admin.controle', ['utilisateur' => $this->adminB->id]))
            ->assertOk()
            ->assertSee('Trace ALPHA visible')
            ->assertDontSee('Admin BETA');
    }

    public function test_l_onglet_ia_affiche_un_etat_vide_sans_service(): void
    {
        $page = $this->comme($this->adminA, $this->a)->get(route('admin.controle', ['onglet' => 'ia']))->assertOk();

        if (!class_exists(\App\Services\IA\AuditIa::class)) {
            $page->assertSee("Pas encore d'indicateurs IA", false);
        }
    }

    public function test_les_elements_supprimes_restent_cloisonnes(): void
    {
        foreach ([[$this->a, 'Compte ALPHA supprimé'], [$this->b, 'Compte BETA supprimé']] as [$c, $libelle]) {
            ArchivedRecord::create([
                'company_id' => $c->id, 'model_type' => PlanComptable::class, 'model_id' => 1, 'label' => $libelle,
                'data' => ['numero_de_compte' => '601', 'intitule' => $libelle], 'deleted_at' => now(), 'expires_at' => now()->addDays(30),
            ]);
        }

        $this->comme($this->adminA, $this->a)->get(route('admin.controle', ['onglet' => 'supprimes']))
            ->assertOk()
            ->assertSee('Compte ALPHA supprimé')
            ->assertDontSee('Compte BETA supprimé');
    }

    public function test_les_anciennes_adresses_renvoient_vers_les_onglets(): void
    {
        $c = $this->comme($this->adminA, $this->a);
        $c->get('/admin/audit')->assertRedirect(route('admin.controle', ['onglet' => 'journal']));
        $c->get('/admin/ia-dashboard')->assertRedirect(route('admin.controle', ['onglet' => 'ia']));
        $c->get('/admin/archives')->assertRedirect(route('admin.controle', ['onglet' => 'supprimes']));
        $c->get('/admin/tasks/assign')->assertRedirect(route('admin.taches', ['onglet' => 'confiees']));
        $c->get('/admin/tasks/daily')->assertRedirect(route('admin.taches', ['onglet' => 'mes-taches']));
        $c->get('/admin/approvals')->assertRedirect(route('admin.taches', ['onglet' => 'validations']));
    }

    public function test_le_comptable_sans_habilitation_audit_est_refuse(): void
    {
        $this->comme($this->comptableA, $this->a)->get(route('admin.controle'))->assertForbidden();
    }

    // ───────────── Tâches & validations ─────────────

    public function test_on_ne_confie_une_tache_qu_a_un_membre_de_l_entreprise(): void
    {
        $this->comme($this->adminA, $this->a)->post(route('admin.tasks.store'), [
            'title' => 'Tâche pirate', 'assigned_to' => [$this->adminB->id], 'priority' => 'medium',
        ])->assertSessionHasErrors('assigned_to.0');
        $this->assertDatabaseMissing('admin_tasks', ['title' => 'Tâche pirate']);

        $this->comme($this->adminA, $this->a)->post(route('admin.tasks.store'), [
            'title' => 'Rapprochement bancaire', 'assigned_to' => [$this->comptableA->id], 'priority' => 'high',
        ])->assertRedirect(route('admin.taches', ['onglet' => 'confiees']));

        $tache = AdminTask::where('title', 'Rapprochement bancaire')->firstOrFail();
        $this->assertSame($this->a->id, (int) $tache->company_id);
        $this->assertTrue($tache->assignees->contains($this->comptableA));
    }

    public function test_le_comptable_fait_avancer_sa_tache(): void
    {
        $tache = AdminTask::create(['title' => 'Saisir les factures', 'assigned_by' => $this->adminA->id, 'company_id' => $this->a->id, 'status' => 'pending', 'priority' => 'medium']);
        $tache->assignees()->attach($this->comptableA->id);

        $this->comme($this->comptableA, $this->a)->get(route('admin.taches'))
            ->assertOk()->assertSee('Saisir les factures');

        $this->comme($this->comptableA, $this->a)->patch(route('admin.tasks.statut', $tache->id), ['statut' => 'in_progress'])->assertRedirect();
        $this->assertSame('in_progress', $tache->fresh()->status);

        $this->comme($this->comptableA, $this->a)->patch(route('admin.tasks.statut', $tache->id), ['statut' => 'completed'])->assertRedirect();
        $this->assertSame('completed', $tache->fresh()->status);
        $this->assertNotNull($tache->fresh()->completed_at);
    }

    public function test_les_taches_d_une_autre_entreprise_sont_invisibles_et_intouchables(): void
    {
        $tacheB = AdminTask::create(['title' => 'Secret BETA', 'assigned_by' => $this->adminB->id, 'company_id' => $this->b->id, 'status' => 'pending', 'priority' => 'urgent']);
        $tacheB->assignees()->attach($this->adminA->id);

        $this->comme($this->adminA, $this->a)->get(route('admin.taches', ['onglet' => 'mes-taches']))
            ->assertOk()->assertDontSee('Secret BETA');

        $this->comme($this->adminA, $this->a)->patch(route('admin.tasks.statut', $tacheB->id), ['statut' => 'completed'])->assertNotFound();
        $this->comme($this->adminA, $this->a)->delete(route('admin.tasks.destroy', $tacheB->id))->assertNotFound();
        $this->assertDatabaseHas('admin_tasks', ['id' => $tacheB->id, 'status' => 'pending']);
    }

    public function test_les_validations_sont_cloisonnees(): void
    {
        $demandeA = $this->demande($this->ecriture($this->a, $this->comptableA, 'PA1'), $this->comptableA);
        $demandeB = $this->demande($this->ecriture($this->b, $this->adminB, 'PB1'), $this->adminB);

        $this->comme($this->adminA, $this->a)->get(route('admin.taches', ['onglet' => 'validations']))
            ->assertOk()->assertSee('N° PA1')->assertDontSee('N° PB1');

        $this->comme($this->adminA, $this->a)->post(route('admin.approvals.approve', $demandeB->id))->assertNotFound();
        $this->comme($this->adminA, $this->a)->post(route('admin.approvals.reject', $demandeB->id), ['comment' => 'x'])->assertNotFound();
        $this->comme($this->adminA, $this->a)->getJson(route('admin.approvals.details', $demandeB->id))->assertNotFound();
        $this->assertSame('pending', $demandeB->fresh()->status);

        $this->comme($this->adminA, $this->a)->getJson(route('admin.approvals.details', $demandeA->id))
            ->assertOk()->assertJsonPath('success', true)->assertJsonCount(1, 'ecritures');

        $this->comme($this->adminA, $this->a)->post(route('admin.approvals.reject', $demandeA->id), ['comment' => 'Comptes incorrects', 'precision' => 'Utiliser le 6052'])
            ->assertRedirect();
        $this->assertSame('rejected', $demandeA->fresh()->status);
        $this->assertSame('Comptes incorrects : Utiliser le 6052', $demandeA->fresh()->comment);
    }
}
