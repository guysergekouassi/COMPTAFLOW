<?php

namespace Tests\Feature;

use App\Models\Brouillon;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\PlanTiers;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Liste des écritures, hubs (journaux / tiers), modification par lot,
 * doublons et page « À reprendre » : filtres et cloisonnement par société.
 */
class ListeEcrituresEtCorrectionsTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $societe;
    private Company $autre;
    private ExerciceComptable $exercice;
    private ExerciceComptable $exerciceAutre;
    private CodeJournal $achats;
    private CodeJournal $sansType;
    private PlanComptable $c601;
    private PlanComptable $c401;
    private PlanTiers $fournisseur;
    private PlanTiers $tiersSansType;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->societe = Company::create(['company_name' => 'SOC A', 'activity' => 'Test', 'juridique_form' => 'SA', 'email_adresse' => 'a@test.ci', 'user_id' => $this->admin->id]);
        $this->autre = Company::create(['company_name' => 'SOC B', 'activity' => 'Test', 'juridique_form' => 'SA', 'email_adresse' => 'b@test.ci', 'user_id' => $this->admin->id]);
        $this->admin->update(['company_id' => $this->societe->id]);

        $this->exercice = $this->exercicePour($this->societe);
        $this->exerciceAutre = $this->exercicePour($this->autre);

        $this->achats = CodeJournal::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'code_journal' => 'ACH', 'intitule' => 'Achats', 'type' => 'Achats', 'traitement_analytique' => 0]);
        $this->sansType = CodeJournal::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'code_journal' => 'OD', 'intitule' => 'Divers', 'type' => null, 'traitement_analytique' => 0]);

        $this->c601 = PlanComptable::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'numero_de_compte' => '601100', 'intitule' => 'Achats']);
        $this->c401 = PlanComptable::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'numero_de_compte' => '401100', 'intitule' => 'Fournisseurs']);
        // Type renseigné autrement que « Fournisseur » : avant, le lien de
        // catégorie exigeait racine 40 ET type « Fournisseur% » et ne montrait rien.
        $this->fournisseur = PlanTiers::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'numero_de_tiers' => '4010001', 'intitule' => 'FOURNISSEUR UN', 'type_de_tiers' => '']);
        $this->tiersSansType = PlanTiers::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'numero_de_tiers' => 'X001', 'intitule' => 'TIERS LIBRE', 'type_de_tiers' => 'Partenaire']);
    }

    private function exercicePour(Company $c): ExerciceComptable
    {
        return ExerciceComptable::create([
            'company_id' => $c->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
    }

    private function piece(string $n, CodeJournal $j, float $montant, ?PlanTiers $tiers = null, array $extra = []): array
    {
        $base = [
            'date' => '2026-03-01', 'n_saisie' => $n, 'description_operation' => 'Achat ' . $n, 'reference_piece' => 'F-' . $n,
            'code_journal_id' => $j->id, 'plan_analytique' => 0, 'company_id' => $this->societe->id, 'user_id' => $this->admin->id,
            'exercices_comptables_id' => $this->exercice->id, 'statut' => 'approved',
        ];
        return [
            EcritureComptable::create(array_merge($base, $extra) + ['plan_comptable_id' => $this->c601->id, 'debit' => $montant, 'credit' => 0]),
            EcritureComptable::create(array_merge($base, $extra) + ['plan_comptable_id' => $this->c401->id, 'plan_tiers_id' => $tiers?->id, 'debit' => 0, 'credit' => $montant]),
        ];
    }

    private function sessionSociete(): array
    {
        return ['current_company_id' => $this->societe->id, 'current_exercice_id' => $this->exercice->id];
    }

    private function partiel(string $url)
    {
        return $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->withHeaders(['X-Liste-Partielle' => '1'])->getJson($url);
    }

    public function test_liste_page_et_rechargement_partiel(): void
    {
        $this->piece('P1', $this->achats, 1000, $this->fournisseur);
        $this->piece('P2', $this->sansType, 500);

        $this->actingAs($this->admin)->withSession($this->sessionSociete())->get('/accounting_entry_list')
            ->assertOk()->assertSee('P1')->assertSee('P2')->assertSee('Équilibré');

        $json = $this->partiel('/accounting_entry_list?recherche=F-P1')->assertOk()->json();
        $this->assertSame(1, $json['total']);
        $this->assertStringContainsString('P1', $json['lignes']);
        $this->assertStringNotContainsString('>P2<', $json['lignes']);
    }

    public function test_liens_des_hubs_retrouvent_les_ecritures(): void
    {
        $this->piece('P1', $this->achats, 1000, $this->fournisseur);
        $this->piece('P2', $this->sansType, 500);
        $this->piece('P3', $this->achats, 300, $this->tiersSansType);

        // Groupe « Autres » (journal sans type) : n'affichait rien.
        $this->assertSame(1, $this->partiel('/accounting_entry_list?journal_type=Autres')->json('total'));
        $this->assertSame(2, $this->partiel('/accounting_entry_list?journal_type=Achats')->json('total'));
        $this->assertSame(1, $this->partiel('/accounting_entry_list?journal_id=' . $this->sansType->id)->json('total'));
        // Catégorie de tiers par racine (401… sans type) et par type.
        $this->assertSame(1, $this->partiel('/accounting_entry_list?tiers_categorie=FOURNISSEURS')->json('total'));
        $this->assertSame(1, $this->partiel('/accounting_entry_list?tiers_categorie=PARTENAIRE')->json('total'));
        $this->assertSame(1, $this->partiel('/accounting_entry_list?plan_tiers_id=' . $this->fournisseur->id)->json('total'));

        // Les hubs pointent vers ces mêmes filtres.
        $this->actingAs($this->admin)->withSession($this->sessionSociete())->get('/ecritures/hub')
            ->assertOk()->assertSee('journal_type=Autres', false)->assertSee('journal_id=' . $this->achats->id, false);
        $this->actingAs($this->admin)->withSession($this->sessionSociete())->get('/tiers/hub')
            ->assertOk()->assertSee('tiers_categorie=FOURNISSEURS', false)->assertSee('plan_tiers_id=' . $this->fournisseur->id, false);
    }

    public function test_liste_et_hubs_ne_montrent_rien_d_une_autre_societe(): void
    {
        $journalB = CodeJournal::create(['company_id' => $this->autre->id, 'user_id' => $this->admin->id, 'code_journal' => 'SECRET', 'intitule' => 'Journal B', 'traitement_analytique' => 0]);
        EcritureComptable::create([
            'date' => '2026-03-01', 'n_saisie' => 'SECRET-B', 'description_operation' => 'Autre société', 'code_journal_id' => $journalB->id,
            'plan_comptable_id' => $this->c601->id, 'debit' => 10, 'credit' => 0, 'plan_analytique' => 0,
            'company_id' => $this->autre->id, 'user_id' => $this->admin->id, 'exercices_comptables_id' => $this->exerciceAutre->id, 'statut' => 'approved',
        ]);
        $this->piece('P1', $this->achats, 1000);

        $this->assertSame(0, $this->partiel('/accounting_entry_list?journal_id=' . $journalB->id)->json('total'));
        $this->actingAs($this->admin)->withSession($this->sessionSociete())->get('/accounting_entry_list')->assertOk()->assertDontSee('SECRET-B');
        $this->actingAs($this->admin)->withSession($this->sessionSociete())->get('/ecritures/hub')->assertOk()->assertDontSee('SECRET');
    }

    public function test_modification_par_lot_cloisonnee(): void
    {
        [$a1] = $this->piece('P1', $this->achats, 1000);
        $journalB = CodeJournal::create(['company_id' => $this->autre->id, 'user_id' => $this->admin->id, 'code_journal' => 'B', 'intitule' => 'B', 'traitement_analytique' => 0]);
        $compteB = PlanComptable::create(['company_id' => $this->autre->id, 'user_id' => $this->admin->id, 'numero_de_compte' => '601999', 'intitule' => 'Compte B']);
        $ligneB = EcritureComptable::create([
            'date' => '2026-03-01', 'n_saisie' => 'B1', 'description_operation' => 'Ligne B', 'code_journal_id' => $journalB->id,
            'plan_comptable_id' => $compteB->id, 'debit' => 10, 'credit' => 0, 'plan_analytique' => 0,
            'company_id' => $this->autre->id, 'user_id' => $this->admin->id, 'exercices_comptables_id' => $this->exerciceAutre->id, 'statut' => 'approved',
        ]);

        // Identifiant forgé d'une autre société glissé dans le lot : ignoré.
        $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->postJson('/adjustment/bulk-update', ['ids' => [$a1->id, $ligneB->id], 'field' => 'description_operation', 'value' => 'Nouveau libellé'])
            ->assertOk()->assertJson(['success' => true, 'updated' => 1]);
        $this->assertSame('Nouveau libellé', $a1->fresh()->description_operation);
        $this->assertSame('Ligne B', $ligneB->fresh()->description_operation);

        // Uniquement des lignes d'une autre société : refusé.
        $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->postJson('/adjustment/bulk-update', ['ids' => [$ligneB->id], 'field' => 'reference_piece', 'value' => 'X'])
            ->assertStatus(422);
        $this->assertNull($ligneB->fresh()->reference_piece);

        // Compte cible d'une autre société : refusé.
        $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->postJson('/adjustment/bulk-update', ['ids' => [$a1->id], 'field' => 'plan_comptable_id', 'value' => (string) $compteB->id])
            ->assertStatus(422);
        $this->assertSame($this->c601->id, $a1->fresh()->plan_comptable_id);

        // Champ non autorisé : refusé.
        $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->postJson('/adjustment/bulk-update', ['ids' => [$a1->id], 'field' => 'company_id', 'value' => (string) $this->autre->id])
            ->assertStatus(422);
        $this->assertSame($this->societe->id, $a1->fresh()->company_id);

        // Cas nominal : changement de compte et retrait du tiers.
        $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->postJson('/adjustment/bulk-update', ['ids' => [$a1->id], 'field' => 'plan_comptable_id', 'value' => (string) $this->c401->id])
            ->assertOk();
        $this->assertSame($this->c401->id, $a1->fresh()->plan_comptable_id);

        // La recherche de comptes ne propose que ceux de la société.
        $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->getJson('/adjustment/search-references?type=account&q=601')
            ->assertOk()->assertJsonMissing(['text' => '601999 - Compte B']);
    }

    public function test_modification_par_lot_filtre_automatique(): void
    {
        $this->piece('P1', $this->achats, 1000);
        $this->piece('P2', $this->sansType, 500);
        $this->actingAs($this->admin)->withSession($this->sessionSociete())->get('/adjustment/bulk-edit')->assertOk()->assertDontSee('Filtrer</button>', false);
        $this->assertSame(2, $this->partiel('/adjustment/bulk-edit?journal_id=' . $this->sansType->id)->json('total'));
    }

    public function test_doublons_par_piece(): void
    {
        $this->piece('P1', $this->achats, 1000);
        $this->piece('P1BIS', $this->achats, 1000);
        $this->piece('P2', $this->achats, 700);

        $json = $this->partiel('/adjustment/duplicates')->assertOk()->json();
        $this->assertSame(1, $json['total']);
        $this->assertStringContainsString('P1BIS', $json['groupes']);
        $this->assertStringNotContainsString('>P2<', $json['groupes']);
        $this->assertSame(0, $this->partiel('/adjustment/duplicates?montant_min=5000')->json('total'));
        $this->assertSame(0, $this->partiel('/adjustment/duplicates?journal_id=' . $this->sansType->id)->json('total'));
    }

    public function test_a_reprendre_reunit_rejets_et_brouillons(): void
    {
        $this->piece('REJ1', $this->achats, 100, null, ['statut' => 'rejected']);
        Brouillon::create(['batch_id' => 'lot-a', 'source' => 'manuel', 'date' => '2026-03-01', 'description_operation' => 'Brouillon A',
            'plan_comptable_id' => $this->c601->id, 'debit' => 10, 'credit' => 0, 'user_id' => $this->admin->id, 'company_id' => $this->societe->id]);
        Brouillon::create(['batch_id' => 'lot-b', 'source' => 'manuel', 'date' => '2026-03-01', 'description_operation' => 'Brouillon SOCIETE B',
            'plan_comptable_id' => $this->c601->id, 'debit' => 10, 'credit' => 0, 'user_id' => $this->admin->id, 'company_id' => $this->autre->id]);

        $page = $this->actingAs($this->admin)->withSession($this->sessionSociete())->get('/ecritures/a-reprendre');
        $page->assertOk()->assertSee('REJ1')->assertSee('Brouillon A')->assertDontSee('Brouillon SOCIETE B');

        // Anciennes adresses redirigées.
        $this->actingAs($this->admin)->withSession($this->sessionSociete())->get('/ecritures/rejetees')->assertRedirectContains('/ecritures/a-reprendre?section=rejetees');
        $this->actingAs($this->admin)->withSession($this->sessionSociete())->get('/brouillons')->assertRedirectContains('/ecritures/a-reprendre?section=brouillons');

        // Suppression d'un brouillon d'une autre société : sans effet.
        $this->actingAs($this->admin)->withSession($this->sessionSociete())->delete('/brouillons/lot-b');
        $this->assertSame(1, Brouillon::where('batch_id', 'lot-b')->count());
    }
}
