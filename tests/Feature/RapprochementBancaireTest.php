<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\RapprochementBancaire;
use App\Models\RapprochementMapping;
use App\Models\User;
use App\Services\Rapprochement\RapprochementMatcher;
use App\Services\Rapprochement\ReleveBancaireLecteur;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Rapprochement bancaire : appariement (montant, sens, tolérance de date,
 * un pour un, suspens des deux côtés), lecture du relevé, parcours complet
 * et cloisonnement par entreprise.
 */
class RapprochementBancaireTest extends TestCase
{
    use DatabaseTransactions;

    private function b($id, $date, $entree, $sortie, $lib = '', $ref = ''): array
    {
        return ['id' => $id, 'date' => $date, 'entree' => $entree, 'sortie' => $sortie, 'libelle' => $lib, 'reference' => $ref];
    }

    public function test_meme_montant_sens_oppose_et_tolerance_de_date(): void
    {
        $m = new RapprochementMatcher();
        $banque = [
            $this->b('L1', '2026-01-10', 1000, 0),   // crédit banque
            $this->b('L2', '2026-01-10', 0, 500),    // débit banque
            $this->b('L3', '2026-01-10', 700, 0),    // date trop éloignée
            $this->b('L4', '2026-01-10', 0, 300),    // même montant mais même sens comptable : refusé
        ];
        $compta = [
            $this->b('E1', '2026-01-08', 1000, 0),   // débit 52 = entrée
            $this->b('E2', '2026-01-12', 0, 500),
            $this->b('E3', '2026-01-25', 700, 0),
            $this->b('E4', '2026-01-10', 300, 0),
        ];
        $p = $m->apparier($banque, $compta, 5);

        $this->assertSame(['L1' => 'E1', 'L2' => 'E2'], $p);
        $this->assertArrayNotHasKey('L3', $p);
        $this->assertArrayNotHasKey('L4', $p);
        $this->assertSame(['L3' => 'E3'], $m->apparier([$banque[2]], [$compta[2]], 15));
    }

    public function test_un_pour_un_et_preference_date_puis_libelle(): void
    {
        $m = new RapprochementMatcher();
        $banque = [
            $this->b('L1', '2026-02-15', 0, 2000, 'CHQ 1245 LOYER', '1245'),
            $this->b('L2', '2026-02-15', 0, 2000, 'VIREMENT EDF', ''),
        ];
        $compta = [
            $this->b('E1', '2026-02-14', 0, 2000, 'Facture EDF février', 'F12'),
            $this->b('E2', '2026-02-14', 0, 2000, 'Loyer chèque 1245', '1245'),
            $this->b('E3', '2026-02-15', 0, 2000, 'Autre', ''),
        ];
        $p = $m->apparier($banque, $compta, 5);

        $this->assertSame('E2', $p['L1']);            // référence retrouvée
        $this->assertSame('E1', $p['L2']);            // mot commun « EDF »
        $this->assertCount(2, $p);
        $this->assertCount(2, array_unique($p));       // une écriture ne sert qu'une fois
    }

    public function test_lecteur_montants_dates_et_mapping(): void
    {
        $l = new ReleveBancaireLecteur();
        $this->assertSame(1250000.5, $l->montant('1 250 000,50'));
        $this->assertSame(1250000.5, $l->montant('1,250,000.50'));
        $this->assertSame(-1500.0, $l->montant('(1 500)'));
        $this->assertSame(-1500.0, $l->montant('1500-'));
        $this->assertSame(1250000.0, $l->montant('1.250.000'));
        $this->assertSame('2026-03-05', $l->date('05/03/2026'));
        $this->assertSame('2026-03-05', $l->date('2026-03-05'));
        $this->assertNull($l->date('31/02/2026'));

        $lignes = [['BANQUE X'], [], ['Date opé.', 'Libellé opération', 'Montant', 'Solde'],
            ['02/01/2026', 'VERSEMENT', '1 000', '1 000'], ['03/01/2026', 'RETRAIT', '-400', '600']];
        $entete = $l->detecterEntete($lignes);
        $this->assertSame(3, $entete);
        $map = $l->proposerMapping($l->colonnes($lignes, $entete), $entete);
        $this->assertSame('montant', $map['mode']);
        $x = $l->extraire($lignes, $map);
        $this->assertCount(2, $x['lignes']);
        $this->assertEquals(400, $x['lignes'][1]['debit']);
        $this->assertSame(600.0, $x['solde_final']);
        $this->assertSame(['2026-01-02', '2026-01-03'], [$x['date_min'], $x['date_max']]);
    }

    // ── Parcours complet ────────────────────────────────────────────────────

    private function entreprise(string $nom): array
    {
        $u = User::factory()->create(['role' => 'admin']);
        $c = Company::create(['company_name' => $nom, 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => strtolower($nom) . '@test.ci', 'user_id' => $u->id, 'account_digits' => 6]);
        $u->update(['company_id' => $c->id]);
        $ex = ExerciceComptable::create(['company_id' => $c->id, 'user_id' => $u->id, 'intitule' => '2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0]);
        $bq = PlanComptable::create(['company_id' => $c->id, 'numero_de_compte' => '521100', 'intitule' => 'Banque', 'user_id' => $u->id]);
        $j = CodeJournal::create(['company_id' => $c->id, 'user_id' => $u->id, 'code_journal' => 'BQ', 'intitule' => 'Banque',
            'traitement_analytique' => 0, 'type' => 'Tresorerie', 'compte_de_contrepartie' => '521100', 'compte_de_tresorerie' => $bq->id]);

        return [$u->fresh(), $c, $ex, $bq, $j];
    }

    private function ecriture($c, $u, $ex, $j, $compte, $date, $d, $cr, $lib): EcritureComptable
    {
        return EcritureComptable::create(['date' => $date, 'n_saisie' => 'P' . rand(1, 99999), 'description_operation' => $lib,
            'reference_piece' => '', 'plan_comptable_id' => $compte->id, 'code_journal_id' => $j->id, 'debit' => $d, 'credit' => $cr,
            'plan_analytique' => 0, 'company_id' => $c->id, 'user_id' => $u->id, 'exercices_comptables_id' => $ex->id, 'statut' => 'approved']);
    }

    public function test_parcours_complet_et_cloisonnement(): void
    {
        $this->artisan('migrate');
        [$u, $c, $ex, $bq, $j] = $this->entreprise('RAPPA');
        [$u2, $c2, , , $j2] = $this->entreprise('RAPPB');
        $this->ecriture($c, $u, $ex, $j, $bq, '2026-03-02', 100000, 0, 'Encaissement client');
        $e2 = $this->ecriture($c, $u, $ex, $j, $bq, '2026-03-10', 0, 40000, 'Chèque fournisseur');   // pas encore à la banque
        $this->actingAs($u)->withSession(['current_company_id' => $c->id, 'current_exercice_id' => $ex->id]);

        // La banque d'une autre entreprise est refusée.
        $csv = "Date;Libellé;Débit;Crédit;Solde\n03/03/2026;VIR CLIENT;;100 000;100 000\n05/03/2026;FRAIS;2 500;;97 500\n";
        $fichier = fn () => UploadedFile::fake()->createWithContent('releve.csv', $csv);
        $this->postJson(route('rapprochement.fichier'), ['journal_id' => $j2->id, 'fichier' => $fichier()])->assertStatus(422);

        $r = $this->postJson(route('rapprochement.fichier'), ['journal_id' => $j->id, 'fichier' => $fichier()])->assertOk()->json();
        $this->assertFalse($r['memorise']);
        $this->assertSame(2, $r['apercu']['nb']);
        $this->assertSame(['2026-03-03', '2026-03-05'], [$r['apercu']['du'], $r['apercu']['au']]);

        $this->post(route('rapprochement.lancer'), ['jeton' => $r['jeton'], 'mapping' => $r['mapping'],
            'date_debut' => '2026-03-01', 'date_fin' => '2026-03-31', 'tolerance' => 5])->assertRedirect();
        $rap = RapprochementBancaire::withoutGlobalScopes()->where('company_id', $c->id)->latest('id')->firstOrFail();
        $this->assertSame(97500.0, (float) $rap->solde_final_banque);

        $etat = app(\App\Services\Rapprochement\RapprochementBancaireService::class)->etat($rap);
        $this->assertCount(1, $etat['rapproches']);
        $this->assertCount(1, $etat['banque_seule']);                 // frais bancaires
        $this->assertSame([$e2->id], $etat['compta_seule']->pluck('id')->all());
        $this->assertTrue($etat['synthese']['equilibre']);             // 97 500 − 40 000 = 60 000 − 2 500 + … ✔
        $this->assertSame(60000.0, $etat['synthese']['solde_compta']);

        // Colonnes mémorisées pour la banque : reconnues au prochain relevé.
        $this->assertTrue(RapprochementMapping::withoutGlobalScopes()->where('company_id', $c->id)->where('code_journal_id', $j->id)->exists());
        $this->postJson(route('rapprochement.fichier'), ['journal_id' => $j->id, 'fichier' => $fichier()])->assertOk()->assertJsonPath('memorise', true);

        // Défaire puis rapprocher à la main.
        $p = $rap->pointages()->first();
        $this->delete(route('rapprochement.depointer', [$rap->id, $p->id]))->assertRedirect();
        $this->assertSame(0, $rap->pointages()->count());
        $this->post(route('rapprochement.pointer', $rap->id), ['ligne_id' => $p->ligne_releve_id, 'ecriture_id' => $p->ecriture_comptable_id])->assertRedirect();
        $this->assertSame('manuel', $rap->pointages()->first()->type_pointage);

        $this->get(route('rapprochement.show', $rap->id))->assertOk()->assertSee('Lignes rapprochées')
            ->assertSee('présentes à la banque, absentes en comptabilité')->assertSee('présentes en comptabilité, absentes à la banque');
        $this->get(route('rapprochement.export', [$rap->id, 'excel']))->assertOk();

        // L'autre entreprise ne voit ni le rapprochement ni ses exports.
        $this->actingAs($u2)->withSession(['current_company_id' => $c2->id]);
        $this->get(route('rapprochement.show', $rap->id))->assertNotFound();
        $this->get(route('rapprochement.export', [$rap->id, 'pdf']))->assertNotFound();
        $this->get(route('rapprochement.index'))->assertOk()->assertDontSee('releve.csv');
    }
}
