<?php

namespace Tests\Feature;

use App\Models\AxeAnalytique;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\ExerciceComptable;
use App\Models\ImportStaging;
use App\Models\PlanComptable;
use App\Models\SectionAnalytique;
use App\Models\User;
use App\Support\SchemaDisponible;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Le code mis à jour par un simple « git pull », sans « php artisan migrate » :
 * les pages qui lisent une table ou une colonne récente se dégradent proprement
 * au lieu d'afficher la page d'erreur 500. Et les anciennes adresses mortes
 * (vue absente, méthode absente, table jamais créée) ne sont plus des 500.
 */
class BaseNonMigreeTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $entreprise;
    private ExerciceComptable $exercice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        SchemaDisponible::oublier();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->entreprise = Company::create([
            'company_name' => 'SCHEMA TEST', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'schema@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 6,
        ]);
        $this->admin->update(['company_id' => $this->entreprise->id]);
        $this->exercice = ExerciceComptable::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'intitule' => '2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        $this->actingAs($this->admin->fresh())->withSession([
            'current_company_id' => $this->entreprise->id, 'current_exercice_id' => $this->exercice->id,
        ]);
    }

    protected function tearDown(): void
    {
        SchemaDisponible::oublier();
        parent::tearDown();
    }

    public function test_rapprochement_sans_les_tables_du_09_12(): void
    {
        $bq = PlanComptable::create(['company_id' => $this->entreprise->id, 'numero_de_compte' => '521100', 'intitule' => 'Banque', 'user_id' => $this->admin->id]);
        CodeJournal::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'code_journal' => 'BQ', 'intitule' => 'Banque',
            'traitement_analytique' => 0, 'type' => 'Tresorerie', 'compte_de_contrepartie' => '521100', 'compte_de_tresorerie' => $bq->id]);

        Schema::drop('rapprochement_mappings');
        Schema::table('rapprochements_bancaires', fn (Blueprint $t) => $t->dropColumn('tolerance_jours'));
        SchemaDisponible::oublier();

        $this->get(route('rapprochement.index'))->assertOk();
        $this->post(route('rapprochement.lancer'), [
            'jeton' => 'x', 'date_debut' => '2026-01-01', 'date_fin' => '2026-01-31', 'mapping' => ['date' => 0],
        ])->assertRedirect()->assertSessionHas('error');
    }

    public function test_sections_analytiques_sans_la_colonne_abrege(): void
    {
        $axe = AxeAnalytique::create(['company_id' => $this->entreprise->id, 'code' => 'A1', 'libelle' => 'Activités']);
        Schema::table('sections_analytiques', fn (Blueprint $t) => $t->dropColumn('abrege'));
        SchemaDisponible::oublier();

        // L'abrégé est ignoré à l'écriture…
        $section = SectionAnalytique::create(['axe_id' => $axe->id, 'code' => 'S01', 'abrege' => 'BTQ', 'libelle' => 'Boutique', 'company_id' => $this->entreprise->id]);
        $this->assertNotNull($section->id);
        $section->update(['abrege' => 'X', 'libelle' => 'Boutique 2']);

        // … et les pages / l'export ne plantent plus.
        $this->get(route('analytique.sections.index'))->assertOk();
        $this->get(route('analytique.sections.export'))->assertOk();
    }

    public function test_configuration_ia_super_admin_sans_les_tables_ia(): void
    {
        $super = User::factory()->create(['role' => 'super_admin', 'super_admin_type' => 'primary']);
        Schema::drop('ia_entreprises');
        SchemaDisponible::oublier();

        $this->actingAs($super);
        $this->get(route('superadmin.ia.index'))->assertOk()->assertSee('Mise à jour de la base requise');
        $this->post(route('superadmin.ia.consignes.save'), ['instructions_globales' => 'x'])
            ->assertRedirect(route('superadmin.ia.index'))->assertSessionHas('error');
    }

    public function test_import_dont_le_fichier_a_ete_purge(): void
    {
        $import = ImportStaging::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'type' => 'courant',
            'status' => 'committed', 'raw_data' => null, 'mapping' => null,
        ]);

        foreach (['admin.import.mapping', 'admin.import.staging', 'admin.import.export_errors', 'admin.import.export_existing'] as $route) {
            $reponse = $this->get(route($route, $import->id));
            $this->assertLessThan(500, $reponse->status(), $route);
        }
        $this->get(route('admin.import.mapping', $import->id))->assertRedirect(route('admin.import.hub'));
    }

    public function test_anciennes_adresses_mortes_ne_sont_plus_des_erreurs_serveur(): void
    {
        foreach (['/gestion_tresorerie', '/plan/poste', '/tresorerie', '/tresorerie/create', '/tresorerie/1', '/tresorerie/1/edit',
                  '/exercice_comptable/' . $this->exercice->id, '/exercice_comptable/' . $this->exercice->id . '/edit',
                  '/plan_comptable_ecritures_groupes', '/plan_tiers_ecritures_groupes', '/plan_tiers_ecritures'] as $url) {
            $this->assertLessThan(500, $this->get($url)->status(), $url);
        }

        // Routes de test et routes Stripe (paquet installé, jamais configuré) retirées.
        $this->assertFalse(Route::has('ia.test'));
        $this->get('/test-saisie-number')->assertNotFound();
        $this->get('/stripe/payment/1')->assertNotFound();
    }
}
