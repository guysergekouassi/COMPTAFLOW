<?php

namespace Tests\Feature;

use App\Models\Approval;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\User;
use App\Services\ControleEcriture;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Contrôle commun des écritures (cahier de tests ComptaFlow) :
 *
 *   CF-SAI-002  une pièce déséquilibrée (100 000 / 99 999) est refusée côté
 *               serveur, au centime près (l'ancienne tolérance de 0,10 laissait
 *               passer 9 centimes d'écart) ;
 *   CF-SAI-003  un compte absent du plan de la société (inexistant ou d'une
 *               autre société) est refusé côté serveur ;
 *   CF-SAI-004  125 478,2365 est refusé avec un message clair au lieu d'être
 *               arrondi en silence à 125 478,24 par la base.
 *
 * Et : rien ne se crée, ne se modifie ni ne se supprime dans un exercice
 * clôturé.
 *
 * Et : modifier une seule ligne d'une écriture validée ne peut plus la
 * déséquilibrer ; l'API mobile ne s'attribue plus le statut « approuvé » et
 * contrôle l'équilibre ; les routes /ecriture sans contrôle sont retirées.
 */
class ControleCommunEcrituresTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $societe;
    private ExerciceComptable $exercice;
    private CodeJournal $journal;
    private PlanComptable $achats;
    private PlanComptable $fournisseurs;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->societe = Company::create(['company_name' => 'Contrôle', 'activity' => 'T', 'juridique_form' => 'SA', 'email_adresse' => 'controle@test.ci', 'user_id' => $this->admin->id]);
        $this->admin->update(['company_id' => $this->societe->id]);

        $this->exercice = $this->exerciceDe('2026-01-01', '2026-12-31', ouvert: true);
        $this->journal = CodeJournal::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'code_journal' => 'OD', 'intitule' => 'Divers', 'traitement_analytique' => 0]);
        $this->achats = PlanComptable::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'numero_de_compte' => '601100', 'intitule' => 'Achats']);
        $this->fournisseurs = PlanComptable::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'numero_de_compte' => '401100', 'intitule' => 'Fournisseurs']);
    }

    private function exerciceDe(string $debut, string $fin, bool $ouvert): ExerciceComptable
    {
        return ExerciceComptable::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id,
            'intitule' => 'EX ' . substr($debut, 0, 4), 'date_debut' => $debut, 'date_fin' => $fin,
            'is_active' => $ouvert, 'cloturer' => $ouvert ? 0 : 1]);
    }

    private function enSociete()
    {
        return $this->actingAs($this->admin)->withSession([
            'current_company_id' => $this->societe->id,
            'current_exercice_id' => $this->exercice->id,
        ]);
    }

    private function ligneSaisie($debit, $credit, PlanComptable $compte, string $piece = 'P1'): array
    {
        return ['n_saisie' => $piece, 'date' => '2026-03-01', 'code_journal_id' => $this->journal->id,
            'plan_comptable_id' => $compte->id, 'description_operation' => 'Achat',
            'exercices_comptables_id' => $this->exercice->id, 'debit' => $debit, 'credit' => $credit];
    }

    private function ligneEnBase(ExerciceComptable $exercice, PlanComptable $compte, $debit, $credit, string $piece = 'P1', string $date = '2026-03-01'): EcritureComptable
    {
        return EcritureComptable::withoutGlobalScopes()->create(['date' => $date, 'n_saisie' => $piece,
            'description_operation' => 'Achat', 'code_journal_id' => $this->journal->id,
            'plan_comptable_id' => $compte->id, 'debit' => $debit, 'credit' => $credit, 'plan_analytique' => 0,
            'company_id' => $this->societe->id, 'user_id' => $this->admin->id,
            'exercices_comptables_id' => $exercice->id, 'statut' => 'approved']);
    }

    private function nombreDeLignes(): int
    {
        return EcritureComptable::withoutGlobalScopes()->where('company_id', $this->societe->id)->count();
    }

    public function test_le_controle_lui_meme(): void
    {
        // CF-SAI-004 : plus de 2 décimales, refus clair.
        $this->assertStringContainsString('plus de 2 décimales', ControleEcriture::erreurMontant(125478.2365));
        $this->assertStringContainsString('plus de 2 décimales', ControleEcriture::erreurMontant('125478.2365'));
        $this->assertNull(ControleEcriture::erreurMontant(125478.23));
        $this->assertNull(ControleEcriture::erreurMontant('125478.2300'));
        $this->assertNull(ControleEcriture::erreurMontant(null));
        $this->assertNotNull(ControleEcriture::erreurMontant('abc'));
        $this->assertNotNull(ControleEcriture::erreurMontant(-5));
        $this->assertSame(12547823, ControleEcriture::centimes('125478.23'));
        $this->assertSame(10, ControleEcriture::centimes(0.1));

        // CF-SAI-002 : équilibre au centime, sans erreur de flottant.
        $this->assertNull(ControleEcriture::erreurEquilibre([['debit' => 0.1, 'credit' => 0], ['debit' => 0.2, 'credit' => 0], ['debit' => 0, 'credit' => 0.3]]));
        $this->assertNotNull(ControleEcriture::erreurEquilibre([['debit' => 1000, 'credit' => 0], ['debit' => 0, 'credit' => 999.99]]));
        $this->assertNotNull(ControleEcriture::erreurEquilibre([['debit' => 1000, 'credit' => 0], ['debit' => 0, 'credit' => 999.91]]));
    }

    public function test_saisie_refuse_ecart_de_centimes_et_plus_de_deux_decimales(): void
    {
        // CF-SAI-002 : la ligne du cahier, 100 000 / 99 999.
        $this->enSociete()->postJson('/api/ecritures/multiple', ['ecritures' => [
            $this->ligneSaisie(100000, 0, $this->achats), $this->ligneSaisie(0, 99999, $this->fournisseurs),
        ]])->assertStatus(422);

        // CF-SAI-003 : compte absent du plan (inexistant, ou d'une autre société).
        $autre = Company::create(['company_name' => 'Autre', 'activity' => 'T', 'juridique_form' => 'SA', 'email_adresse' => 'autre-ctl@test.ci', 'user_id' => $this->admin->id]);
        $compteAutre = PlanComptable::create(['company_id' => $autre->id, 'user_id' => $this->admin->id, 'numero_de_compte' => '999999', 'intitule' => 'Ailleurs']);
        $inexistant = new PlanComptable(['numero_de_compte' => '999998']);
        $inexistant->id = 999999;
        foreach ([$compteAutre, $inexistant] as $compte) {
            $this->enSociete()->postJson('/api/ecritures/multiple', ['ecritures' => [
                $this->ligneSaisie(1000, 0, $this->achats), $this->ligneSaisie(0, 1000, $compte),
            ]])->assertStatus(422);
        }

        // 9 centimes d'écart passaient sous l'ancienne tolérance de 0,10.
        $this->enSociete()->postJson('/api/ecritures/multiple', ['ecritures' => [
            $this->ligneSaisie(1000, 0, $this->achats), $this->ligneSaisie(0, 999.91, $this->fournisseurs),
        ]])->assertStatus(422)->assertJsonPath('success', false);

        // CF-SAI-004 : 125 478,2365 n'est pas arrondi, il est refusé.
        $reponse = $this->enSociete()->postJson('/api/ecritures/multiple', ['ecritures' => [
            $this->ligneSaisie(125478.2365, 0, $this->achats), $this->ligneSaisie(0, 125478.2365, $this->fournisseurs),
        ]])->assertStatus(422);
        $this->assertStringContainsString('plus de 2 décimales', $reponse->json('error'));
        $this->assertSame(0, $this->nombreDeLignes());

        // Usage normal : la pièce équilibrée au centime passe, montants intacts.
        $this->enSociete()->postJson('/api/ecritures/multiple', ['ecritures' => [
            $this->ligneSaisie(125478.23, 0, $this->achats), $this->ligneSaisie(0, 125478.23, $this->fournisseurs),
        ]])->assertOk()->assertJsonPath('success', true);
        $this->assertSame(2, $this->nombreDeLignes());
        $this->assertEqualsWithDelta(125478.23, (float) EcritureComptable::withoutGlobalScopes()->where('company_id', $this->societe->id)->sum('debit'), 0.001);
    }

    public function test_modifier_une_ligne_ne_desequilibre_plus_la_piece(): void
    {
        $debit = $this->ligneEnBase($this->exercice, $this->achats, 1000, 0);
        $this->ligneEnBase($this->exercice, $this->fournisseurs, 0, 1000);

        $donnees = fn ($montant) => ['date' => '2026-03-01', 'description_operation' => 'Achat corrigé',
            'compte_general' => $this->achats->id, 'plan_analytique' => 0, 'debit' => $montant, 'credit' => 0];

        foreach (['/accounting_entry_real_goupes/', '/plan_comptable_ecritures/', '/plan_tiers_ecritures/'] as $adresse) {
            $this->enSociete()->put($adresse . $debit->id, $donnees(1500))->assertSessionHasErrors('ecriture');
            $this->enSociete()->put($adresse . $debit->id, $donnees('1000.555'))->assertSessionHasErrors('ecriture');
            $this->assertEquals(1000, (float) $debit->fresh()->debit, $adresse);
        }

        // Le libellé, lui, se corrige toujours (montants inchangés).
        $this->enSociete()->put('/accounting_entry_real_goupes/' . $debit->id, $donnees(1000))->assertSessionHasNoErrors();
        $this->assertSame('Achat corrigé', $debit->fresh()->description_operation);
    }

    public function test_modification_groupee_controle_toute_la_piece(): void
    {
        $debit = $this->ligneEnBase($this->exercice, $this->achats, 1000, 0);
        $this->ligneEnBase($this->exercice, $this->fournisseurs, 0, 1000);

        // N'envoyer qu'une ligne « équilibrée » sur elle-même ne suffit plus :
        // la pièce relue en base serait déséquilibrée.
        $ligne = ['id' => $debit->id, 'date' => '2026-03-01', 'n_saisie' => 'P1', 'description' => 'Achat',
            'plan_comptable_id' => $this->achats->id, 'debit' => 500, 'credit' => 500];
        $this->enSociete()->postJson('/accounting_entry_real_goupes', ['lignes' => [$ligne]])->assertStatus(422);
        $this->assertEquals(1000, (float) $debit->fresh()->debit);

        // Écran plan comptable groupé : même contrôle.
        $lignePlan = ['id' => $debit->id, 'date' => '2026-03-01', 'n_saisie' => 'P1', 'reference' => null, 'description' => 'Achat',
            'journal_saisie' => '', 'compte_general' => $this->achats->id, 'compte_tiers' => '', 'plan_analytique' => 0,
            'debit' => '1500.00', 'credit' => '0.00'];
        $this->enSociete()->postJson('/plan_comptable_ecritures_groupes', ['lignes' => [$lignePlan]])->assertStatus(422);
        $this->enSociete()->postJson('/plan_tiers_ecritures_groupes', ['lignes' => [$lignePlan]])->assertStatus(422);
        $this->assertEquals(1000, (float) $debit->fresh()->debit);

        // Libellé seul : accepté.
        $lignePlan['debit'] = '1000.00';
        $lignePlan['description'] = 'Achat revu';
        $r = $this->enSociete()->postJson('/plan_comptable_ecritures_groupes', ['lignes' => [$lignePlan]]);
        $this->assertSame(200, $r->status(), (string) $r->getContent());
        $this->assertSame('Achat revu', $debit->fresh()->description_operation);
    }

    public function test_exercice_cloture_rien_ne_se_cree_modifie_ni_supprime(): void
    {
        // CF-SAI-003
        $clos = $this->exerciceDe('2025-01-01', '2025-12-31', ouvert: false);
        $ligne = $this->ligneEnBase($clos, $this->achats, 1000, 0, 'C1', '2025-06-01');
        $this->ligneEnBase($clos, $this->fournisseurs, 0, 1000, 'C1', '2025-06-01');

        $session = ['current_company_id' => $this->societe->id, 'current_exercice_id' => $clos->id];

        $this->actingAs($this->admin)->withSession($session)->deleteJson('/ecritures/saisie/C1')->assertStatus(422);
        $this->actingAs($this->admin)->withSession($session)->deleteJson('/ecriture-delete-by-saisie/C1')->assertStatus(422);
        $this->actingAs($this->admin)->withSession($session)->deleteJson('/ecritures/delete-all')->assertStatus(422);
        $this->actingAs($this->admin)->withSession($session)->deleteJson('/accounting_entry_real_goupes/supprimer/C1')->assertStatus(422);
        $this->actingAs($this->admin)->withSession($session)->put('/accounting_entry_real_goupes/' . $ligne->id, [
            'date' => '2025-06-01', 'description_operation' => 'Retouche', 'compte_general' => $this->achats->id,
            'plan_analytique' => 0, 'debit' => 1000, 'credit' => 0,
        ])->assertSessionHasErrors('ecriture');

        $this->assertSame(2, EcritureComptable::withoutGlobalScopes()->where('exercices_comptables_id', $clos->id)->count());
        $this->assertSame('Achat', $ligne->fresh()->description_operation);

        // L'exercice ouvert, lui, se vide normalement.
        $this->ligneEnBase($this->exercice, $this->achats, 10, 0, 'O1');
        $this->ligneEnBase($this->exercice, $this->fournisseurs, 0, 10, 'O1');
        $this->enSociete()->deleteJson('/ecritures/saisie/O1')->assertOk()->assertJsonPath('success', true);
    }

    public function test_api_mobile_equilibre_et_pas_d_auto_approbation(): void
    {
        $membre = User::factory()->create(['role' => 'user', 'company_id' => $this->societe->id,
            'habilitations' => ['modal_saisie_direct' => '1', 'accounting_entry_list' => '1']]);
        Sanctum::actingAs($membre);
        $entete = ['X-Company-Id' => $this->societe->id];

        $piece = fn ($credit, $statut = null) => array_filter(['date' => '2026-03-01', 'code_journal_id' => $this->journal->id,
            'statut' => $statut, 'lines' => [
                ['plan_comptable_id' => $this->achats->id, 'description_operation' => 'Achat', 'debit' => 1000, 'credit' => 0],
                ['plan_comptable_id' => $this->fournisseurs->id, 'description_operation' => 'Achat', 'debit' => 0, 'credit' => $credit],
            ]]);

        // Déséquilibrée : refusée.
        $this->postJson('/api/v1/entries/multiple', $piece(900), $entete)->assertStatus(422);
        $this->assertSame(0, $this->nombreDeLignes());

        // « approved » demandé par qui n'approuve pas : la pièce reste en attente.
        $this->postJson('/api/v1/entries/multiple', $piece(1000, 'approved'), $entete)->assertCreated();
        $this->assertSame(0, EcritureComptable::withoutGlobalScopes()->where('company_id', $this->societe->id)->where('statut', 'approved')->count());
        $this->assertSame(2, EcritureComptable::withoutGlobalScopes()->where('company_id', $this->societe->id)->where('statut', 'pending')->count());

        // Une ligne seule ne s'approuve jamais d'elle-même.
        $this->postJson('/api/v1/entries', ['date' => '2026-03-01', 'code_journal_id' => $this->journal->id,
            'description_operation' => 'Seule', 'plan_comptable_id' => $this->achats->id, 'debit' => 50, 'statut' => 'approved'], $entete)
            ->assertCreated()->assertJsonPath('statut', 'pending');
        $this->postJson('/api/v1/entries', ['date' => '2026-03-01', 'code_journal_id' => $this->journal->id,
            'description_operation' => 'Seule', 'plan_comptable_id' => $this->achats->id, 'debit' => '125478.2365'], $entete)
            ->assertStatus(422);
    }

    public function test_approbation_api_valide_toute_la_piece_si_equilibree(): void
    {
        $approbateur = User::factory()->create(['role' => 'admin', 'company_id' => $this->societe->id]);
        $l1 = $this->ligneEnBase($this->exercice, $this->achats, 1000, 0, 'TEMP_1');
        $l2 = $this->ligneEnBase($this->exercice, $this->fournisseurs, 0, 1000, 'TEMP_1');
        $l1->update(['statut' => 'pending']);
        $l2->update(['statut' => 'pending']);
        $demande = Approval::create(['approvable_type' => EcritureComptable::class, 'approvable_id' => $l1->id,
            'type' => 'accounting_entry', 'status' => 'pending', 'requested_by' => $this->admin->id, 'data' => ['n_saisie' => 'TEMP_1']]);

        // Une pièce déséquilibrée ne s'approuve pas.
        $l2->update(['credit' => 900]);
        Sanctum::actingAs($approbateur);
        $this->postJson('/api/v1/approvals/' . $demande->id . '/handle', ['status' => 'approved'], ['X-Company-Id' => $this->societe->id])
            ->assertStatus(422);
        $this->assertSame('pending', $demande->fresh()->status);

        // Équilibrée : toutes ses lignes passent « approuvé », pas seulement la première.
        $l2->update(['credit' => 1000]);
        $this->postJson('/api/v1/approvals/' . $demande->id . '/handle', ['status' => 'approved'], ['X-Company-Id' => $this->societe->id])
            ->assertOk();
        $this->assertSame('approved', $l1->fresh()->statut);
        $this->assertSame('approved', $l2->fresh()->statut);
    }

    public function test_routes_sans_controle_retirees(): void
    {
        $ligne = $this->ligneEnBase($this->exercice, $this->achats, 1000, 0);

        // POST /ecriture et /api/ecritures enregistraient une ligne seule sans
        // contrôle d'équilibre ; PUT/DELETE /ecriture/{id} répondaient 500.
        $absente = fn ($reponse) => $this->assertContains($reponse->status(), [404, 405]);
        $absente($this->enSociete()->postJson('/ecriture', $this->ligneSaisie(1000, 0, $this->achats)));
        $absente($this->enSociete()->postJson('/api/ecritures', $this->ligneSaisie(1000, 0, $this->achats)));
        $absente($this->enSociete()->putJson('/ecriture/' . $ligne->id, ['debit' => 5]));
        $absente($this->enSociete()->deleteJson('/ecriture/' . $ligne->id));
        $this->assertSame(0, EcritureComptable::withoutGlobalScopes()->where('company_id', $this->societe->id)->where('debit', 5)->count());
        $this->assertNotNull($ligne->fresh());
    }
}
