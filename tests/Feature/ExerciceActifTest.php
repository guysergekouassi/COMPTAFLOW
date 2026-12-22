<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\User;
use App\Services\ExerciceActif;
use App\Support\SchemaDisponible;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Basculer sur une année, ou la créer, l'active : plus besoin de repasser par
 * la page des exercices. L'année de la barre latérale, celle marquée
 * « Activé » et celle où partent les écritures sont une seule et même année.
 * Le choix est propre à chaque personne : il ne déplace pas ses collègues.
 */
class ExerciceActifTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private User $collegue;
    private Company $societe;
    private ExerciceComptable $e2025;
    private ExerciceComptable $e2026;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-22 10:00:00');
        $this->artisan('migrate');
        SchemaDisponible::oublier();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->societe = Company::create(['company_name' => 'ACTIF SOC', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'actif@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 6]);
        $this->admin->update(['company_id' => $this->societe->id]);
        $this->collegue = User::factory()->create(['role' => 'admin', 'company_id' => $this->societe->id]);

        $this->e2025 = $this->exercice(2025, false);
        $this->e2026 = $this->exercice(2026, true);
    }

    protected function tearDown(): void
    {
        SchemaDisponible::oublier();
        parent::tearDown();
    }

    private function exercice(int $annee, bool $parDefaut, bool $cloture = false): ExerciceComptable
    {
        return ExerciceComptable::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id,
            'intitule' => "EXERCICE $annee", 'date_debut' => "$annee-01-01", 'date_fin' => "$annee-12-31",
            'is_active' => $parDefaut, 'cloturer' => $cloture]);
    }

    /** Nouvelle connexion : la session repart de zéro. */
    private function connexion(User $user): static
    {
        $this->flushSession();

        return $this->actingAs($user->fresh())->withSession(['current_company_id' => $this->societe->id]);
    }

    private function creer(string $debut, string $fin)
    {
        return $this->postJson(route('exercice_comptable.store'), ['date_debut' => $debut, 'date_fin' => $fin]);
    }

    /** L'exercice marqué « Activé » dans la page des exercices. */
    private function active(): array
    {
        return collect($this->getJson(route('exercice_comptable.data'))->assertOk()->json('data'))
            ->where('is_active', true)->pluck('id')->values()->all();
    }

    private function parDefaut(): array
    {
        return ExerciceComptable::withoutGlobalScopes()->where('company_id', $this->societe->id)
            ->where('is_active', 1)->pluck('id')->all();
    }

    private function barreLaterale(): string
    {
        $html = $this->get(route('exercice_comptable'))->assertOk()->getContent();
        $this->assertSame(1, preg_match('/fa-calendar-check.*?<span class="fw-bold text-dark">([^<]*)</s', $html, $m));

        return trim($m[1]);
    }

    public function test_un_exercice_cree_est_active_sans_autre_etape(): void
    {
        $this->connexion($this->admin);
        $id = $this->creer('2027-01-01', '2027-12-31')->assertOk()->assertJsonPath('success', true)->json('exercice.id');

        $this->assertSame([$id], $this->active());
        $this->assertSame('EXERCICE 2027', $this->barreLaterale());

        // Et encore après une nouvelle connexion.
        $this->connexion($this->admin);
        $this->assertSame([$id], $this->active());
        $this->assertSame('EXERCICE 2027', $this->barreLaterale());
    }

    public function test_un_exercice_ancien_cree_est_active_aussi(): void
    {
        $this->connexion($this->admin);
        $id = $this->creer('2023-01-01', '2023-12-31')->assertOk()->json('exercice.id');

        $this->assertSame([$id], $this->active());
    }

    public function test_le_premier_exercice_devient_celui_de_l_entreprise(): void
    {
        ExerciceComptable::withoutGlobalScopes()->where('company_id', $this->societe->id)->delete();
        $this->connexion($this->admin);
        $id = $this->creer('2026-01-01', '2026-12-31')->assertOk()->json('exercice.id');

        $this->assertSame([$id], $this->parDefaut());
        $this->connexion($this->collegue);
        $this->assertSame([$id], $this->active());
    }

    public function test_basculer_dans_la_barre_laterale_active_l_annee(): void
    {
        $this->connexion($this->admin);
        $this->assertSame('EXERCICE 2026', $this->barreLaterale());

        $this->getJson(route('exercice_comptable.switch', $this->e2025->id))->assertOk()
            ->assertJsonPath('exercice.id', $this->e2025->id);

        $this->assertSame([$this->e2025->id], $this->active());
        $this->assertSame('EXERCICE 2025', $this->barreLaterale());

        $this->connexion($this->admin);
        $this->assertSame([$this->e2025->id], $this->active());
        $this->assertSame('EXERCICE 2025', $this->barreLaterale());
        $this->assertSame($this->e2025->id, session('current_exercice_id'));
    }

    public function test_les_collegues_gardent_leur_annee(): void
    {
        $this->connexion($this->admin);
        $this->get(route('exercice_comptable.switch', $this->e2025->id))->assertRedirect();
        $this->creer('2027-01-01', '2027-12-31')->assertOk();

        $this->assertSame([$this->e2026->id], $this->parDefaut());
        $this->connexion($this->collegue);
        $this->assertSame([$this->e2026->id], $this->active());
        $this->assertSame('EXERCICE 2026', $this->barreLaterale());
    }

    public function test_seul_sur_le_dossier_l_annee_devient_aussi_celle_de_l_entreprise(): void
    {
        $this->collegue->update(['company_id' => null]);
        $this->connexion($this->admin);
        $this->get(route('exercice_comptable.switch', $this->e2025->id))->assertRedirect();

        $this->assertSame([$this->e2025->id], $this->parDefaut());
    }

    public function test_le_bouton_de_la_page_vaut_pour_soi_et_pour_qui_n_a_rien_choisi(): void
    {
        $this->connexion($this->collegue);
        $this->get(route('exercice_comptable.switch', $this->e2026->id));

        $this->connexion($this->admin);
        $this->post(route('exercice_comptable.activate', $this->e2025->id))->assertSessionHas('success');
        $this->assertSame([$this->e2025->id], $this->active());
        $this->assertSame([$this->e2025->id], $this->parDefaut());

        $this->connexion($this->collegue);
        $this->assertSame([$this->e2026->id], $this->active());

        $nouveau = User::factory()->create(['role' => 'admin', 'company_id' => $this->societe->id]);
        $this->connexion($nouveau);
        $this->assertSame([$this->e2025->id], $this->active());
    }

    public function test_un_exercice_cloture_se_consulte_sans_etre_rouvert(): void
    {
        $this->e2025->update(['cloturer' => 1]);
        $this->connexion($this->admin);
        $this->get(route('exercice_comptable.switch', $this->e2025->id))
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'consultation'));

        $this->assertSame([$this->e2025->id], $this->active());
        $this->assertTrue($this->e2025->fresh()->cloturer);
        $this->get(route('exercice_comptable'))->assertSee('Clôturé, en consultation');

        // L'activer depuis la page ne l'impose pas aux autres.
        $this->post(route('exercice_comptable.activate', $this->e2025->id));
        $this->assertSame([$this->e2026->id], $this->parDefaut());
        $this->assertTrue($this->e2025->fresh()->cloturer);
    }

    public function test_un_membre_a_acces_limite_change_d_annee_pour_lui_seulement(): void
    {
        $this->e2025->update(['cloturer' => 0]);
        $membre = User::factory()->create(['role' => null, 'company_id' => $this->societe->id,
            'created_by_id' => $this->admin->id, 'habilitations' => ['compta.dashboard' => '1']]);
        DB::table('company_user')->insert(['company_id' => $this->societe->id, 'user_id' => $membre->id,
            'role' => 'collaborateur', 'habilitations' => json_encode(['compta.dashboard' => '1'])]);

        $this->connexion($membre);
        $this->getJson(route('exercice_comptable.switch', $this->e2025->id))->assertOk();
        $this->assertSame($this->e2025->id, ExerciceActif::pour($this->societe->id, $membre)->id);
        $this->postJson(route('exercice_comptable.activate', $this->e2025->id))->assertForbidden();
        $this->assertSame([$this->e2026->id], $this->parDefaut());

        // Un exercice clôturé lui reste caché.
        $clos = $this->exercice(2024, false, true);
        $this->getJson(route('exercice_comptable.switch', $clos->id))->assertNotFound();
    }

    public function test_l_annee_d_une_autre_entreprise_est_refusee(): void
    {
        $autre = Company::create(['company_name' => 'AUTRE SOC', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'autre@test.ci', 'user_id' => $this->collegue->id, 'account_digits' => 6]);
        $etranger = ExerciceComptable::create(['company_id' => $autre->id, 'user_id' => $this->collegue->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0]);

        $this->connexion($this->admin);
        $this->getJson(route('exercice_comptable.switch', $etranger->id))->assertNotFound();
        $this->assertSame([$this->e2026->id], $this->active());
    }

    public function test_un_super_admin_en_bascule_ne_change_pas_l_annee_du_client(): void
    {
        $this->connexion($this->admin)->withSession(['original_super_admin_id' => 1]);
        $this->get(route('exercice_comptable.switch', $this->e2025->id));
        $this->assertSame([$this->e2025->id], $this->active());

        $this->connexion($this->admin);
        $this->assertSame([$this->e2026->id], $this->active());
    }

    public function test_la_saisie_suit_l_annee_activee(): void
    {
        $journal = CodeJournal::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id,
            'code_journal' => 'OD', 'intitule' => 'Divers', 'type' => 'Opérations Diverses', 'traitement_analytique' => 0]);
        $comptes = [];
        foreach (['601100', '401100'] as $numero) {
            $comptes[] = PlanComptable::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id,
                'numero_de_compte' => $numero, 'intitule' => $numero])->id;
        }
        $ligne = fn ($compte, $debit, $credit) => ['date' => '2025-03-10', 'n_saisie' => 'S1', 'description_operation' => 'Achat 2025',
            'code_journal_id' => $journal->id, 'plan_comptable_id' => $compte, 'debit' => $debit, 'credit' => $credit, 'plan_analytique' => 0];

        $this->connexion($this->admin);
        $this->get(route('exercice_comptable.switch', $this->e2025->id));
        // Sans exercice dans l'envoi : avant, l'écriture partait contrôlée sur 2026 et était refusée.
        $this->postJson('/ecritures-comptables/store', ['ecritures' => [$ligne($comptes[0], 1000.55, 0), $ligne($comptes[1], 0, 1000.55)]])
            ->assertSuccessful();

        $this->assertSame(2, EcritureComptable::withoutGlobalScopes()->where('exercices_comptables_id', $this->e2025->id)->count());
        $this->assertSame(0, EcritureComptable::withoutGlobalScopes()->where('exercices_comptables_id', $this->e2026->id)->count());
    }

    public function test_la_cloture_active_l_exercice_suivant(): void
    {
        $this->e2025->update(['resultat_passe' => true]);
        ExerciceActif::definirParDefaut($this->e2025);

        $this->connexion($this->collegue);
        $this->get(route('exercice_comptable.switch', $this->e2025->id));

        $this->connexion($this->admin);
        $this->get(route('exercice_comptable.switch', $this->e2025->id));
        $this->patch(route('exercice_comptable.cloturer', $this->e2025->id))->assertSessionHas('success');

        $this->assertTrue($this->e2025->fresh()->cloturer);
        $this->assertSame([$this->e2026->id], $this->active());
        $this->assertSame([$this->e2026->id], $this->parDefaut());
        $this->connexion($this->collegue);
        $this->assertSame([$this->e2026->id], $this->active());
    }

    public function test_supprimer_l_annee_active_rend_une_annee_valable(): void
    {
        $this->connexion($this->admin);
        $id = $this->creer('2027-01-01', '2027-12-31')->assertOk()->json('exercice.id');
        $this->delete(route('exercice_comptable.destroy', $id))->assertRedirect();

        $this->assertSame([$this->e2026->id], $this->active());
        $this->assertSame('EXERCICE 2026', $this->barreLaterale());
    }

    public function test_deux_exercices_courts_de_la_meme_annee_restent_visibles(): void
    {
        $this->e2026->update(['date_fin' => '2026-06-30']);
        $second = ExerciceComptable::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-07-01', 'date_fin' => '2026-12-31', 'is_active' => false, 'cloturer' => 0]);

        $this->connexion($this->admin);
        $this->get(route('exercice_comptable'))->assertOk()
            ->assertSee(route('exercice_comptable.switch', $this->e2026->id), false)
            ->assertSee(route('exercice_comptable.switch', $second->id), false)
            ->assertSee('01/07/2026 au 31/12/2026');
    }

    public function test_l_application_mobile_suit_l_annee_ouverte_activee_sur_le_site(): void
    {
        $this->connexion($this->admin);
        $this->get(route('exercice_comptable.switch', $this->e2025->id));
        $this->flushSession();

        $this->assertSame($this->e2025->id, ExerciceActif::pourLeMobile($this->societe->id, $this->admin)->id);
        $this->e2025->update(['cloturer' => 1]);
        $this->assertSame($this->e2026->id, ExerciceActif::pourLeMobile($this->societe->id, $this->admin)->id);
        $this->assertSame($this->e2026->id, ExerciceActif::pourLeMobile($this->societe->id, $this->collegue)->id);
    }

    public function test_sans_la_migration_le_changement_d_annee_marche_pour_la_session(): void
    {
        Schema::drop('exercices_actifs');
        SchemaDisponible::oublier();

        $this->connexion($this->admin);
        $this->get(route('exercice_comptable.switch', $this->e2025->id))->assertRedirect();
        $this->assertSame([$this->e2025->id], $this->active());
        $this->creer('2027-01-01', '2027-12-31')->assertOk();
        $this->assertSame('EXERCICE 2027', $this->barreLaterale());
    }
}
