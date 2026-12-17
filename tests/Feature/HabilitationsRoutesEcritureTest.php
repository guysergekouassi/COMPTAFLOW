<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Les habilitations ne se vérifiaient que sur une vingtaine de pages : un
 * membre du dossier sans aucune case cochée pouvait, par appel direct,
 * supprimer toutes les écritures de l'exercice, réinitialiser le plan
 * comptable ou importer. Chaque route d'écriture porte désormais
 * l'habilitation de l'écran qui la propose ; l'administrateur du dossier garde
 * tout.
 */
class HabilitationsRoutesEcritureTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private User $membre;
    private Company $societe;
    private ExerciceComptable $exercice;
    private CodeJournal $journal;
    private PlanComptable $c601;
    private PlanComptable $c401;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->societe = Company::create(['company_name' => 'HAB SOC', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'hab@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 6]);
        $this->admin->update(['company_id' => $this->societe->id]);

        // Un membre du dossier qui n'a reçu que son tableau de bord.
        $this->membre = User::factory()->create(['role' => null, 'company_id' => $this->societe->id,
            'created_by_id' => $this->admin->id, 'habilitations' => ['compta.dashboard' => '1']]);
        DB::table('company_user')->insert(['company_id' => $this->societe->id, 'user_id' => $this->membre->id,
            'role' => 'collaborateur', 'habilitations' => json_encode(['compta.dashboard' => '1'])]);

        $this->exercice = ExerciceComptable::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id,
            'intitule' => 'EXERCICE 2026', 'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0]);
        $this->journal = CodeJournal::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id,
            'code_journal' => 'OD', 'intitule' => 'Divers', 'type' => 'Opérations Diverses', 'traitement_analytique' => 0]);
        $this->c601 = PlanComptable::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'numero_de_compte' => '601100', 'intitule' => 'Achats']);
        $this->c401 = PlanComptable::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'numero_de_compte' => '401100', 'intitule' => 'Fournisseurs']);

        foreach ([[$this->c601, 1000, 0], [$this->c401, 0, 1000]] as [$compte, $d, $c]) {
            EcritureComptable::create(['date' => '2026-03-01', 'n_saisie' => 'P1', 'description_operation' => 'Achat',
                'code_journal_id' => $this->journal->id, 'plan_comptable_id' => $compte->id, 'debit' => $d, 'credit' => $c,
                'plan_analytique' => 0, 'company_id' => $this->societe->id, 'user_id' => $this->admin->id,
                'exercices_comptables_id' => $this->exercice->id, 'statut' => 'approved']);
        }
    }

    private function en(User $u)
    {
        return $this->actingAs($u)->withSession(['current_company_id' => $this->societe->id, 'current_exercice_id' => $this->exercice->id]);
    }

    private function nbEcritures(): int
    {
        return EcritureComptable::withoutGlobalScopes()->where('company_id', $this->societe->id)->count();
    }

    public function test_un_membre_sans_habilitation_ne_peut_rien_ecrire_par_appel_direct(): void
    {
        $this->en($this->membre)->deleteJson('/ecritures/delete-all')->assertForbidden();
        $this->en($this->membre)->deleteJson('/ecritures/saisie/P1')->assertForbidden();
        $this->en($this->membre)->deleteJson('/accounting_entry_real_goupes/supprimer/P1')->assertForbidden();
        $this->en($this->membre)->postJson('/api/ecritures/multiple', ['ecritures' => []])->assertForbidden();
        $this->en($this->membre)->postJson('/ecritures-comptables/store', ['ecritures' => []])->assertForbidden();
        $this->en($this->membre)->postJson('/admin/config/reset-plan')->assertForbidden();
        $this->en($this->membre)->postJson('/admin/config/reset-journals')->assertForbidden();
        $this->en($this->membre)->postJson('/admin/config/load-syscohada-6')->assertForbidden();
        $this->en($this->membre)->postJson('/admin/config/charge-imports')->assertForbidden();
        $this->en($this->membre)->postJson('/admin/import/upload')->assertForbidden();
        $this->en($this->membre)->postJson('/admin/import/commit/1')->assertForbidden();
        $this->en($this->membre)->patchJson('/exercice_comptable/' . $this->exercice->id)->assertForbidden();
        $this->en($this->membre)->deleteJson('/exercice_comptable/' . $this->exercice->id)->assertForbidden();
        $this->en($this->membre)->deleteJson('/plan_comptable/' . $this->c601->id)->assertForbidden();
        $this->en($this->membre)->deleteJson('/accounting_journals/' . $this->journal->id)->assertForbidden();
        $this->en($this->membre)->postJson('/analytique/axes', ['code' => 'X'])->assertForbidden();
        $this->en($this->membre)->deleteJson('/analytique/balance/1')->assertForbidden();
        $this->en($this->membre)->postJson('/reporting/liasse/sn/champ', [])->assertForbidden();

        $this->assertSame(2, $this->nbEcritures());
        $this->assertNotNull(PlanComptable::withoutGlobalScopes()->find($this->c601->id));
        $this->assertSame(0, (int) $this->exercice->fresh()->cloturer);
    }

    public function test_la_meme_habilitation_que_l_ecran_ouvre_l_action(): void
    {
        DB::table('company_user')->where('user_id', $this->membre->id)
            ->update(['habilitations' => json_encode(['modal_saisie_direct' => '1'])]);

        // « Nouvelle saisie » : la saisie passe le contrôle d'habilitation
        // (la validation du contenu répond ensuite, pas un 403).
        $this->en($this->membre)->postJson('/api/ecritures/multiple', ['ecritures' => []])->assertStatus(400);
        // … mais pas la suppression de tout l'exercice.
        $this->en($this->membre)->deleteJson('/ecritures/delete-all')->assertForbidden();
        $this->assertSame(2, $this->nbEcritures());
    }

    public function test_l_administrateur_du_dossier_garde_tout(): void
    {
        // Compte sans rôle, administrateur du dossier par son affectation.
        $responsable = User::factory()->create(['role' => null, 'company_id' => $this->societe->id]);
        DB::table('company_user')->insert(['company_id' => $this->societe->id, 'user_id' => $responsable->id, 'role' => 'admin']);

        $this->en($responsable)->deleteJson('/ecritures/delete-all')->assertOk()->assertJson(['success' => true]);
        $this->assertSame(0, $this->nbEcritures());
    }

    public function test_api_mobile_les_ecritures_exigent_l_habilitation(): void
    {
        Sanctum::actingAs($this->membre);

        $this->postJson('/api/v1/entries/multiple', [])->assertForbidden();
        $this->deleteJson('/api/v1/entries/P1')->assertForbidden();
        $this->deleteJson('/api/v1/accounting/plan-comptable/' . $this->c601->id)->assertForbidden();
        $this->postJson('/api/v1/approvals/1/handle', ['status' => 'approved'])->assertForbidden();
        $this->assertSame(2, $this->nbEcritures());
    }

    /**
     * Garde-fou : toute nouvelle route d'écriture doit porter une habilitation
     * (ou un des contrôles équivalents), sauf celles listées ici à dessein.
     */
    public function test_chaque_route_d_ecriture_porte_un_controle(): void
    {
        $exceptions = [
            // Hors comptabilité : connexion, inscription, mot de passe, CGA, guides.
            'login', 'logout', 'inscription/', 'mot-de-passe/', 'activation/', 'guide/', 'cga',
            // Intégrations serveur à serveur : leur propre clé ou limite de débit.
            'api/integration/', 'api/external/', 'api/v1/login', 'api/v1/logout',
            // Agent IA : traité sur une autre branche.
            'api/v1/agent/',
            // Compte personnel, messagerie, notifications, tâches reçues.
            'settings/', 'profile/', 'notifications', 'api/v1/notifications', 'api/v1/tasks/',
            'admin/tasks/', 'leave/company', 'superadmin/switch/return',
            // Espace cabinet : ses propres contrôles (gérant, offre).
            'mon-espace/', 'compta-accounts',
            // Pages ouvertes à tout membre du dossier (pages_libres du catalogue).
            'ia-', 'ia/', 'excel-ia/', 'gemini/', 'bulk-scan/', 'adjustment/', 'rapprochement',
            'api/v1/scan', 'plan_comptable/verifierNumeroCompte',
            // Anciennes adresses redirigées (Route::redirect accepte tous les verbes).
            'admin/habilitations', 'admin/admins/create', 'admin/users/create', 'admin/secondary-admins/create',
            // Outils du framework.
            'telescope/', 'storage/',
        ];
        $controles = ['admin', 'superadmin', 'integration.auth', 'verify.hub.token'];

        $sansControle = [];
        foreach (Route::getRoutes() as $route) {
            if (!array_diff($route->methods(), ['GET', 'HEAD'])) {
                continue;
            }
            $uri = $route->uri();
            foreach ($exceptions as $prefixe) {
                if (str_starts_with($uri, $prefixe)) {
                    continue 2;
                }
            }
            $protegee = collect($route->gatherMiddleware())->contains(fn ($m) => is_string($m)
                && (str_starts_with($m, 'permission:') || in_array($m, $controles, true)));
            if (!$protegee) {
                $sansControle[] = implode('|', $route->methods()) . ' ' . $uri;
            }
        }

        $this->assertSame([], $sansControle, "Routes d'écriture sans habilitation :\n" . implode("\n", $sansControle));
    }
}
