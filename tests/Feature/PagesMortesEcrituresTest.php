<?php

namespace Tests\Feature;

use App\Models\Approval;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\User;
use App\Scopes\UserIsolationScope;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Deux pages mortes :
 *  - modifier une écriture depuis une validation renvoyait vers
 *    route('approvals'), qui n'existe pas : erreur 500 alors que l'écriture
 *    était déjà enregistrée (un nouvel essai la dupliquait) ;
 *  - la fiche d'une écriture était introuvable pour un membre de cabinet dans
 *    un dossier qui n'est pas sa société principale.
 */
class PagesMortesEcrituresTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $societe;
    private ExerciceComptable $exercice;
    private CodeJournal $journal;
    private PlanComptable $achats;
    private PlanComptable $fournisseurs;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        UserIsolationScope::oublier();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->societe = Company::create(['company_name' => 'Dossier', 'activity' => 'T', 'juridique_form' => 'SA', 'email_adresse' => 'dossier@test.ci', 'user_id' => $this->admin->id]);
        $this->admin->update(['company_id' => $this->societe->id]);
        $this->exercice = ExerciceComptable::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id,
            'intitule' => 'EX 2026', 'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0]);
        $this->journal = CodeJournal::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'code_journal' => 'OD', 'intitule' => 'Divers', 'traitement_analytique' => 0]);
        $this->achats = PlanComptable::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'numero_de_compte' => '601100', 'intitule' => 'Achats']);
        $this->fournisseurs = PlanComptable::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'numero_de_compte' => '401100', 'intitule' => 'Fournisseurs']);
    }

    private function ligne(PlanComptable $compte, $debit, $credit, string $piece, string $statut = 'approved'): EcritureComptable
    {
        return EcritureComptable::withoutGlobalScopes()->create(['date' => '2026-03-01', 'n_saisie' => $piece,
            'n_saisie_user' => $piece, 'description_operation' => 'Achat', 'code_journal_id' => $this->journal->id,
            'plan_comptable_id' => $compte->id, 'debit' => $debit, 'credit' => $credit, 'plan_analytique' => 0,
            'company_id' => $this->societe->id, 'user_id' => $this->admin->id,
            'exercices_comptables_id' => $this->exercice->id, 'statut' => $statut]);
    }

    public function test_modifier_depuis_une_validation_renvoie_vers_les_validations_sans_doublon(): void
    {
        $l1 = $this->ligne($this->achats, 1000, 0, 'U-1', 'pending');
        $this->ligne($this->fournisseurs, 0, 1000, 'U-1', 'pending');
        $demande = Approval::create(['approvable_type' => EcritureComptable::class, 'approvable_id' => $l1->id,
            'type' => 'accounting_entry', 'status' => 'pending', 'requested_by' => $this->admin->id, 'data' => ['n_saisie' => 'U-1']]);

        $lignes = fn ($credit) => [
            ['code_journal_id' => $this->journal->id, 'exercices_comptables_id' => $this->exercice->id, 'date' => '2026-03-02',
                'description_operation' => 'Achat corrigé', 'plan_comptable_id' => $this->achats->id, 'debit' => 1200, 'credit' => 0],
            ['code_journal_id' => $this->journal->id, 'exercices_comptables_id' => $this->exercice->id, 'date' => '2026-03-02',
                'description_operation' => 'Achat corrigé', 'plan_comptable_id' => $this->fournisseurs->id, 'debit' => 0, 'credit' => $credit],
        ];
        $session = ['current_company_id' => $this->societe->id, 'current_exercice_id' => $this->exercice->id];

        // Déséquilibrée : refusée, rien n'est supprimé (contrôle commun).
        $this->actingAs($this->admin)->withSession($session)
            ->postJson('/ecritures/update-approval', ['approval_id' => $demande->id, 'ecritures' => $lignes(1100)])
            ->assertStatus(422);
        $this->assertSame(2, EcritureComptable::withoutGlobalScopes()->where('company_id', $this->societe->id)->count());

        // Équilibrée : enregistrée, et la redirection mène aux validations (plus de 500).
        $this->actingAs($this->admin)->withSession($session)
            ->postJson('/ecritures/update-approval', ['approval_id' => $demande->id, 'ecritures' => $lignes(1200)])
            ->assertOk()->assertJsonPath('success', true)
            ->assertJsonPath('redirect', route('admin.taches', ['onglet' => 'validations']));
        $this->assertSame(2, EcritureComptable::withoutGlobalScopes()->where('company_id', $this->societe->id)->count());
        $this->assertSame('approved', $demande->fresh()->status);

        // Rejouée : refusée (demande traitée, ses anciennes lignes remplacées), aucun doublon.
        $rejouee = $this->actingAs($this->admin)->withSession($session)
            ->postJson('/ecritures/update-approval', ['approval_id' => $demande->id, 'ecritures' => $lignes(1200)]);
        $this->assertContains($rejouee->status(), [404, 422]);
        $this->assertSame(2, EcritureComptable::withoutGlobalScopes()->where('company_id', $this->societe->id)->count());
    }

    public function test_fiche_d_une_ecriture_d_un_dossier_confie(): void
    {
        $ligne = $this->ligne($this->achats, 1000, 0, 'F-1');
        $this->ligne($this->fournisseurs, 0, 1000, 'F-1');

        // Membre de cabinet : sa société principale est ailleurs, le dossier lui est confié.
        $cabinet = User::factory()->create(['role' => 'admin']);
        $principale = Company::create(['company_name' => 'Cabinet', 'activity' => 'T', 'juridique_form' => 'SA', 'email_adresse' => 'cab@test.ci', 'user_id' => $cabinet->id]);
        $cabinet->update(['company_id' => $principale->id]);
        DB::table('company_user')->insert(['company_id' => $this->societe->id, 'user_id' => $cabinet->id, 'role' => 'admin',
            'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($cabinet)->withSession(['current_company_id' => $this->societe->id, 'current_exercice_id' => $this->exercice->id])
            ->get('/ecriture/' . $ligne->id)
            ->assertOk()->assertViewHas('primaryEcriture', fn ($e) => (int) $e->id === (int) $ligne->id)
            ->assertViewHas('ecritures', fn ($lignes) => $lignes->count() === 2);

        // Dans sa propre société, la ligne du dossier n'existe pas.
        $this->actingAs($cabinet)->withSession(['current_company_id' => $principale->id])
            ->get('/ecriture/' . $ligne->id)
            ->assertRedirect(route('accounting_entry_list'));
    }
}
