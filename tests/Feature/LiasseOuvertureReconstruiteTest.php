<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\User;
use App\Services\Liasse\DossierLiasse;
use App\Services\Liasse\OuvertureReconstruite;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Liasse : colonne N-1 reconstruite à partir des à-nouveaux quand l'exercice
 * précédent est absent. Processus par étapes, refus (à-nouveaux absents ou
 * déséquilibrés), annulation, contrôles de cohérence et cloisonnement.
 */
class LiasseOuvertureReconstruiteTest extends TestCase
{
    use DatabaseTransactions;

    private int $piece = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
    }

    /** Entreprise, administrateur, exercice 2026, journaux OD et RAN. */
    private function dossier(string $nom): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $e = Company::create([
            'company_name' => $nom, 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => strtolower(str_replace(' ', '', $nom)) . '@test.ci', 'user_id' => $admin->id, 'account_digits' => 8,
        ]);
        $admin->update(['company_id' => $e->id]);
        $ex = ExerciceComptable::create([
            'company_id' => $e->id, 'user_id' => $admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        $od = CodeJournal::create(['company_id' => $e->id, 'user_id' => $admin->id, 'code_journal' => 'OD', 'intitule' => 'OD', 'traitement_analytique' => 0])->id;
        $ran = CodeJournal::create(['company_id' => $e->id, 'user_id' => $admin->id, 'code_journal' => 'RAN', 'intitule' => 'REPORT A NOUVEAU', 'type' => 'REPORT A NOUVEAU', 'traitement_analytique' => 0])->id;

        return compact('admin', 'e', 'ex', 'od', 'ran');
    }

    /** Une pièce : [numéro => [débit, crédit]] ; $an = écriture d'à-nouveaux (journal RAN, drapeau is_ran). */
    private function piece(array $s, array $lignes, bool $an = false, ?int $exercice = null, bool $drapeau = true): void
    {
        $this->piece++;
        foreach ($lignes as $numero => [$debit, $credit]) {
            $compte = PlanComptable::firstOrCreate(
                ['company_id' => $s['e']->id, 'numero_de_compte' => (string) $numero],
                ['intitule' => 'Compte ' . $numero, 'user_id' => $s['admin']->id]
            );
            EcritureComptable::create([
                'date' => $an ? '2026-01-01' : '2026-03-01', 'n_saisie' => ($an ? 'RAN' : 'P') . $this->piece, 'description_operation' => 'Test',
                'reference_piece' => 'R' . $this->piece, 'plan_comptable_id' => $compte->id, 'code_journal_id' => $an ? $s['ran'] : $s['od'],
                'debit' => $debit, 'credit' => $credit, 'plan_analytique' => 0, 'company_id' => $s['e']->id, 'user_id' => $s['admin']->id,
                'exercices_comptables_id' => $exercice ?? $s['ex']->id, 'statut' => 'approved', 'is_ran' => $an && $drapeau,
            ]);
        }
    }

    /** À-nouveaux équilibrés : banque 8 M, caisse 1 M, matériel 6 M, capital 10 M, report à nouveau 5 M (résultat N-1 affecté). */
    private function aNouveaux(array $s, int $banque = 8000000): void
    {
        $this->piece($s, [
            '52110000' => [$banque, 0], '57110000' => [1000000, 0], '24410000' => [6000000, 0],
            '10130000' => [0, 10000000], '12100000' => [0, $banque - 3000000],
        ], true);
    }

    /** Mouvements de l'exercice : ventes encaissées, achat de matériel payé. */
    private function exercice(array $s): void
    {
        $this->piece($s, ['52110000' => [4000000, 0], '70110000' => [0, 4000000]]);
        $this->piece($s, ['24410000' => [2000000, 0], '52110000' => [0, 2000000]]);
    }

    private function sess(array $s): array
    {
        return ['current_company_id' => $s['e']->id, 'current_exercice_id' => $s['ex']->id];
    }

    private function etape(array $s, string $etape, string $regime = 'sn')
    {
        return $this->actingAs($s['admin'])->withSession($this->sess($s))
            ->postJson('/reporting/liasse/' . $regime . '/ouverture', ['etape' => $etape]);
    }

    private function construire(array $s, string $regime = 'sn'): array
    {
        return app(DossierLiasse::class)->construire($s['e']->fresh(), $s['ex']->fresh(), $regime);
    }

    private function controles(array $d): array
    {
        return collect($d['controles'])->keyBy('code')->all();
    }

    private function lignes(array $s): int
    {
        return DB::table('liasse_ouvertures')->where('company_id', $s['e']->id)->count();
    }

    // ────────────────────────────────────────────────────────────────────

    public function test_sans_exercice_precedent_la_liasse_propose_la_reconstruction(): void
    {
        $s = $this->dossier('OUVERTURE A');
        $this->aNouveaux($s);
        $this->exercice($s);

        $d = $this->construire($s);
        $this->assertSame('absent', $d['n1']['etat']);
        $this->assertTrue($d['n1']['an']['exploitables']);
        $this->assertEquals(9000000, $d['n1']['an']['tresorerie']);
        $this->assertNull($d['bilanN1']);
        $this->assertEquals(0, $d['tft']['lignes']['ZA']);
        $c = $this->controles($d)['a_nouveaux'];
        $this->assertSame('alerte', $c['statut']);
        $this->assertStringContainsString('Reconstruisez l\'ouverture', $c['correction']);

        $this->actingAs($s['admin'])->withSession($this->sess($s))->get('/reporting/liasse/sn')
            ->assertOk()
            ->assertSee('Reconstruire l\'ouverture à partir des à-nouveaux ?', false)
            ->assertSee('Importez la balance (ou les à-nouveaux) des exercices précédents', false)
            ->assertSee(route('admin.config.external_import', ['type' => 'courant']), false)
            ->assertSee('Trésorerie au 1er janvier (ZA) à zéro', false);
    }

    public function test_reconstruction_par_etapes_puis_bilan_et_tft_n1(): void
    {
        $s = $this->dossier('OUVERTURE B');
        $this->aNouveaux($s);
        $this->exercice($s);

        $this->etape($s, 'lecture')->assertOk()->assertJson(['ok' => true, 'etape' => 'lecture'])
            ->assertJsonFragment(['message' => '5 écriture(s) d\'à-nouveaux sur 5 compte(s), journal RAN.']);
        $this->etape($s, 'equilibre')->assertOk()->assertJson(['ok' => true]);
        $this->etape($s, 'calcul')->assertOk()->assertJson(['ok' => true]);
        $this->assertSame(0, $this->lignes($s), 'rien n\'est enregistré avant la dernière étape');
        $this->etape($s, 'enregistrement')->assertOk()->assertJson(['ok' => true, 'etape' => 'enregistrement']);
        $this->assertSame(1, $this->lignes($s));

        $d = $this->construire($s);
        $this->assertSame('reconstruit', $d['n1']['etat']);
        $this->assertTrue($d['n1']['a_jour']);
        $this->assertEquals(9000000, $d['bilanN1']['actif']['BS']['net']);
        $this->assertEquals(15000000, $d['bilanN1']['actif']['BZ']['net']);
        $this->assertEquals(10000000, $d['bilanN1']['passif']['CA']['net']);
        // Compte de résultat et TFT N-1 : non reconstruits.
        $this->assertNull($d['crN1']);
        $this->assertNull($d['tftN1']);
        // TFT : ZA = trésorerie d'ouverture, ZH = trésorerie du bilan.
        $this->assertEquals(9000000, $d['tft']['lignes']['ZA']);
        $this->assertEquals(11000000, $d['tft']['controle']);
        $c = $this->controles($d);
        $this->assertSame('ok', $c['a_nouveaux']['statut'], json_encode($c['a_nouveaux']));
        $this->assertSame('ok', $c['tresorerie']['statut'], json_encode($c['tresorerie']));
        $this->assertStringContainsString('reconstruit', $c['tresorerie']['ou']);

        // SMT : bilan N-1 reconstruit, compte de résultat N-1 vide, ouverture de la note 7.
        $smt = $this->construire($s, 'smt');
        $this->assertNull($smt['smtN1']['resultat']);
        $this->assertEquals(1000000, $smt['smtN1']['actif']['GD'][2]);
        $this->assertEquals(8000000, $smt['smtN1']['actif']['GF'][2]);

        $this->actingAs($s['admin'])->withSession($this->sess($s))->get('/reporting/liasse/sn')
            ->assertOk()
            ->assertSee('N-1 reconstruit à partir des à-nouveaux le', false)
            ->assertSee('Relancer la reconstruction', false)
            ->assertSee('Annuler la reconstruction', false)
            ->assertSee('le compte de résultat N-1 ne peut pas être reconstruit', false);
    }

    public function test_a_nouveaux_desequilibres_refuses(): void
    {
        $s = $this->dossier('OUVERTURE C');
        $this->piece($s, ['52110000' => [8000000, 0], '10130000' => [0, 7000000]], true);

        $this->etape($s, 'lecture')->assertOk();
        $this->etape($s, 'equilibre')->assertStatus(422)
            ->assertJson(['ok' => false, 'etape' => 'equilibre', 'import' => true])
            ->assertJsonFragment(['import_url' => route('admin.config.external_import', ['type' => 'courant'])]);
        // Demander directement l'enregistrement ne contourne pas le contrôle.
        $this->etape($s, 'enregistrement')->assertStatus(422)->assertJson(['etape' => 'equilibre']);
        $this->assertSame(0, $this->lignes($s));

        // Processus complet (sans JavaScript) : retour à la liasse avec le refus.
        $this->actingAs($s['admin'])->withSession($this->sess($s))->post('/reporting/liasse/sn/ouverture')
            ->assertRedirect(route('reporting.liasse.regime', 'sn'))
            ->assertSessionHas('ouverture_refus');
        $this->assertSame(0, $this->lignes($s));

        $d = $this->construire($s);
        $this->assertFalse($d['n1']['an']['exploitables']);
        $this->assertStringContainsString('déséquilibrés', $this->controles($d)['a_nouveaux']['correction']);
    }

    public function test_sans_a_nouveaux_la_reconstruction_est_refusee(): void
    {
        $s = $this->dossier('OUVERTURE D');
        $this->exercice($s);

        $this->etape($s, 'lecture')->assertStatus(422)->assertJson(['ok' => false, 'etape' => 'lecture', 'import' => true]);
        $this->assertSame(0, $this->lignes($s));
        $this->assertStringContainsString('importez la balance', $this->controles($this->construire($s))['a_nouveaux']['correction']);
    }

    public function test_bilan_d_ouverture_desequilibre_refuse(): void
    {
        // À-nouveaux équilibrés, mais un compte de gestion y est reporté : le bilan d'ouverture ne s'équilibre pas.
        $s = $this->dossier('OUVERTURE E');
        $this->piece($s, ['52110000' => [8000000, 0], '10130000' => [0, 6000000], '70110000' => [0, 2000000]], true);

        $this->etape($s, 'equilibre')->assertOk();
        $this->etape($s, 'calcul')->assertStatus(422)->assertJson(['etape' => 'calcul'])
            ->assertJsonFragment(['ok' => false]);
        $this->assertStringContainsString('70110000', $this->etape($s, 'calcul')->json('message'));
        $this->assertSame(0, $this->lignes($s));
    }

    public function test_annulation_et_relance(): void
    {
        $s = $this->dossier('OUVERTURE F');
        $this->aNouveaux($s);
        $this->exercice($s);
        $this->actingAs($s['admin'])->withSession($this->sess($s))->post('/reporting/liasse/sn/ouverture')
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSame('reconstruit', $this->construire($s)['n1']['etat']);

        // Les à-nouveaux changent : la reconstruction n'est plus à jour.
        $this->piece($s, ['52110000' => [500000, 0], '12100000' => [0, 500000]], true);
        $d = $this->construire($s);
        $this->assertFalse($d['n1']['a_jour']);
        $c = $this->controles($d)['a_nouveaux'];
        $this->assertSame('ecart', $c['statut']);
        $this->assertEquals(9000000, $c['attendu']);
        $this->assertEquals(9500000, $c['obtenu']);

        // Relance : mise à jour de la même ligne.
        $this->etape($s, 'enregistrement')->assertOk();
        $this->assertSame(1, $this->lignes($s));
        $d = $this->construire($s);
        $this->assertTrue($d['n1']['a_jour']);
        $this->assertEquals(9500000, $d['tft']['lignes']['ZA']);

        // Annulation : retour à un N-1 absent.
        $this->actingAs($s['admin'])->withSession($this->sess($s))->delete('/reporting/liasse/sn/ouverture')
            ->assertRedirect(route('reporting.liasse.regime', 'sn'))->assertSessionHas('success');
        $this->assertSame(0, $this->lignes($s));
        $d = $this->construire($s);
        $this->assertSame('absent', $d['n1']['etat']);
        $this->assertNull($d['bilanN1']);
        $this->assertEquals(0, $d['tft']['lignes']['ZA']);
    }

    public function test_cloisonnement_par_entreprise(): void
    {
        $a = $this->dossier('OUVERTURE ISO A');
        $b = $this->dossier('OUVERTURE ISO B');
        $this->aNouveaux($a, 8000000);
        $this->aNouveaux($b, 20000000);

        // B reconstruit son ouverture.
        $this->etape($b, 'enregistrement')->assertOk();
        $this->assertSame(1, $this->lignes($b));
        $this->assertSame(0, $this->lignes($a));
        $this->assertSame('absent', $this->construire($a)['n1']['etat'], 'la reconstruction de B ne vaut pas pour A');

        // A, en visant l'exercice de B dans sa session, reste sur son propre exercice.
        $this->actingAs($a['admin'])->withSession(['current_company_id' => $a['e']->id, 'current_exercice_id' => $b['ex']->id])
            ->postJson('/reporting/liasse/sn/ouverture', ['etape' => 'enregistrement'])->assertOk();
        $ligneA = DB::table('liasse_ouvertures')->where('company_id', $a['e']->id)->first();
        $this->assertSame((int) $a['ex']->id, (int) $ligneA->exercice_id);
        $this->assertEquals(9000000, (float) $ligneA->tresorerie, 'seuls les à-nouveaux de A sont lus');
        $this->assertEquals(21000000, (float) DB::table('liasse_ouvertures')->where('company_id', $b['e']->id)->value('tresorerie'));

        // L'annulation de A ne touche pas B.
        $this->actingAs($a['admin'])->withSession($this->sess($a))->delete('/reporting/liasse/sn/ouverture')->assertRedirect();
        $this->assertSame(0, $this->lignes($a));
        $this->assertSame(1, $this->lignes($b));
        $this->assertNull(app(OuvertureReconstruite::class)->lire($a['e']->id, $b['ex']->id));
    }

    public function test_journal_ran_sans_drapeau_et_exercice_precedent_present(): void
    {
        // Saisie manuelle dans le journal RAN, sans le drapeau report à nouveau : reconnue comme à-nouveau.
        $s = $this->dossier('OUVERTURE G');
        $this->piece($s, ['52110000' => [3000000, 0], '10130000' => [0, 3000000]], true, null, false);
        $an = app(OuvertureReconstruite::class)->aNouveaux($s['ex'], $s['e']->id);
        $this->assertSame(2, $an['nb_ecritures']);
        $this->assertSame(['RAN'], $an['journaux']);

        // Exercice précédent vide : toujours « absent ».
        $prec = ExerciceComptable::create([
            'company_id' => $s['e']->id, 'user_id' => $s['admin']->id, 'intitule' => 'EXERCICE 2025',
            'date_debut' => '2025-01-01', 'date_fin' => '2025-12-31', 'is_active' => false, 'cloturer' => 1,
        ]);
        $this->assertSame('absent', $this->construire($s)['n1']['etat']);

        // Exercice précédent avec écritures : la colonne N-1 vient de lui, la reconstruction est inutile.
        $this->piece($s, ['52110000' => [3000000, 0], '10130000' => [0, 3000000]], false, $prec->id);
        $this->assertSame('exercice', $this->construire($s)['n1']['etat']);
        $this->etape($s, 'lecture')->assertStatus(422)->assertJsonFragment(['import' => false]);
        $this->assertSame(0, $this->lignes($s));
    }

    // ── Habilitation « liasse.ouverture.reconstruire » ─────────────────────

    /** Membre de l'entreprise : comptable (habilitations du compte) ou administrateur non propriétaire. */
    private function membre(array $s, string $role = 'comptable'): User
    {
        return User::factory()->create(['role' => $role, 'company_id' => $s['e']->id, 'habilitations' => $role === 'admin' ? null : ['bilan' => '1']]);
    }

    private function droits(array $s, User $cible, ?array $cles)
    {
        return $this->actingAs($s['admin'])->withSession($this->sess($s))
            ->putJson('/admin/habilitations/' . $cible->id, $cles === null ? ['acces' => 'total'] : ['acces' => 'personnalise', 'habilitations' => $cles]);
    }

    public function test_l_habilitation_est_au_catalogue_et_l_administrateur_l_a_d_office(): void
    {
        $this->assertArrayHasKey('liasse.ouverture.reconstruire', \App\Support\EquipeDossier::catalogue());
        $s = $this->dossier('OUVERTURE DROIT A');
        $this->aNouveaux($s);
        $this->assertTrue($s['admin']->hasPermission('liasse.ouverture.reconstruire'));
        $this->assertTrue($this->membre($s, 'admin')->hasPermission('liasse.ouverture.reconstruire'));
        $this->etape($s, 'lecture')->assertOk();
        $this->actingAs($s['admin'])->withSession($this->sess($s))->get('/reporting/liasse/sn')
            ->assertOk()->assertSee('class="lqo-btn plein" data-lqo-oui', false)->assertDontSee('Demandez à votre administrateur', false);
    }

    public function test_un_comptable_sans_le_droit_est_refuse_et_voit_l_encadre_en_lecture_seule(): void
    {
        $s = $this->dossier('OUVERTURE DROIT B');
        $this->aNouveaux($s);
        $comptable = $this->membre($s);
        $this->assertFalse($comptable->hasPermission('liasse.ouverture.reconstruire'));

        $this->actingAs($comptable)->withSession($this->sess($s))->postJson('/reporting/liasse/sn/ouverture', ['etape' => 'enregistrement'])->assertForbidden();
        $this->actingAs($comptable)->withSession($this->sess($s))->post('/reporting/liasse/sn/ouverture')->assertForbidden();
        $this->assertSame(0, $this->lignes($s));

        // Une reconstruction faite par l'administrateur ne peut pas être annulée par lui.
        $this->etape($s, 'enregistrement')->assertOk();
        $this->actingAs($comptable)->withSession($this->sess($s))->delete('/reporting/liasse/sn/ouverture')->assertForbidden();
        $this->assertSame(1, $this->lignes($s));

        $this->actingAs($comptable)->withSession($this->sess($s))->get('/reporting/liasse/sn')
            ->assertOk()
            ->assertSee('N-1 reconstruit à partir des à-nouveaux le', false)
            ->assertSee('Demandez à votre administrateur', false)
            ->assertDontSee('class="lqo-btn plein" data-lqo-oui', false)
            ->assertDontSee('Annuler la reconstruction', false);
    }

    public function test_droit_accorde_puis_retire_depuis_l_ecran_des_habilitations(): void
    {
        $s = $this->dossier('OUVERTURE DROIT C');
        $this->aNouveaux($s);
        $comptable = $this->membre($s);

        // Accordé au comptable.
        $this->droits($s, $comptable, ['bilan', 'liasse.ouverture.reconstruire'])->assertOk();
        $this->actingAs($comptable->fresh())->withSession($this->sess($s))->postJson('/reporting/liasse/sn/ouverture', ['etape' => 'enregistrement'])->assertOk();
        $this->assertSame(1, $this->lignes($s));

        // Retiré : lancer et annuler sont refusés.
        $this->droits($s, $comptable, ['bilan'])->assertOk();
        $this->actingAs($comptable->fresh())->withSession($this->sess($s))->postJson('/reporting/liasse/sn/ouverture', ['etape' => 'lecture'])->assertForbidden();
        $this->actingAs($comptable->fresh())->withSession($this->sess($s))->delete('/reporting/liasse/sn/ouverture')->assertForbidden();
        $this->assertSame(1, $this->lignes($s));

        // Retiré à un administrateur (non propriétaire) : accès personnalisé sans la case.
        $admin2 = $this->membre($s, 'admin');
        $this->droits($s, $admin2, ['bilan'])->assertOk();
        $this->assertFalse($admin2->fresh()->hasPermission('liasse.ouverture.reconstruire'));
        $this->actingAs($admin2->fresh())->withSession($this->sess($s))->delete('/reporting/liasse/sn/ouverture')->assertForbidden();
        // Rendu avec l'accès total.
        $this->droits($s, $admin2, null)->assertOk();
        $this->actingAs($admin2->fresh())->withSession($this->sess($s))->delete('/reporting/liasse/sn/ouverture')->assertRedirect();
        $this->assertSame(0, $this->lignes($s));
    }
}
