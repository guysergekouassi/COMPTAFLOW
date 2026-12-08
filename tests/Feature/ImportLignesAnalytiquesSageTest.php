<?php

namespace Tests\Feature;

use App\Jobs\ImportCommitJob;
use App\Models\AxeAnalytique;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\ImportStaging;
use App\Models\PlanComptable;
use App\Models\SectionAnalytique;
use App\Models\User;
use App\Models\VentilationAnalytique;
use App\Services\Analytique\LignesAnalytiquesSage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Format Sage « Écritures comptables » avec N° plan analytique et N° section :
 * la ligne analytique suit sa ligne générale et ne doit pas devenir une
 * écriture de plus.
 */
class ImportLignesAnalytiquesSageTest extends TestCase
{
    use DatabaseTransactions;

    /** date, pièce, journal, référence, compte, libellé, débit, crédit, tiers, plan, section */
    private const MAPPING = [
        '_header_index' => -1,
        'jour' => 0, 'n_saisie' => 1, 'journal' => 2, 'reference' => 3, 'compte' => 4,
        'libelle' => 5, 'debit' => 6, 'credit' => 7, 'tiers' => 8,
        'axe_analytique' => 9, 'section_analytique' => 10,
    ];

    private function lignes(): array
    {
        return [
            // une charge ventilée sur une section
            ['010126', '41', 'ACH', 'FN007', '601005', 'Glace', '52000', '0', '', '', ''],
            ['010126', '41', 'ACH', 'FN007', '601005', 'Glace', '52000', '0', '', '1', 'MAG01'],
            ['010126', '41', 'ACH', 'FN007', '401002', 'Glace', '0', '52000', '', '', ''],
            // une charge partagée entre deux sections
            ['020126', '42', 'ACH', 'FN008', '605300', 'Eau', '10000', '0', '', '', ''],
            ['020126', '42', 'ACH', 'FN008', '605300', 'Eau', '6000', '0', '', '1', 'MAG01'],
            ['020126', '42', 'ACH', 'FN008', '605300', 'Eau', '4000', '0', '', '1', 'MAG02'],
            ['020126', '42', 'ACH', 'FN008', '401002', 'Eau', '0', '10000', '', '', ''],
        ];
    }

    public function test_les_lignes_analytiques_rejoignent_leur_ligne_generale(): void
    {
        $regroupees = LignesAnalytiquesSage::regrouper($this->lignes(), self::MAPPING);

        $this->assertCount(4, $regroupees);
        $this->assertSame(3, LignesAnalytiquesSage::compter($regroupees));
        $this->assertSame(['MAG01', 'MAG02'], array_column($regroupees[3][LignesAnalytiquesSage::CLE], 'section'));
        $this->assertSame([6000.0, 4000.0], array_column($regroupees[3][LignesAnalytiquesSage::CLE], 'montant'));
    }

    public function test_format_neyd_plan_zero_et_plan_sans_section(): void
    {
        // Sage écrit « 0 » en N° plan sur les lignes générales, et peut sortir
        // une ligne analytique d'un plan sans en donner la section.
        $lignes = [
            ['010926', '1771', 'ACH', 'FNE018', '605810', 'Ferronerie', '380000', '0', '', '0', ''],
            ['010926', '1771', 'ACH', 'FNE018', '605810', 'Ferronerie', '75000', '0', '', '1', '907000'],
            ['010926', '1771', 'ACH', 'FNE018', '605810', 'Ferronerie', '305000', '0', '', '3', ''],
            ['010926', '1771', 'ACH', 'FNE018', '401000', 'Ferronerie', '0', '380000', '401070', '0', ''],
        ];

        $regroupees = LignesAnalytiquesSage::regrouper($lignes, self::MAPPING);

        $this->assertCount(2, $regroupees, 'la ligne du plan 3 sans section ne doit pas devenir une écriture');
        $this->assertSame(['907000', ''], array_column($regroupees[0][LignesAnalytiquesSage::CLE], 'section'));
        $this->assertSame(['3' => 1], LignesAnalytiquesSage::sansSection($regroupees));
    }

    public function test_autant_de_plans_que_de_champs_n_section_sans_correspondance_de_plus(): void
    {
        // Format Sage d'un dossier à huit plans : un seul « N° plan analytique »,
        // puis « N° section 1 » à « N° section 8 ». Seule la première colonne de
        // section est mise en correspondance ; chaque ligne analytique ne remplit
        // que la colonne de son plan.
        $mapping = ['_header_index' => -1, 'jour' => 0, 'n_saisie' => 1, 'journal' => 2, 'compte' => 3,
            'debit' => 4, 'credit' => 5, 'axe_analytique' => 6, 'section_analytique' => 7];
        $ligne = function (string $plan, ?string $section = null) {
            $l = array_merge(['010926', '1771', 'ACH', '605810', '600', '0', $plan], array_fill(0, 8, ''));
            if ($section !== null) {
                $l[6 + (int) $plan] = $section;
            }

            return $l;
        };

        $lignes = [$ligne('0')];
        foreach (range(1, 8) as $plan) {
            $lignes[] = $ligne((string) $plan, 'S' . $plan);
        }

        $regroupees = LignesAnalytiquesSage::regrouper($lignes, $mapping);

        $this->assertCount(1, $regroupees);
        $ventilations = $regroupees[0][LignesAnalytiquesSage::CLE];
        $this->assertSame(array_map('strval', range(1, 8)), array_column($ventilations, 'axe'));
        $this->assertSame(['S1', 'S2', 'S3', 'S4', 'S5', 'S6', 'S7', 'S8'], array_column($ventilations, 'section'));
        $this->assertSame([], LignesAnalytiquesSage::sansSection($regroupees));
    }

    public function test_les_champs_du_2e_et_3e_axe_associes_aux_colonnes_de_section_ne_les_masquent_pas(): void
    {
        // Import NEYD du 08/12/2026 : « 2e / 3e axe » associés aux colonnes
        // L, M, O, P (sections des plans 2, 3, 5, 6). Les plans 2 et 5
        // sortaient sans section.
        $mapping = ['_header_index' => -1, 'jour' => 0, 'n_saisie' => 1, 'journal' => 2, 'compte' => 3,
            'debit' => 4, 'credit' => 5, 'axe_analytique' => 6, 'section_analytique' => 7,
            'axe_analytique_2' => 8, 'section_analytique_2' => 9, 'axe_analytique_3' => 11, 'section_analytique_3' => 12];
        $ligne = function (string $plan, ?string $section = null) {
            $l = array_merge(['010926', '1771', 'ACH', '605810', '600', '0', $plan], array_fill(0, 6, ''));
            if ($section !== null) {
                $l[6 + (int) $plan] = $section;
            }

            return $l;
        };
        $lignes = [$ligne('0')];
        foreach (range(1, 6) as $plan) {
            $lignes[] = $ligne((string) $plan, 'S' . $plan);
        }

        $regroupees = LignesAnalytiquesSage::regrouper($lignes, $mapping);

        $this->assertSame(['S1', 'S2', 'S3', 'S4', 'S5', 'S6'], array_column($regroupees[0][LignesAnalytiquesSage::CLE], 'section'));
        $this->assertSame([], LignesAnalytiquesSage::sansSection($regroupees));
    }

    public function test_une_ligne_qui_porte_sa_section_seule_reste_une_ecriture(): void
    {
        $lignes = [
            ['010126', '41', 'ACH', 'FN007', '601005', 'Glace', '52000', '0', '', '', 'MAG01'],
            ['010126', '41', 'ACH', 'FN007', '401002', 'Glace', '0', '52000', '', '', ''],
        ];

        $this->assertCount(2, LignesAnalytiquesSage::regrouper($lignes, self::MAPPING));
    }

    public function test_limport_ventile_sans_doubler_les_charges(): void
    {
        $this->artisan('migrate');
        $user = User::factory()->create(['role' => 'admin']);
        $company = Company::create([
            'company_name' => 'NEYD', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'neyd@test.ci', 'user_id' => $user->id, 'account_digits' => 6,
        ]);
        $user->update(['company_id' => $company->id]);
        $exercice = ExerciceComptable::create([
            'company_id' => $company->id, 'user_id' => $user->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        CodeJournal::create(['company_id' => $company->id, 'user_id' => $user->id, 'code_journal' => 'ACH', 'intitule' => 'Achats', 'traitement_analytique' => 1]);
        foreach (['601005' => 'Achats', '605300' => 'Eau', '401002' => 'Fournisseurs'] as $numero => $intitule) {
            PlanComptable::create(['company_id' => $company->id, 'user_id' => $user->id, 'numero_de_compte' => $numero, 'intitule' => $intitule]);
        }
        $axe = AxeAnalytique::create(['code' => 'MAG', 'libelle' => 'Magasins', 'type' => 'divers', 'company_id' => $company->id]);
        $mag1 = SectionAnalytique::create(['axe_id' => $axe->id, 'code' => 'MAG01', 'libelle' => 'Magasin 1', 'company_id' => $company->id]);
        $mag2 = SectionAnalytique::create(['axe_id' => $axe->id, 'code' => 'MAG02', 'libelle' => 'Magasin 2', 'company_id' => $company->id]);

        $import = ImportStaging::create([
            'batch_id' => 'T1', 'company_id' => $company->id, 'user_id' => $user->id, 'exercice_id' => $exercice->id,
            'source' => 'txt', 'type' => 'courant', 'file_name' => 'ecritures.txt',
            'raw_data' => $this->lignes(), 'mapping' => self::MAPPING, 'status' => 'pending',
        ]);

        (new ImportCommitJob($import->id, $user->id))->handle();

        $this->assertSame('committed', $import->fresh()->status, (string) $import->fresh()->error_log);
        $ecritures = EcritureComptable::withoutGlobalScopes()->where('company_id', $company->id);
        $this->assertSame(4, $ecritures->count());
        $this->assertEquals(62000, (clone $ecritures)->sum('debit'));

        $eau = EcritureComptable::withoutGlobalScopes()->where('company_id', $company->id)->where('debit', 10000)->first();
        $ventilations = VentilationAnalytique::where('ecriture_id', $eau->id)->orderBy('montant', 'desc')->get();
        $this->assertSame([$mag1->id, $mag2->id], $ventilations->pluck('section_id')->all());
        $this->assertEquals([60, 40], $ventilations->pluck('pourcentage')->map(fn ($p) => (float) $p)->all());

        // Annuler l'import : ses écritures et ventilations partent, une écriture
        // enregistrée avant lui (un report à nouveau) reste.
        $ran = EcritureComptable::withoutGlobalScopes()->forceCreate([
            'date' => '2026-01-01', 'n_saisie' => 'RAN001', 'reference_piece' => 'RAN', 'plan_comptable_id' => PlanComptable::where('numero_de_compte', '401002')->value('id'),
            'code_journal_id' => CodeJournal::where('company_id', $company->id)->value('id'), 'description_operation' => 'Report à nouveau',
            'debit' => 0, 'credit' => 1000, 'exercices_comptables_id' => $exercice->id, 'company_id' => $company->id, 'user_id' => $user->id,
            'statut' => 'approved', 'created_at' => now()->subDays(3), 'updated_at' => now()->subDays(3),
        ]);
        $import->forceFill(['created_at' => now()->subMinutes(5)])->saveQuietly();

        $this->artisan('imports:annuler', ['imports' => [$import->id]])->expectsOutputToContain('Simulation')->assertSuccessful();
        $this->assertSame(5, EcritureComptable::withoutGlobalScopes()->where('company_id', $company->id)->count());

        $this->artisan('imports:annuler', ['imports' => [$import->id], '--appliquer' => true])->assertSuccessful();
        $this->assertSame([$ran->id], EcritureComptable::withoutGlobalScopes()->where('company_id', $company->id)->pluck('id')->all());
        $this->assertSame(0, VentilationAnalytique::whereIn('section_id', [$mag1->id, $mag2->id])->count());
        $this->assertSame('annule', $import->fresh()->status);
    }
}
