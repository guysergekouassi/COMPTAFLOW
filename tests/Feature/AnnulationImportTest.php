<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\ImportStaging;
use App\Models\PlanComptable;
use App\Models\User;
use App\Services\Analytique\LignesAnalytiquesSage;
use App\Services\Import\AnnulationImport;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Gouvernance › Annulation d'imports.
 *
 * Retirer les écritures d'un import validé par erreur, sans toucher à ce qui
 * existait avant. Deux imports validés en même temps, avant que les écritures
 * ne portent le n° de leur import, ne se distinguent pas : on les annule
 * ensemble, jamais l'un en emportant les écritures de l'autre.
 */
class AnnulationImportTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $entreprise;
    private ExerciceComptable $exercice;
    private int $journal;
    private int $compte;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->entreprise = Company::create([
            'company_name' => 'BHOME', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'bhome@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 6,
        ]);
        $this->admin->update(['company_id' => $this->entreprise->id]);
        $this->exercice = ExerciceComptable::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        $this->journal = CodeJournal::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'code_journal' => 'ACH', 'intitule' => 'Achats', 'traitement_analytique' => 0])->id;
        $this->compte = PlanComptable::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'numero_de_compte' => '601000', 'intitule' => 'Achats'])->id;
    }

    private function import(int $ecritures, string $debut, string $fin): ImportStaging
    {
        $import = ImportStaging::create([
            'batch_id' => uniqid(), 'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id,
            'exercice_id' => $this->exercice->id, 'source' => 'txt', 'type' => 'courant', 'file_name' => 'f.txt',
            'status' => 'committed', 'metadata' => ['commit_report' => ['processed_g' => $ecritures]],
        ]);
        $import->forceFill(['created_at' => $debut, 'updated_at' => $fin])->saveQuietly();

        return $import;
    }

    private function ecritures(int $nombre, string $quand, ?int $import = null): void
    {
        for ($i = 0; $i < $nombre; $i++) {
            EcritureComptable::withoutGlobalScopes()->forceCreate([
                'date' => '2026-01-15', 'n_saisie' => 'X' . $i, 'reference_piece' => 'P', 'plan_comptable_id' => $this->compte,
                'code_journal_id' => $this->journal, 'description_operation' => 'Ligne', 'debit' => 100, 'credit' => 0,
                'exercices_comptables_id' => $this->exercice->id, 'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id,
                'statut' => 'approved', 'created_at' => $quand, 'updated_at' => $quand, 'import_staging_id' => $import,
            ]);
        }
    }

    private function restantes(): int
    {
        return EcritureComptable::withoutGlobalScopes()->where('company_id', $this->entreprise->id)->count();
    }

    public function test_deux_imports_valides_en_meme_temps_sannulent_ensemble(): void
    {
        $this->ecritures(5, '2026-12-01 08:00:00'); // reports à nouveau, bien avant
        $a = $this->import(3, '2026-12-08 07:00:00', '2026-12-08 07:05:00');
        $b = $this->import(2, '2026-12-08 07:02:00', '2026-12-08 07:06:00');
        $this->ecritures(3, '2026-12-08 07:04:00');
        $this->ecritures(2, '2026-12-08 07:05:30');

        $seul = AnnulationImport::apercu(collect([$a]));
        $this->assertFalse($seul['possible'], 'Seul, A emporterait les écritures de B.');
        $this->assertSame([$b->id], $seul['avec']);
        $this->assertStringContainsString("n° {$b->id}", $seul['motif']);

        $fait = AnnulationImport::annuler(collect([$a, $b]), $this->admin->id);
        $this->assertSame(5, $fait['retirees']);
        $this->assertSame(5, $this->restantes(), 'Les reports à nouveau restent.');
        $this->assertSame(['annule', 'annule'], [$a->fresh()->status, $b->fresh()->status]);
    }

    public function test_un_import_marque_sannule_seul_meme_valide_en_meme_temps_quun_autre(): void
    {
        $a = $this->import(3, '2026-12-08 07:00:00', '2026-12-08 07:05:00');
        $b = $this->import(2, '2026-12-08 07:02:00', '2026-12-08 07:06:00');
        $this->ecritures(3, '2026-12-08 07:04:00', $a->id);
        $this->ecritures(2, '2026-12-08 07:04:00', $b->id);

        $fait = AnnulationImport::annuler(collect([$a]), $this->admin->id);

        $this->assertSame(3, $fait['retirees']);
        $this->assertSame(2, EcritureComptable::withoutGlobalScopes()->where('import_staging_id', $b->id)->count());
        $this->assertSame('committed', $b->fresh()->status);
    }

    public function test_lecran_de_gouvernance_annule_les_imports_coches(): void
    {
        $this->actingAs($this->admin)->withSession(['current_company_id' => $this->entreprise->id]);
        $a = $this->import(2, '2026-12-08 07:00:00', '2026-12-08 07:01:00');
        $this->ecritures(2, '2026-12-08 07:00:30', $a->id);

        $autre = Company::create(['company_name' => 'Autre', 'activity' => 'Test', 'juridique_form' => 'SA']);
        $etranger = ImportStaging::create([
            'batch_id' => 'Z', 'company_id' => $autre->id, 'user_id' => $this->admin->id, 'source' => 'txt',
            'type' => 'courant', 'file_name' => 'z.txt', 'status' => 'committed',
        ]);

        $this->get(route('admin.imports.annulation'))->assertOk()->assertSee("n° {$a->id}")->assertDontSee("n° {$etranger->id}");

        $this->postJson(route('admin.imports.annulation.apercu'), ['imports' => [$a->id]])
            ->assertOk()->assertJson(['possible' => true, 'annonce' => 2, 'trouvees' => 2]);

        $this->post(route('admin.imports.annulation.annuler'), ['imports' => [$a->id, $etranger->id]])
            ->assertSessionHas('success');
        $this->assertSame(0, $this->restantes());
        $this->assertSame('annule', $a->fresh()->status);
        $this->assertSame('committed', $etranger->fresh()->status, 'Un import d\'une autre entreprise reste hors de portée.');
    }

    public function test_un_avoir_negatif_diminue_sa_section(): void
    {
        $mapping = ['jour' => 0, 'n_saisie' => 1, 'journal' => 2, 'reference' => 3, 'compte' => 4, 'libelle' => 5,
            'debit' => 6, 'credit' => 7, 'tiers' => 8, 'axe_analytique' => 9, 'section_analytique' => 10];
        $lignes = LignesAnalytiquesSage::regrouper([
            ['290126', '208', 'ACH', 'FAN°403', '604100', 'Avoir', '-16950', '0', '', '0', ''],
            ['290126', '208', 'ACH', 'FAN°403', '604100', 'Avoir', '-16950', '0', '', '1', '920000'],
        ], $mapping);

        $this->assertSame([-16950.0], array_column($lignes[0][LignesAnalytiquesSage::CLE], 'montant'));
    }
}
