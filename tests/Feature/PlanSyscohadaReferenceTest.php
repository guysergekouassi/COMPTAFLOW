<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\PlanComptable;
use App\Models\User;
use App\Services\PlanSyscohada;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * ANO-CF-01 : « Fichier de plan comptable introuvable ».
 *
 * Le bouton du plan par défaut lisait storage/app/sous_compte.json, exclu de
 * Git : absent de tout serveur installé par git pull. Il lit désormais le plan
 * SYSCOHADA versionné (config/syscohada_complet.php), comme le modèle de plan.
 */
class PlanSyscohadaReferenceTest extends TestCase
{
    use DatabaseTransactions;

    private Company $company;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        $this->user = User::factory()->create(['role' => 'admin']);
        $this->company = Company::create([
            'company_name' => 'Syscohada SARL',
            'activity' => 'Test',
            'juridique_form' => 'SARL',
            'email_adresse' => 'syscohada' . uniqid() . '@test.ci',
            'account_digits' => 8,
            'user_id' => $this->user->id,
        ]);
        $this->user->update(['company_id' => $this->company->id]);
    }

    public function test_le_plan_par_defaut_se_charge_sans_le_fichier_json(): void
    {
        // Le serveur de production n'a pas ce fichier : on s'assure de ne pas en dépendre.
        $this->assertFileDoesNotExist(storage_path('app/sous_compte.json'));

        $this->actingAs($this->user)
            ->withSession(['current_company_id' => $this->company->id])
            ->from('/admin/config/plan-comptable')
            ->post(route('plan_comptable.defaut'), ['use_default' => 'true'])
            ->assertRedirect('/admin/config/plan-comptable')
            ->assertSessionHas('success')
            ->assertSessionMissing('error');

        $attendus = count(array_unique(array_map(
            fn ($n) => str_pad((string) $n, 8, '0', STR_PAD_RIGHT),
            array_keys(PlanSyscohada::referentiel())
        )));
        $this->assertGreaterThan(1000, $attendus);
        $this->assertSame($attendus, PlanComptable::withoutGlobalScopes()->where('company_id', $this->company->id)->count());
        $this->assertDatabaseHas('plan_comptables', [
            'company_id' => $this->company->id,
            'numero_de_compte' => '10100000',
        ]);
    }
}
