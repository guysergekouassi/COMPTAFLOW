<?php

namespace Tests\Feature;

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
 * Une comptabilité confiée à quelqu'un doit lui montrer ce que les autres y
 * ont passé.
 *
 * Constaté sur FORMEN : le dossier lié à une seconde personne, celle-ci n'y
 * voyait aucune des écritures déjà saisies. Un filtre global ne montrait à un
 * compte sans rôle « admin » que ses propres lignes, quel que soit l'accès
 * accordé sur le dossier.
 */
class DossierConfieVoitLesEcrituresTest extends TestCase
{
    use DatabaseTransactions;

    private Company $formen;
    private Company $autre;
    private User $titulaire;
    private ExerciceComptable $exercice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        UserIsolationScope::oublier();

        $this->titulaire = User::factory()->create(['role' => null]);

        $this->formen = Company::create([
            'company_name' => 'FORMEN', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'formen@test.ci', 'user_id' => $this->titulaire->id,
        ]);
        $this->autre = Company::create([
            'company_name' => 'AUTRE', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'autre@test.ci', 'user_id' => $this->titulaire->id,
        ]);

        $this->exercice = ExerciceComptable::create([
            'company_id' => $this->formen->id, 'user_id' => $this->titulaire->id,
            'intitule' => 'EXERCICE 2026', 'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31',
            'is_active' => true, 'cloturer' => 0,
        ]);

        $this->ecriture($this->formen, 'FORMEN-1');
        $this->ecriture($this->autre, 'AUTRE-1');
    }

    private function ecriture(Company $company, string $numero): void
    {
        $journal = CodeJournal::create([
            'company_id' => $company->id, 'user_id' => $this->titulaire->id,
            'code_journal' => 'OD', 'intitule' => 'Opérations diverses', 'traitement_analytique' => 0,
        ]);
        $compte = PlanComptable::create([
            'company_id' => $company->id, 'user_id' => $this->titulaire->id,
            'numero_de_compte' => '62200000', 'intitule' => 'LOCATIONS',
        ]);

        EcritureComptable::withoutGlobalScopes()->create([
            'company_id' => $company->id, 'user_id' => $this->titulaire->id,
            'n_saisie' => $numero, 'code_journal_id' => $journal->id,
            'exercices_comptables_id' => $this->exercice->id, 'date' => '2026-01-05',
            'description_operation' => 'Loyer', 'plan_comptable_id' => $compte->id,
            'debit' => 1000, 'credit' => 0, 'statut' => 'approved',
        ]);
    }

    private function confier(User $user, string $role, ?array $habilitations = null): void
    {
        DB::table('company_user')->insert([
            'company_id' => $this->formen->id, 'user_id' => $user->id, 'role' => $role,
            'habilitations' => $habilitations ? json_encode($habilitations) : null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function visibles(User $user): array
    {
        UserIsolationScope::oublier();
        $this->actingAs($user);
        session(['current_company_id' => $this->formen->id]);

        return EcritureComptable::query()->pluck('n_saisie')->sort()->values()->all();
    }

    public function test_la_personne_a_qui_lon_confie_le_dossier_voit_les_ecritures_des_autres(): void
    {
        $collegue = User::factory()->create(['role' => null]);
        $this->confier($collegue, 'admin');

        $this->assertSame(['FORMEN-1'], $this->visibles($collegue));
    }

    public function test_un_acces_restreint_montre_aussi_les_ecritures_du_dossier(): void
    {
        $collegue = User::factory()->create(['role' => null]);
        $this->confier($collegue, 'comptable', ['accounting_entry_list' => '1']);

        $this->assertSame(['FORMEN-1'], $this->visibles($collegue));
    }

    public function test_un_dossier_non_confie_reste_invisible(): void
    {
        $etranger = User::factory()->create(['role' => null]);

        $this->assertSame([], $this->visibles($etranger));
    }

    public function test_seul_le_dossier_ouvert_saffiche_meme_pour_son_createur(): void
    {
        $this->assertSame(['FORMEN-1'], $this->visibles($this->titulaire));
    }

    public function test_un_exercice_cloture_reste_visible_de_qui_a_lacces_total(): void
    {
        $this->exercice->forceFill(['cloturer' => 1])->saveQuietly();
        $collegue = User::factory()->create(['role' => null]);
        $this->confier($collegue, 'admin');

        $this->visibles($collegue);
        $this->assertSame(1, ExerciceComptable::where('company_id', $this->formen->id)->count());
    }
}
