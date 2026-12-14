<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\PlanTiers;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Entrée dans la comptabilité d'une entreprise (Mon espace, super admin) et
 * tableau de bord d'administration, pour chaque entreprise.
 *
 * Tourne sous SQLite (phpunit.xml) et sous MySQL / MariaDB en mode strict
 * (phpunit.mysql.xml) : les requêtes du tableau de bord (GROUP BY, SUBSTR,
 * jointure externe sur les auteurs supprimés) doivent passer sur les deux.
 */
class EntreeDansLaComptabiliteTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    /** @var Company[] */
    private array $entreprises = [];
    /** @var ExerciceComptable[] */
    private array $exercices = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        $this->admin = User::factory()->create(['role' => 'admin']);
        foreach (['ALPHA', 'BETA'] as $i => $nom) {
            $entreprise = Company::create([
                'company_name' => "ENTREE $nom", 'activity' => 'Test', 'juridique_form' => 'SARL',
                'email_adresse' => "entree$i@test.ci", 'user_id' => $this->admin->id, 'account_digits' => 6,
            ]);
            $exercice = ExerciceComptable::create([
                'company_id' => $entreprise->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
                'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
            ]);
            ExerciceComptable::create([
                'company_id' => $entreprise->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2025',
                'date_debut' => '2025-01-01', 'date_fin' => '2025-12-31', 'is_active' => false, 'cloturer' => 1,
            ]);
            $this->entreprises[] = $entreprise;
            $this->exercices[] = $exercice;
            $this->ecritures($entreprise, $exercice);
        }
        $this->admin->update(['company_id' => $this->entreprises[0]->id]);
    }

    /** Une vente, un achat, des salaires et leur règlement, sur plusieurs mois. */
    private function ecritures(Company $entreprise, ExerciceComptable $exercice, ?int $auteur = null): void
    {
        $journal = CodeJournal::create([
            'company_id' => $entreprise->id, 'user_id' => $this->admin->id,
            'code_journal' => 'OD', 'intitule' => 'Opérations diverses', 'traitement_analytique' => 0,
        ])->id;
        $lignes = [
            ['2026-01-15', '411000', 1180, 0], ['2026-01-15', '701000', 0, 1000], ['2026-01-15', '443100', 0, 180],
            ['2026-02-10', '601000', 400, 0], ['2026-02-10', '401000', 0, 400],
            ['2026-03-31', '661000', 300, 0], ['2026-03-31', '521000', 0, 300],
            ['2026-04-05', '521000', 1180, 0], ['2026-04-05', '411000', 0, 1180],
        ];
        foreach ($lignes as $n => [$date, $numero, $debit, $credit]) {
            $compte = PlanComptable::firstOrCreate(
                ['company_id' => $entreprise->id, 'numero_de_compte' => $numero],
                ['intitule' => 'Compte ' . $numero, 'user_id' => $this->admin->id]
            );
            EcritureComptable::create([
                'date' => $date, 'n_saisie' => 'P' . intdiv($n, 2), 'description_operation' => 'Test', 'reference_piece' => 'R' . $n,
                'plan_comptable_id' => $compte->id, 'code_journal_id' => $journal, 'debit' => $debit, 'credit' => $credit,
                'plan_analytique' => 0, 'company_id' => $entreprise->id, 'user_id' => $auteur ?? $this->admin->id,
                'exercices_comptables_id' => $exercice->id, 'statut' => 'approved',
            ]);
        }
    }

    public function test_mon_espace_puis_tableau_de_bord_de_chaque_entreprise(): void
    {
        foreach ($this->entreprises as $i => $entreprise) {
            $this->actingAs($this->admin)
                ->get(route('accountant.space.switch', $entreprise->id))
                ->assertRedirect(route('admin.dashboard'));

            $this->actingAs($this->admin)
                ->withSession(['current_company_id' => $entreprise->id])
                ->get(route('admin.dashboard'))
                ->assertOk()
                ->assertSee($entreprise->company_name);

            // Choix de l'exercice, puis retour au tableau de bord.
            $this->actingAs($this->admin)
                ->withSession(['current_company_id' => $entreprise->id])
                ->get(route('exercice_comptable.switch', $this->exercices[$i]->id))
                ->assertRedirect();

            $this->actingAs($this->admin)
                ->withSession(['current_company_id' => $entreprise->id, 'current_exercice_id' => $this->exercices[$i]->id])
                ->get(route('admin.dashboard'))
                ->assertOk();
        }
    }

    public function test_super_admin_qui_bascule_sur_une_entreprise(): void
    {
        $super = User::factory()->create(['role' => 'super_admin', 'super_admin_type' => 'primary']);

        foreach ($this->entreprises as $entreprise) {
            $this->actingAs($super)
                ->post(route('superadmin.switch.company', $entreprise->id))
                ->assertRedirect();

            $this->actingAs($super)
                ->withSession(['current_company_id' => $entreprise->id, 'switched_company_id' => $entreprise->id])
                ->get(route('admin.dashboard'))
                ->assertOk();
        }
    }

    public function test_comptable_et_saisies_d_un_utilisateur_supprime(): void
    {
        $comptable = User::factory()->create(['role' => 'comptable', 'company_id' => $this->entreprises[1]->id]);
        $this->ecritures($this->entreprises[1], $this->exercices[1], $comptable->id);
        DB::table('company_user')->insert([
            'company_id' => $this->entreprises[1]->id, 'user_id' => $comptable->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($comptable)
            ->withSession(['current_company_id' => $this->entreprises[1]->id])
            ->get(route('comptable.comptdashboard'))
            ->assertOk();

        // Ses saisies restent, sans auteur : « Utilisateur supprimé » (la clé
        // étrangère « mise à nul » est vérifiée par ses propres tests).
        EcritureComptable::withoutGlobalScopes()->where('user_id', $comptable->id)->update(['user_id' => null]);
        $comptable->delete();
        $this->assertGreaterThan(0, EcritureComptable::withoutGlobalScopes()->where('company_id', $this->entreprises[1]->id)->whereNull('user_id')->count());

        $this->actingAs($this->admin)
            ->withSession(['current_company_id' => $this->entreprises[1]->id])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Utilisateur supprimé');
    }

    public function test_api_mobile_courbe_mensuelle_sans_month(): void
    {
        \Laravel\Sanctum\Sanctum::actingAs($this->admin);

        $reponse = $this->getJson('/api/v1/dashboard?year=2026', ['X-Company-Id' => (string) $this->entreprises[0]->id])
            ->assertOk();

        $courbe = collect($reponse->json('stats.revenue_chart'))->keyBy('month');
        $this->assertCount(12, $courbe);
        // Janvier : 1000 de ventes (701) ; avril : aucun produit.
        $this->assertEquals(1000, $courbe[1]['total']);
        $this->assertEquals(0, $courbe[4]['total']);
    }

    public function test_compte_de_resultat_cree_avec_une_valeur_admise_par_mysql(): void
    {
        // plan_comptables.adding_strategy est un ENUM('auto', 'manuel',
        // 'imported') sous MySQL : « automatique » y faisait échouer la
        // clôture (Data truncated), pas sous SQLite où la colonne est un texte.
        $compte = \App\Services\ComptesDeResultat::pourOuCreer($this->entreprises[0]->id, 1500.0, $this->admin->id);

        $this->assertContains($compte->fresh()->adding_strategy, ['auto', 'manuel', 'imported']);
        $this->assertStringStartsWith('1301', $compte->numero_de_compte);
    }

    public function test_tableau_de_bord_sans_connexion_renvoie_a_la_connexion(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_ecriture_d_une_autre_comptabilite_introuvable_et_non_500(): void
    {
        $autre = EcritureComptable::where('company_id', $this->entreprises[1]->id)->value('id');
        $sienne = EcritureComptable::where('company_id', $this->entreprises[0]->id)->value('id');

        $this->actingAs($this->admin)
            ->withSession(['current_company_id' => $this->entreprises[0]->id])
            ->getJson(route('ecriture.edit', $autre))
            ->assertNotFound();

        // Cabinet basculé sur le second dossier : c'est la comptabilité ouverte qui compte.
        $this->actingAs($this->admin)
            ->withSession(['current_company_id' => $this->entreprises[1]->id])
            ->getJson(route('ecriture.edit', $autre))
            ->assertOk()
            ->assertJsonPath('ecriture.id', $autre);

        $this->actingAs($this->admin)
            ->withSession(['current_company_id' => $this->entreprises[0]->id])
            ->getJson(route('ecriture.edit', $sienne))
            ->assertOk();
    }

    public function test_fiche_tiers_sans_lpad_et_sans_les_comptes_des_autres(): void
    {
        $compte = PlanComptable::where('company_id', $this->entreprises[0]->id)->where('numero_de_compte', '411000')->first();
        PlanComptable::create(['company_id' => $this->entreprises[1]->id, 'numero_de_compte' => '409999', 'intitule' => 'Compte étranger', 'user_id' => $this->admin->id]);
        $tiers = PlanTiers::create([
            'company_id' => $this->entreprises[0]->id, 'user_id' => $this->admin->id,
            'numero_de_tiers' => '411CLI01', 'intitule' => 'Client test', 'type_de_tiers' => 'Client',
            'compte_general' => $compte->id,
        ]);

        $this->actingAs($this->admin)
            ->withSession(['current_company_id' => $this->entreprises[0]->id])
            ->get(route('plan_tiers.show', $tiers->id))
            ->assertOk()
            ->assertSee('411000')
            ->assertDontSee('Compte étranger');
    }
}
