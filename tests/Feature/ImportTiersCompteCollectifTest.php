<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminConfigController;
use App\Jobs\ImportCommitJob;
use App\Models\Company;
use App\Models\ImportStaging;
use App\Models\PlanComptable;
use App\Models\PlanTiers;
use App\Models\User;
use App\Services\Import\CompteCollectifTiers;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

/**
 * Import du modèle de tiers : l'aperçu annonçait « Tiers prêts » (83 lignes
 * valides) puis l'enregistrement échouait sur « Aucun compte collectif de
 * classe 4 trouvé ». L'aperçu vérifie maintenant le compte collectif comme
 * l'enregistrement, et l'enregistrement ne rattache jamais un tiers à un
 * compte d'une autre famille.
 */
class ImportTiersCompteCollectifTest extends TestCase
{
    use DatabaseTransactions;

    private Company $dossier;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        Cache::flush();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->dossier = Company::create([
            'company_name' => 'HOTEL TEST', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'hotel' . uniqid() . '@test.ci',
            'user_id' => $this->admin->id, 'tier_digits' => 8, 'account_digits' => 6,
        ]);
        $this->admin->update(['company_id' => $this->dossier->id]);
    }

    private function compte(string $numero, string $intitule): PlanComptable
    {
        return PlanComptable::create([
            'company_id' => $this->dossier->id, 'user_id' => $this->admin->id,
            'numero_de_compte' => $numero, 'intitule' => $intitule,
        ]);
    }

    private function importer(): ImportStaging
    {
        return ImportStaging::create([
            'company_id' => $this->dossier->id, 'user_id' => $this->admin->id,
            'type' => 'tiers', 'status' => 'pending', 'source' => 'test',
            'raw_data' => [
                ['Numero', 'Intitule', 'Compte'],
                ['401001', 'FOURNISSEUR ALPHA', '401000'],
                ['401002', 'FOURNISSEUR BETA', '401000'],
            ],
            'mapping' => ['_header_index' => 0, 'numero_de_tiers' => 0, 'intitule' => 1, 'compte_general' => 2],
        ]);
    }

    private function apercu(ImportStaging $import): array
    {
        Auth::setUser($this->admin);
        Session::put('current_company_id', $this->dossier->id);
        return app(AdminConfigController::class)->importStaging($import->id, true);
    }

    private function tiers()
    {
        return PlanTiers::withoutGlobalScopes()->where('company_id', $this->dossier->id);
    }

    public function test_sans_compte_de_classe_4_l_apercu_signale_le_compte_manquant(): void
    {
        $this->compte('521000', 'BANQUE');

        $rows = $this->apercu($this->importer())['rowsWithStatus'];

        $this->assertCount(2, $rows);
        foreach ($rows as $r) {
            $this->assertSame('error', $r['status']);
            $this->assertStringContainsString("Le compte collectif 401000 n'existe pas", implode(' ', $r['errors']));
            $this->assertStringContainsString('aucun compte de classe 4', implode(' ', $r['errors']));
        }
    }

    public function test_avec_le_compte_401_l_apercu_et_l_import_rattachent_au_meme_compte(): void
    {
        $fournisseurs = $this->compte('401100', 'FOURNISSEURS LOCAUX');
        $this->compte('421000', 'PERSONNEL');
        $import = $this->importer();

        $rows = $this->apercu($import)['rowsWithStatus'];
        foreach ($rows as $r) {
            $this->assertSame('valid', $r['status'], implode(' ', $r['errors'] ?? []));
            $this->assertSame('401100', $r['data']['compte_collectif']);
        }

        (new ImportCommitJob($import->id, $this->admin->id))->handle();

        $this->assertSame(2, $this->tiers()->count());
        $this->assertSame(
            [$fournisseurs->id],
            $this->tiers()->pluck('compte_general')->unique()->values()->all()
        );
    }

    public function test_un_fournisseur_n_est_jamais_rattache_a_un_compte_d_une_autre_famille(): void
    {
        $personnel = new PlanComptable(['numero_de_compte' => '421000', 'intitule' => 'PERSONNEL']);
        $collectifs = new CompteCollectifTiers([$personnel], 6);

        $this->assertNull($collectifs->trouver(['401000'], 'Fournisseur'));
        $this->assertFalse($collectifs->aucun());
    }

    public function test_le_numero_d_origine_du_compte_est_reconnu(): void
    {
        $compte = new PlanComptable(['numero_de_compte' => '401000', 'intitule' => 'FOURNISSEURS', 'numero_original' => '4011']);
        $collectifs = new CompteCollectifTiers([$compte], 6);

        $this->assertSame($compte, $collectifs->trouver(['4011'], null));
        $this->assertSame($compte, $collectifs->trouver(['', '4011'], null));
    }
}
