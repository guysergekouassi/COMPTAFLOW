<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\User;
use App\Services\Liasse\DossierLiasse;
use App\Services\Liasse\IdentificationEntreprise;
use App\Services\Liasse\LiasseSyscohada;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Liasse fiscale SN / SMT : bilan calculé depuis la balance (comptes numériques
 * compris), équilibre actif / passif, pages, PDF et dépôt des états 301 / 302.
 */
class LiasseSyscohadaTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $entreprise;
    private ExerciceComptable $exercice;
    private int $journal;
    private int $piece = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->entreprise = Company::create([
            'company_name' => 'TEST LIASSE', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'liasse@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 8,
        ]);
        $this->admin->update(['company_id' => $this->entreprise->id]);
        $this->exercice = ExerciceComptable::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        $this->journal = CodeJournal::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'code_journal' => 'OD', 'intitule' => 'OD', 'traitement_analytique' => 0])->id;
    }

    /** Une pièce équilibrée : [numéro => [débit, crédit]]. */
    private function piece(array $lignes): void
    {
        $this->piece++;
        foreach ($lignes as $numero => [$debit, $credit]) {
            $compte = PlanComptable::firstOrCreate(
                ['company_id' => $this->entreprise->id, 'numero_de_compte' => (string) $numero],
                ['intitule' => 'Compte ' . $numero, 'user_id' => $this->admin->id]
            );
            EcritureComptable::create([
                'date' => '2026-03-01', 'n_saisie' => 'P' . $this->piece, 'description_operation' => 'Test', 'reference_piece' => 'R' . $this->piece,
                'plan_comptable_id' => $compte->id, 'code_journal_id' => $this->journal, 'debit' => $debit, 'credit' => $credit,
                'plan_analytique' => 0, 'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id,
                'exercices_comptables_id' => $this->exercice->id, 'statut' => 'approved',
            ]);
        }
    }

    private function jeuDeDonnees(): void
    {
        $this->piece(['52110000' => [10000000, 0], '10130000' => [0, 10000000]]);   // capital
        $this->piece(['52110000' => [30000000, 0], '16210000' => [0, 30000000]]);   // emprunt
        $this->piece(['24410000' => [15000000, 0], '52110000' => [0, 15000000]]);   // matériel
        $this->piece(['68130000' => [3000000, 0], '28440000' => [0, 3000000]]);     // dotation
        $this->piece(['41110000' => [50000000, 0], '70110000' => [0, 50000000]]);   // ventes
        $this->piece(['60110000' => [20000000, 0], '40110000' => [0, 20000000]]);   // achats
        $this->piece(['31110000' => [5000000, 0], '60310000' => [0, 5000000]]);     // stock final
        $this->piece(['57110000' => [1000000, 0], '41110000' => [0, 1000000]]);     // encaissement caisse
    }

    private function sess(): array
    {
        return ['current_company_id' => $this->entreprise->id, 'current_exercice_id' => $this->exercice->id];
    }

    public function test_bilan_depuis_la_balance_est_equilibre(): void
    {
        $this->jeuDeDonnees();
        $s = app(LiasseSyscohada::class);
        $b = $s->bilan($this->exercice, $this->entreprise->id);

        // Des numéros de compte entièrement numériques deviennent des clés entières en PHP :
        // ils doivent quand même être rattachés (capital, emprunt, charges hors bilan).
        $this->assertSame([], $b['nonRattaches']);
        $this->assertEquals(10000000, $b['passif']['CA']['net']);
        $this->assertEquals(30000000, $b['passif']['DA']['net']);
        $this->assertEquals(15000000, $b['actif']['AM']['brut']);
        $this->assertEquals(3000000, $b['actif']['AM']['amort']);
        $this->assertEquals(12000000, $b['actif']['AM']['net']);
        $this->assertEquals(5000000, $b['actif']['BB']['net']);
        $this->assertEquals(49000000, $b['actif']['BI']['net']);
        $this->assertEquals(20000000, $b['passif']['DJ']['net']);
        // Résultat : 50 − 20 + 5 − 3 = 32 M.
        $this->assertEquals(32000000, $b['passif']['CJ']['net']);
        $this->assertEquals($b['actif']['BZ']['net'], $b['passif']['DZ']['net']);
        $this->assertEquals(92000000, $b['actif']['BZ']['net']);
    }

    public function test_pages_pdf_et_etat_301_depose(): void
    {
        Storage::fake('local');
        $this->jeuDeDonnees();

        foreach (['sn' => 'Contrôles de cohérence', 'smt' => 'Système minimal de trésorerie'] as $regime => $texte) {
            $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/' . $regime)
                ->assertOk()->assertSee($texte, false)->assertSee('Navigation', false)->assertSee('id="lqCherche"', false);
        }

        // Sans 301 / 302 : intercalaires et fichiers sautés.
        $d = app(DossierLiasse::class)->construire($this->entreprise, $this->exercice, 'sn');
        $sautes = collect($d['pages'])->reject(fn ($p) => $p['inclus'])->pluck('code')->all();
        $this->assertEqualsCanonicalizing(['GARDE_301', 'ETAT_301', 'GARDE_302', 'ETAT_302'], $sautes);

        $pdf = $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/sn/pdf?couleur=nb');
        $pdf->assertOk();
        $this->assertStringContainsString('pdf', $pdf->headers->get('content-type'));
        $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/sn/pdf?page=BILAN_ACTIF')->assertOk();
        // Les intercalaires se téléchargent, même ceux qui ne sont pas imprimés dans la liasse.
        $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/sn/pdf?page=GARDE_301')->assertOk();
        $r = $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/sn/pdf?pages=intercalaires')->assertOk();
        $this->assertStringContainsString('intercalaires', $r->headers->get('content-disposition'));

        // Dépôt d'un état 301 : l'intercalaire 301 et le fichier entrent dans la liasse, 302 reste sauté.
        $fichier = UploadedFile::fake()->createWithContent('etat301.pdf', $this->pdfMinimal());
        $this->actingAs($this->admin)->withSession($this->sess())
            ->post('/reporting/liasse/sn/annexe/301', ['fichier' => $fichier])
            ->assertRedirect();
        $d = app(DossierLiasse::class)->construire($this->entreprise, $this->exercice, 'sn');
        $pages = collect($d['pages'])->keyBy('code');
        $this->assertTrue($pages['GARDE_301']['inclus']);
        $this->assertTrue($pages['ETAT_301']['inclus']);
        $this->assertFalse($pages['GARDE_302']['inclus']);
        $this->assertNull($pages['GARDE_302']['numero_imprime'] ?? null);
        $r = $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/sn/annexe/301?telecharger=1')->assertOk();
        $this->assertStringContainsString('attachment', $r->headers->get('content-disposition'));

        // Retrait.
        $this->actingAs($this->admin)->withSession($this->sess())
            ->delete('/reporting/liasse/sn/annexe/301')->assertRedirect();
        $d = app(DossierLiasse::class)->construire($this->entreprise, $this->exercice, 'sn');
        $this->assertFalse(collect($d['pages'])->keyBy('code')['ETAT_301']['inclus']);
    }

    public function test_ordre_des_pages_et_numerotation_sans_les_etats_absents(): void
    {
        $this->jeuDeDonnees();
        $d = app(DossierLiasse::class)->construire($this->entreprise, $this->exercice, 'sn');
        $codes = array_column($d['pages'], 'code');

        // Ordre du modèle DGI (système normal).
        $this->assertSame(['COUVERTURE', 'GARDE', 'RECEVABILITE', 'NOTE36', 'NOTE36_SUITE', 'FICHE_R1', 'FICHE_R2', 'FICHE_R3', 'BILAN', 'BILAN_ACTIF', 'BILAN_PASSIF', 'RESULTAT', 'FICHE_R4', 'TFT'], array_slice($codes, 0, 14));
        $this->assertSame(['GARDE_301', 'ETAT_301', 'GARDE_302', 'ETAT_302'], array_slice($codes, -4));
        $this->assertLessThan(array_search('NOTES_DGI', $codes), array_search('NOTE_3A', $codes));

        // Couverture et garde hors numérotation ; ensuite 1, 2, 3… sans trou ; 301 / 302 absents non numérotés.
        $this->assertNull($d['pages'][0]['numero_imprime']);
        $numeros = collect($d['pages'])->where('inclus', true)->pluck('numero_imprime')->filter()->values()->all();
        $this->assertSame(range(1, count($numeros)), $numeros);
        $this->assertSame(count($numeros), $d['nbPages']);

        // Système minimal : ses propres états, puis les mêmes états complémentaires.
        $smt = array_column(app(DossierLiasse::class)->construire($this->entreprise, $this->exercice, 'smt')['pages'], 'code');
        $this->assertSame(['SMT_BILAN', 'SMT_ACTIF', 'SMT_PASSIF', 'SMT_RESULTAT', 'FICHE_R4', 'NOTE_2', 'SMT_NOTE_7'], array_slice($smt, 8, 7));
        $this->assertNotContains('TFT', $smt);
    }

    public function test_notes_sans_donnees_non_imprimees_et_cochees_na(): void
    {
        $this->jeuDeDonnees();
        $d = app(DossierLiasse::class)->construire($this->entreprise, $this->exercice, 'sn');
        $codes = array_column($d['pages'], 'code');
        $r4 = collect($d['r4'])->keyBy(0);

        // Immobilisations, ventes, achats, capital : imprimées et cochées A.
        foreach (['3A', '21', '22', '13'] as $note) {
            $this->assertContains('NOTE_' . $note, $codes, 'note ' . $note);
            $this->assertTrue($r4[$note][2], 'R4 ' . $note);
        }
        // Aucun titre de placement ni transport : note absente et N/A.
        foreach (['9', '23'] as $note) {
            $this->assertNotContains('NOTE_' . $note, $codes);
            $this->assertFalse($r4[$note][2]);
        }
    }

    public function test_identification_partagee_avec_les_parametres_et_regime(): void
    {
        $this->jeuDeDonnees();
        $this->actingAs($this->admin)->withSession($this->sess())
            ->from('/reporting/liasse/sn')
            ->post('/parametres/identification-fiscale', ['ncc' => '1234567A', 'ntd' => '998877', 'regime_fiscal' => '3', 'forme_juridique' => '03'])
            ->assertRedirect('/reporting/liasse/sn');

        // Une seule source : la fiche de l'entreprise et la liasse lisent la même valeur.
        $this->assertSame('1234567A', $this->entreprise->fresh()->ncc);
        $id = app(IdentificationEntreprise::class)->lire($this->entreprise->fresh());
        $this->assertSame('998877', $id['ntd']);
        $d = app(DossierLiasse::class)->construire($this->entreprise->fresh(), $this->exercice, 'smt');
        $this->assertSame('1234567A', $d['ident']['ncc']);

        // Le régime fiscal choisit la liasse : synthétique => système minimal de trésorerie.
        $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/sn')
            ->assertRedirect(route('reporting.liasse.regime', 'smt'));
        $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse')
            ->assertRedirect(route('reporting.liasse.regime', 'smt'));
    }

    public function test_saisies_de_l_exercice_et_commentaire_propose(): void
    {
        $this->jeuDeDonnees();
        $this->actingAs($this->admin)->withSession($this->sess())->post('/reporting/liasse/sn/donnees', ['champs' => [
            'commentaire_21' => 'Hausse des ventes.',
            'effectifs' => ['eff' => ['a' => ['nm' => 2]]],
            'nb_exemplaires' => '3',
            'cle invalide' => 'ignorée',
        ]])->assertRedirect();

        $d = app(DossierLiasse::class)->construire($this->entreprise, $this->exercice, 'sn');
        $this->assertSame('Hausse des ventes.', $d['notes']['21']['commentaire']);
        $this->assertEquals(2, $d['notes']['27B']['totEff']['nm']);
        $this->assertSame('3', $d['saisies']['nb_exemplaires']);
        $this->assertArrayNotHasKey('cle invalide', $d['saisies']);

        $r = $this->actingAs($this->admin)->withSession($this->sess())
            ->postJson('/reporting/liasse/sn/proposition', ['note' => '21', 'source' => 'regles'])->assertOk();
        $this->assertNotSame('', trim($r->json('texte')));
    }

    public function test_selection_des_notes_et_des_etats_dgi_par_exercice(): void
    {
        $this->jeuDeDonnees();
        $this->actingAs($this->admin)->withSession($this->sess())->post('/reporting/liasse/sn/donnees', ['champs' => [
            'selection_sn' => ['mode' => 'perso', 'notes' => ['21', '28', 'inconnue', ''], 'dgi' => ['SUPPL 4', 'SUPPL 5', 'BIC', '']],
        ]])->assertRedirect();

        $d = app(DossierLiasse::class)->construire($this->entreprise, $this->exercice, 'sn');
        $codes = array_column($d['pages'], 'code');
        $this->assertSame(['21', '28'], $d['notesImprimees']);
        $this->assertContains('NOTE_21', $codes);
        $this->assertContains('NOTE_28', $codes);
        $this->assertNotContains('NOTE_22', $codes);
        $this->assertSame('modele', collect($d['pages'])->firstWhere('code', 'NOTE_28')['vue']);
        foreach (['SUPPL_4', 'SUPPL_5', 'GARDE_BIC'] as $c) {
            $this->assertContains($c, $codes);
        }
        $this->assertNotContains('ETAT_COMP_1_1', $codes);

        // Fiche R4 et fiche DGI : seules les notes et états retenus sont cochés A.
        $r4 = collect($d['r4'])->keyBy(0);
        $this->assertTrue($r4['21'][2]);
        $this->assertTrue($r4['28'][2]);
        $this->assertFalse($r4['22'][2]);
        $this->assertTrue($r4['36'][2]);
        $dgi = collect($d['dgi'])->keyBy(0);
        $this->assertTrue($dgi['SUPPL 5'][2]);
        $this->assertTrue($dgi['BIC'][2]);
        $this->assertFalse($dgi['COMP - CHARGES'][2]);

        // Retour au choix automatique (notes qui ont des données).
        $this->actingAs($this->admin)->withSession($this->sess())->post('/reporting/liasse/sn/donnees', ['champs' => ['selection_sn' => ['mode' => 'auto']]]);
        $d = app(DossierLiasse::class)->construire($this->entreprise, $this->exercice, 'sn');
        $this->assertContains('22', $d['notesImprimees']);
        $this->assertNotContains('28', $d['notesImprimees']);
    }

    public function test_feuilles_du_classeur_modele_calculees_et_saisies(): void
    {
        $this->piece(['48510000' => [2000000, 0], '52110000' => [0, 2000000]]);   // créance HAO
        $this->actingAs($this->admin)->withSession($this->sess())->postJson('/reporting/liasse/sn/donnees', ['champs' => [
            \App\Services\Liasse\ClasseurModele::cleSaisie('SUPPL5', 'D9') => '1 500',
        ]])->assertOk();

        $d = app(DossierLiasse::class)->construire($this->entreprise, $this->exercice, 'sn');
        // Note 5 : formules du classeur (feuille de contrôle de l'actif) évaluées sur la balance.
        $this->assertTrue($d['notes']['5']['donnees']);
        $this->assertEquals(2000000, $d['modeles']['5']['valeurs']['E14']);
        $this->assertContains('5', $d['notesImprimees']);
        // État supplémentaire n°5 : cellule saisie reprise dans les totaux.
        $this->assertEquals(1500, $d['modeles']['SUPPL5']['valeurs']['N9']);
        $this->assertContains('SUPPL_5', array_column($d['pages'], 'code'));
        $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/sn/pdf?page=SUPPL_5')->assertOk();
    }

    public function test_tableaux_qui_debordent_sur_des_pages_de_suite(): void
    {
        $this->jeuDeDonnees();
        $dirigeants = array_map(fn ($i) => ['nom' => 'Dirigeant ' . $i, 'qualite' => 'Gérant'], range(1, 15));
        $this->actingAs($this->admin)->withSession($this->sess())->from('/reporting/liasse/sn')
            ->post('/parametres/identification-fiscale', ['dirigeants' => $dirigeants])->assertRedirect();

        $d = app(DossierLiasse::class)->construire($this->entreprise->fresh(), $this->exercice, 'sn');
        $codes = array_column($d['pages'], 'code');
        $i = array_search('FICHE_R3', $codes);
        $this->assertSame('FICHE_R3_S2', $codes[$i + 1]);
        $numeros = collect($d['pages'])->where('inclus', true)->pluck('numero_imprime')->filter()->values()->all();
        $this->assertSame(range(1, count($numeros)), $numeros);
        $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/sn')->assertOk()->assertSee('Dirigeant 15');
    }

    public function test_bouton_ia_masque_si_l_ia_n_est_pas_active(): void
    {
        $this->jeuDeDonnees();
        $this->assertFalse(DossierLiasse::iaDisponible($this->entreprise->id));
        $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/sn')
            ->assertOk()->assertSee('data-source="regles"', false)->assertDontSee('data-source="ia"', false);
        // Demande IA sans IA active : proposition par les règles, rien n'est enregistré.
        $r = $this->actingAs($this->admin)->withSession($this->sess())
            ->postJson('/reporting/liasse/sn/proposition', ['note' => '21', 'source' => 'ia'])->assertOk();
        $this->assertSame('regles', $r->json('source'));
        $this->assertArrayNotHasKey('commentaire_21', app(DossierLiasse::class)->lire($this->entreprise->id, $this->exercice->id, DossierLiasse::PAGE_SAISIES));
    }

    public function test_autre_entreprise_refusee_pour_un_exercice_etranger(): void
    {
        $autre = User::factory()->create(['role' => 'admin']);
        $societe = Company::create([
            'company_name' => 'AUTRE', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'autre@test.ci', 'user_id' => $autre->id, 'account_digits' => 8,
        ]);
        $autre->update(['company_id' => $societe->id]);
        // L'exercice de TEST LIASSE en session ne doit pas être utilisé pour AUTRE.
        $r = $this->actingAs($autre)->withSession(['current_company_id' => $societe->id, 'current_exercice_id' => $this->exercice->id])
            ->get('/reporting/liasse/sn');
        $this->assertNotEquals(500, $r->status());
        $r->assertDontSee('TEST LIASSE', false);
    }

    private function pdfMinimal(): string
    {
        $m = new \Mpdf\Mpdf(['tempDir' => storage_path('app/mpdf')]);
        $m->WriteHTML('<p>Etat 301</p>');
        $m->AddPage();
        $m->WriteHTML('<p>suite</p>');

        return $m->Output('', 'S');
    }
}
