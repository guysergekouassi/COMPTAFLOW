<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\User;
use App\Services\Liasse\ControlesLiasse;
use App\Services\Liasse\DossierLiasse;
use App\Services\Liasse\IdentificationEntreprise;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Liasse fiscale : saisie directe sur les feuilles (enregistrement immédiat,
 * formats, identification partagée, cloisonnement) et contrôles de cohérence.
 */
class LiasseSaisieEtControlesTest extends TestCase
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
    private function piece(array $lignes, ?int $exercice = null): void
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
                'exercices_comptables_id' => $exercice ?? $this->exercice->id, 'statut' => 'approved',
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

    private function champ(string $champ, ?string $valeur, string $regime = 'sn')
    {
        return $this->actingAs($this->admin)->withSession($this->sess())
            ->postJson('/reporting/liasse/' . $regime . '/champ', ['champ' => $champ, 'valeur' => $valeur]);
    }

    /** Contrôles de la liasse, indexés par code. */
    private function controles(string $regime = 'sn'): array
    {
        $d = app(DossierLiasse::class)->construire($this->entreprise->fresh(), $this->exercice, $regime);

        return collect($d['controles'])->keyBy('code')->all();
    }

    // ── Saisie directe ──────────────────────────────────────────────────

    public function test_ncc_saisi_sur_la_liasse_met_a_jour_l_identification_partagee(): void
    {
        $this->champ('ident.ncc', '1216629h')->assertOk()->assertJson(['ok' => true, 'valeur' => '1216629H']);
        $this->assertSame('1216629H', $this->entreprise->fresh()->ncc);

        $this->champ('ident.ncc', '12AB')->assertStatus(422)->assertJsonValidationErrors('valeur');
        $this->assertSame('1216629H', app(IdentificationEntreprise::class)->lire($this->entreprise->fresh())['ncc']);
    }

    public function test_formats_effacement_et_listes(): void
    {
        $this->champ('saisie.date_signature', '31/13/2026')->assertStatus(422);
        $this->champ('saisie.date_signature', '15/03/2027')->assertOk()->assertJson(['valeur' => '15/03/2027']);
        $this->assertSame('15/03/2027', app(DossierLiasse::class)->lire($this->entreprise->id, $this->exercice->id, DossierLiasse::PAGE_SAISIES)['date_signature']);
        // Effacé = effacé.
        $this->champ('saisie.date_signature', '')->assertOk();
        $this->assertNull(app(DossierLiasse::class)->lire($this->entreprise->id, $this->exercice->id, DossierLiasse::PAGE_SAISIES)['date_signature'] ?? null);

        $this->champ('ident.denomination', '')->assertStatus(422);
        $this->champ('ident.dirigeants.0.nom', 'KOUASSI Aya')->assertOk();
        $this->champ('ident.dirigeants.0.qualite', 'Gérante')->assertOk();
        $dirigeants = app(IdentificationEntreprise::class)->lire($this->entreprise->fresh())['dirigeants'];
        $this->assertCount(1, $dirigeants);
        $this->assertSame(['KOUASSI Aya', 'Gérante'], [$dirigeants[0]['nom'], $dirigeants[0]['qualite']]);
        $this->champ('ident.dirigeants.999.nom', 'X')->assertStatus(422);
        $this->champ('autre.chose', 'X')->assertStatus(422);
        $this->champ('saisie.selection_sn', '{}')->assertStatus(422);
    }

    public function test_case_a_de_la_fiche_r4_et_cloisonnement(): void
    {
        $this->jeuDeDonnees();
        $this->champ('choix.note.28', 'A')->assertOk()->assertJson(['recharger' => true]);
        $d = app(DossierLiasse::class)->construire($this->entreprise, $this->exercice, 'sn');
        $this->assertContains('28', $d['notesImprimees']);
        $this->champ('choix.note.28', 'NA')->assertOk();
        $this->assertNotContains('28', app(DossierLiasse::class)->construire($this->entreprise, $this->exercice, 'sn')['notesImprimees']);

        // Une autre entreprise n'est jamais touchée : la saisie va à l'entreprise de la session.
        $autre = Company::create(['company_name' => 'AUTRE', 'activity' => 'X', 'juridique_form' => 'SA', 'email_adresse' => 'autre@test.ci', 'user_id' => $this->admin->id]);
        $this->champ('ident.ncc', '7654321Z')->assertOk();
        $this->assertNotSame('7654321Z', app(IdentificationEntreprise::class)->lire($autre->fresh())['ncc']);
    }

    public function test_zones_a_saisir_a_l_ecran_jamais_dans_le_pdf(): void
    {
        $this->jeuDeDonnees();
        $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/sn')
            ->assertOk()->assertSee('data-champ="ident.ncc"', false)->assertSee('contenteditable', false);
        $d = app(DossierLiasse::class)->construire($this->entreprise, $this->exercice, 'sn');
        $feuilles = array_values(array_filter($d['pages'], fn ($p) => in_array($p['code'], ['GARDE', 'FICHE_R1', 'FICHE_R3', 'NOTE_27B'], true)));
        $html = view('reporting.liasse.pdf', ['d' => $d, 'nf' => \App\Http\Controllers\Reporting\LiasseFiscaleController::formateur(), 'feuilles' => $feuilles, 'mono' => false, 'pdf' => true])->render();
        $this->assertStringContainsString('FICHE R1', $html);
        $this->assertStringNotContainsString('lf-ed', $html);
        $this->assertStringNotContainsString('contenteditable', $html);
    }

    // ── Contrôles de cohérence ──────────────────────────────────────────

    public function test_controles_satisfaits_sur_une_comptabilite_coherente(): void
    {
        $this->jeuDeDonnees();
        $c = $this->controles();
        foreach (['pieces', 'equilibre', 'resultat', 'tresorerie', 'note_3a', 'note_3c', 'dotations', 'note_6_10', 'note_7_10', 'note_11_14', 'note_17_9', 'note_21_27', 'note_22_4', 'regime'] as $code) {
            $this->assertArrayHasKey($code, $c, $code);
            $this->assertSame('ok', $c[$code]['statut'], $code . ' : ' . json_encode($c[$code]));
        }
        // Pas d'exercice précédent : signalé (ZA et bilan N-1 à zéro), sans être un écart.
        $this->assertSame('alerte', $c['a_nouveaux']['statut']);
        $this->assertStringContainsString('Exercice N-1 absent', $c['a_nouveaux']['titre']);

        $s = $this->controles('smt');
        foreach (['pieces', 'equilibre', 'resultat', 'resultat_comptable', 'note7'] as $code) {
            $this->assertSame('ok', $s[$code]['statut'], $code . ' : ' . json_encode($s[$code]));
        }
        // Résultat SMT = résultat comptable : apports, emprunt et achat de matériel ne sont pas des recettes / dépenses.
        $d = app(DossierLiasse::class)->construire($this->entreprise, $this->exercice, 'smt');
        $this->assertEquals(32000000, $d['smt']['resultat']['KZC']);
        $this->assertEquals(0, $d['smt']['resultat']['KB']);
        $this->assertEquals(15000000, $d['smt']['ventilation']['materiel']);
    }

    public function test_piece_desequilibree_et_bilan_desequilibre(): void
    {
        $this->jeuDeDonnees();
        $this->piece(['60110000' => [1000000, 0]]);
        $c = $this->controles();
        $this->assertSame('ecart', $c['pieces']['statut']);
        $this->assertStringContainsString('P9', $c['pieces']['correction']);
        $this->assertSame('ecart', $c['equilibre']['statut']);
        $this->assertSame('BILAN', $c['equilibre']['page']);
    }

    public function test_tft_qui_ne_retrouve_pas_la_tresorerie_du_bilan(): void
    {
        $this->jeuDeDonnees();
        $this->champ('tft.FF', '-2000000')->assertOk();
        $c = $this->controles()['tresorerie'];
        $this->assertSame('ecart', $c['statut']);
        $this->assertEquals(26000000, $c['attendu']);
        $this->assertEquals(-2000000, $c['ecart']);
        $this->assertSame('TFT', $c['page']);
    }

    public function test_dotation_sans_amortissement_et_note_non_raccordee(): void
    {
        $this->jeuDeDonnees();
        $this->piece(['68130000' => [1000000, 0], '40110000' => [0, 1000000]]);
        $c = $this->controles();
        $this->assertSame('alerte', $c['dotations']['statut']);
        $this->assertEquals(4000000, $c['dotations']['attendu']);
        $this->assertEquals(3000000, $c['dotations']['obtenu']);

        // Total de note différent du poste du bilan qu'elle détaille.
        $d = app(DossierLiasse::class)->construire($this->entreprise, $this->exercice, 'sn');
        $d['bilan']['actif']['BB']['net'] += 500;
        $n = collect((new ControlesLiasse())->controler($d + ['mvt' => fn () => 0.0]))->keyBy('code')['note_6_10'];
        $this->assertSame('alerte', $n['statut']);
        $this->assertSame('NOTE_6', $n['page']);
    }

    public function test_journal_de_tresorerie_smt_et_a_nouveaux(): void
    {
        $this->jeuDeDonnees();
        // Mouvement de banque sans contrepartie : absent du journal de trésorerie.
        $this->piece(['52110000' => [2000000, 0]]);
        $c = $this->controles('smt')['note7'];
        $this->assertSame('ecart', $c['statut']);
        $this->assertEquals(28000000, $c['attendu']);
        $this->assertEquals(26000000, $c['obtenu']);

        // Exercice précédent sans à-nouveaux repris.
        $prec = ExerciceComptable::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2025',
            'date_debut' => '2025-01-01', 'date_fin' => '2025-12-31', 'is_active' => false, 'cloturer' => 1,
        ]);
        $this->piece(['52110000' => [4000000, 0], '10130000' => [0, 4000000]], $prec->id);
        $an = $this->controles()['a_nouveaux'];
        $this->assertSame('ecart', $an['statut']);
        $this->assertEquals(4000000, $an['attendu']);
        $this->assertEquals(0, $an['obtenu']);
    }

    public function test_regime_seuils_smt_et_champs_obligatoires(): void
    {
        $this->jeuDeDonnees(); // CA 50 M
        $this->assertSame('alerte', $this->controles('smt')['regime']['statut']); // au-delà de 30 M (services)
        $this->piece(['41110000' => [20000000, 0], '70110000' => [0, 20000000]]); // CA 70 M
        $this->assertSame('ecart', $this->controles('smt')['regime']['statut']);

        $this->champ('ident.regime_fiscal', '4')->assertOk();
        $this->assertSame('ecart', $this->controles('sn')['regime_liasse']['statut']);

        $c = $this->controles();
        $this->assertSame('ident.ncc', $c['manque_ncc']['champ']);
        $this->assertSame('GARDE', $c['manque_ncc']['page']);
        $this->assertArrayHasKey('manque_dirigeants', $c);
        $this->assertArrayHasKey('manque_date_signature', $c);
        $this->champ('ident.ncc', '1216629H')->assertOk();
        $this->champ('saisie.date_signature', '31/03/2027')->assertOk();
        $this->champ('ident.dirigeants.0.nom', 'KOUASSI Aya')->assertOk();
        $c = $this->controles();
        $this->assertArrayNotHasKey('manque_ncc', $c);
        $this->assertArrayNotHasKey('manque_date_signature', $c);
        $this->assertArrayNotHasKey('manque_dirigeants', $c);
        $this->assertArrayNotHasKey('manque_expert_visa', $this->controles('smt')); // visa : système normal seulement
    }

    public function test_panneau_des_controles_a_l_ecran(): void
    {
        $this->jeuDeDonnees();
        $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/sn')
            ->assertOk()->assertSee('id="lqControles"', false)->assertSee('Contrôles de cohérence', false)
            ->assertSee('data-controle="manque_ncc"', false)->assertSee('data-focus-champ="ident.ncc"', false);
    }

    // ── Affichage : plein écran, bandeau N-1, fiches dans le volet ─────

    public function test_boutons_de_lecture_plein_ecran(): void
    {
        $this->jeuDeDonnees();
        $html = $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/sn')->assertOk()->getContent();
        $this->assertStringContainsString('data-voir="BILAN_ACTIF"', $html);
        $this->assertStringContainsString('id="lqVoirTout"', $html);
        $this->assertStringContainsString('id="lqVue"', $html);
        // Un bouton « Voir » par feuille (les états déposés sous forme de fichier n'en ont pas).
        $this->assertSame(substr_count($html, '<i class="fas fa-download"></i> PDF de cette page</a>'), substr_count($html, 'data-voir="'));
        $this->assertStringContainsString('data-code="BILAN_ACTIF" data-titre="', $html);
    }

    public function test_bandeau_n1_compact_et_masquable(): void
    {
        $this->jeuDeDonnees();
        $html = $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/sn')->assertOk()->getContent();
        $this->assertStringContainsString('id="lqoBandeau"', $html);
        $this->assertStringContainsString('data-lqo-masquer', $html);
        $this->assertStringContainsString('data-lqo-afficher hidden', $html);
        $this->assertStringContainsString('N-1 absent', $html);
        // Mémorisé par entreprise et par exercice.
        $this->assertStringContainsString("lq_n1_masque_{$this->entreprise->id}_{$this->exercice->id}", $html);
        // Le bandeau est dans la barre : plus d'encadré pleine largeur au-dessus des pages.
        $this->assertStringNotContainsString('lqo-tete', $html);
        $this->assertLessThan(strpos($html, 'class="lq-corps"'), strpos($html, 'id="lqoBandeau"'));
    }

    public function test_fiche_r4_et_notes_dgi_dans_le_volet_synchronisees(): void
    {
        $this->jeuDeDonnees();
        $this->champ('choix.note.28', 'A')->assertOk();
        $html = $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/sn')->assertOk()->getContent();
        $this->assertStringContainsString('id="lqO-r4"', $html);
        $this->assertStringContainsString('id="lqO-dgi"', $html);
        $this->assertStringContainsString('id="volet-FICHE_R4"', $html);
        $this->assertStringContainsString('id="volet-NOTES_DGI"', $html);
        $this->assertSame(1, substr_count($html, 'id="feuille-FICHE_R4"'));
        // La case A de la note 28 est cochée sur la page et dans le volet (même enregistrement).
        $this->assertSame(2, preg_match_all('/data-champ="choix\.note\.28" data-valeur="A"[^>]*>(<span[^>]*>)?☑/u', $html));
        $this->assertSame(2, preg_match_all('/data-champ="choix\.dgi\.SUPPL 5" data-valeur="NA"[^>]*>(<span[^>]*>)?☑/u', $html));
    }
}
