<?php

namespace Tests\Feature;

use App\Jobs\ImportCommitJob;
use App\Models\AxeAnalytique;
use App\Models\Company;
use App\Models\ImportStaging;
use App\Models\PlanComptable;
use App\Models\SectionAnalytique;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Export Sage « Comptes généraux/analytiques » : comptes généraux et
 * sections analytiques dans le même fichier, distingués par le N° de plan.
 */
class ImportPlanComptableAvecAnalytiqueTest extends TestCase
{
    use DatabaseTransactions;

    public function test_les_lignes_avec_un_plan_deviennent_des_sections_de_laxe(): void
    {
        $this->artisan('migrate');
        $user = User::factory()->create(['role' => 'admin']);
        $company = Company::create([
            'company_name' => 'BHOME', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'bhome@test.ci', 'user_id' => $user->id, 'account_digits' => 8,
        ]);
        $user->update(['company_id' => $company->id]);
        $this->actingAs($user);
        session(['current_company_id' => $company->id]);
        $tranche = AxeAnalytique::create(['code' => '4', 'libelle' => '7e Tranche 2', 'type' => 'projet', 'company_id' => $company->id]);

        $import = ImportStaging::create([
            'batch_id' => 'P1', 'company_id' => $company->id, 'user_id' => $user->id,
            'source' => 'sage', 'type' => 'initial', 'file_name' => '1PLANCOMPTABLE.txt',
            'raw_data' => [
                ['601100', 'ACHATS DE MARCHANDISES', '', ''],
                ['BOUTI', 'ADBoutique', '4', 'Boutique'],
                ['PISTE', 'ADPiste', '4', 'Piste'],
            ],
            'mapping' => ['_header_index' => -1, 'numero_de_compte' => 0, 'intitule' => 1, 'plan_analytique' => 2, 'abrege' => 3],
            'status' => 'pending',
        ]);

        (new ImportCommitJob($import->id, $user->id))->handle();

        $this->assertSame('committed', $import->fresh()->status, (string) $import->fresh()->error_log);
        $this->assertSame(['60110000'], PlanComptable::where('company_id', $company->id)->pluck('numero_de_compte')->all());
        $this->assertEqualsCanonicalizing(['BOUTI', 'PISTE'], SectionAnalytique::where('axe_id', $tranche->id)->pluck('code')->all());
        $this->assertSame('Boutique', SectionAnalytique::where('code', 'BOUTI')->value('abrege'));
    }
}
