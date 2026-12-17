<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\PlanTiers;
use App\Models\User;
use App\Services\Hub\GrandsLivres;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Les rapports comptables que ComptaFlow envoie au FlowHub (GET /api/rapports/{cle}).
 *
 * Une année de démonstration à montants ronds ; chaque attendu se recalcule à
 * la main dans le commentaire du test.
 *
 * Ouverture 2026 (report à nouveau) : banque 2 000 000, matériel 1 000 000
 * (amorti 200 000), client CLI001 500 000 ; capital 1 500 000, emprunt 1 800 000.
 *
 * Résultat 2026 = ventes 1 100 000 (dont 100 000 en attente de validation)
 *   − achats 400 000 + variation de stock 80 000 − salaires 300 000
 *   − intérêts 10 000 − dotation 100 000 + HAO (15 000 − 5 000) − impôt 20 000
 *   = 360 000.
 */
class HubRapportsTest extends TestCase
{
    use DatabaseTransactions;

    protected const JETON = 'jeton-hub-de-test-0123456789abcdef';

    protected Company $company;
    protected User $user;
    protected CodeJournal $journal;
    protected ExerciceComptable $ex2026;
    protected array $tiers = [];
    private int $numero = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        Carbon::setTestNow('2026-11-23 10:00:00');
        config(['flowhub.shared_token' => self::JETON, 'services.flowhub.shared_token' => self::JETON]);

        $this->company = Company::create([
            'company_name' => 'Demo Rapports SARL', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'demo-rapports@test.ci', 'account_digits' => 8,
        ]);
        $this->user = User::factory()->create(['company_id' => $this->company->id]);
        $this->actingAs($this->user);
        session(['current_company_id' => $this->company->id]);

        $this->journal = CodeJournal::create([
            'company_id' => $this->company->id, 'user_id' => $this->user->id,
            'code_journal' => 'OD', 'intitule' => 'Opérations diverses', 'traitement_analytique' => 0,
        ]);

        foreach ([
            '10110000' => 'CAPITAL', '16210000' => 'EMPRUNTS', '24410000' => 'MATERIEL', '28440000' => 'AMORT. MATERIEL',
            '31110000' => 'STOCKS', '40110000' => 'FOURNISSEURS', '41110000' => 'CLIENTS', '42210000' => 'REMUNERATIONS DUES',
            '43110000' => 'CNPS', '44100000' => 'ETAT IMPOT SUR BENEFICES', '44310000' => 'TVA FACTUREE', '44510000' => 'TVA RECUPERABLE',
            '44710000' => 'IMPOTS RETENUS', '48110000' => 'FOURNISSEURS D\'INVESTISSEMENTS', '52110000' => 'BANQUE', '57110000' => 'CAISSE',
            '60110000' => 'ACHATS DE MARCHANDISES', '60310000' => 'VARIATION DES STOCKS', '66110000' => 'SALAIRES', '67110000' => 'INTERETS',
            '68110000' => 'DOTATIONS', '70110000' => 'VENTES', '83110000' => 'CHARGES HAO', '84110000' => 'PRODUITS HAO',
            '89110000' => 'IMPOT SUR LE RESULTAT',
        ] as $numero => $intitule) {
            PlanComptable::create(['company_id' => $this->company->id, 'user_id' => $this->user->id, 'numero_de_compte' => $numero, 'intitule' => $intitule]);
        }

        foreach ([['CLI001', 'CLIENT ALPHA', 'client', '41110000'], ['FRS001', 'FOURNISSEUR BETA', 'fournisseur', '40110000']] as [$num, $nom, $type, $compte]) {
            $this->tiers[$num] = PlanTiers::create([
                'numero_de_tiers' => $num . '-' . $this->company->id, 'intitule' => $nom, 'type_de_tiers' => $type,
                'compte_general' => $this->compte($compte), 'user_id' => $this->user->id, 'company_id' => $this->company->id,
            ])->id;
        }

        $this->ex2026 = $this->exercice(2026);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ------------------------------------------------------------------
    // Outils
    // ------------------------------------------------------------------

    protected function exercice(int $annee, bool $cloture = false): ExerciceComptable
    {
        return ExerciceComptable::create([
            'company_id' => $this->company->id, 'user_id' => $this->user->id, 'intitule' => "EXERCICE $annee",
            'date_debut' => "$annee-01-01", 'date_fin' => "$annee-12-31", 'is_active' => !$cloture, 'cloturer' => $cloture ? 1 : 0,
        ]);
    }

    protected function compte(string $numero): int
    {
        return PlanComptable::where('company_id', $this->company->id)->where('numero_de_compte', $numero)->firstOrFail()->id;
    }

    /**
     * @param  array<int, array{0:string,1:float,2:float,3?:string}>  $lignes  [compte, débit, crédit, tiers]
     */
    protected function piece(ExerciceComptable $exercice, string $date, array $lignes, string $statut = 'approved', bool $ran = false): void
    {
        $numero = 'ECR-' . str_pad((string) ++$this->numero, 6, '0', STR_PAD_LEFT);
        foreach ($lignes as $l) {
            EcritureComptable::create([
                'company_id' => $this->company->id, 'code_journal_id' => $this->journal->id, 'user_id' => $this->user->id,
                'exercices_comptables_id' => $exercice->id, 'date' => $date, 'n_saisie' => $numero,
                'description_operation' => 'Démo ' . $numero, 'plan_comptable_id' => $this->compte($l[0]),
                'plan_tiers_id' => isset($l[3]) ? $this->tiers[$l[3]] : null,
                'debit' => $l[1], 'credit' => $l[2], 'statut' => $statut, 'is_ran' => $ran,
            ]);
        }
    }

    /** L'année 2026 décrite en tête de classe. */
    protected function anneeDeDemo(): void
    {
        $ex = $this->ex2026;
        // Report à nouveau.
        $this->piece($ex, '2026-01-01', [
            ['52110000', 2000000, 0], ['24410000', 1000000, 0], ['41110000', 500000, 0, 'CLI001'],
            ['10110000', 0, 1500000], ['28440000', 0, 200000], ['16210000', 0, 1800000],
        ], 'approved', true);
        $this->piece($ex, '2026-03-10', [['41110000', 1180000, 0, 'CLI001'], ['70110000', 0, 1000000], ['44310000', 0, 180000]]);
        $this->piece($ex, '2026-03-12', [['60110000', 400000, 0], ['44510000', 72000, 0], ['40110000', 0, 472000, 'FRS001']]);
        $this->piece($ex, '2026-03-31', [['66110000', 300000, 0], ['42210000', 0, 250000], ['43110000', 0, 30000], ['44710000', 0, 20000]]);
        $this->piece($ex, '2026-04-05', [['67110000', 10000, 0], ['52110000', 0, 10000]]);
        $this->piece($ex, '2026-04-10', [['83110000', 5000, 0], ['57110000', 0, 5000]]);
        $this->piece($ex, '2026-04-11', [['52110000', 15000, 0], ['84110000', 0, 15000]]);
        $this->piece($ex, '2026-04-15', [['52110000', 1000000, 0], ['41110000', 0, 1000000, 'CLI001']]);
        $this->piece($ex, '2026-05-02', [['40110000', 300000, 0, 'FRS001'], ['52110000', 0, 300000]]);
        $this->piece($ex, '2026-05-05', [['57110000', 50000, 0], ['52110000', 0, 50000]]);
        $this->piece($ex, '2026-06-30', [['68110000', 100000, 0], ['28440000', 0, 100000]]);
        $this->piece($ex, '2026-06-30', [['31110000', 80000, 0], ['60310000', 0, 80000]]);
        $this->piece($ex, '2026-07-01', [['24410000', 600000, 0], ['48110000', 0, 600000]]);
        $this->piece($ex, '2026-08-01', [['48110000', 600000, 0], ['52110000', 0, 600000]]);
        $this->piece($ex, '2026-09-01', [['16210000', 300000, 0], ['52110000', 0, 300000]]);
        $this->piece($ex, '2026-11-10', [['89110000', 20000, 0], ['44100000', 0, 20000]]);
        // En attente : comptée et signalée. Rejetée : exclue.
        $this->piece($ex, '2026-11-15', [['57110000', 100000, 0], ['70110000', 0, 100000]], 'pending');
        $this->piece($ex, '2026-11-16', [['57110000', 999000, 0], ['70110000', 0, 999000]], 'rejected');
    }

    protected function rapport(string $cle, array $query = [], int $statut = 200): array
    {
        $reponse = $this->withHeaders(['X-Hub-Token' => self::JETON, 'Accept' => 'application/json'])
            ->getJson("/api/rapports/$cle?" . http_build_query(['company_id' => $this->company->id] + $query));
        $reponse->assertStatus($statut);

        return $reponse->json();
    }

    /** La ligne d'un tableau dont la colonne $cle vaut $valeur. */
    protected function ligne(array $json, string $valeur, string $cle = 'ref', int $tableau = 0): array
    {
        foreach ($json['data']['tableaux'][$tableau]['lignes'] as $l) {
            if (($l['valeurs'][$cle] ?? null) === $valeur) {
                return $l['valeurs'];
            }
        }
        $this->fail("Ligne « $valeur » introuvable.");
    }

    protected function avertit(array $json, string $morceau): bool
    {
        foreach ($json['data']['avertissements'] as $a) {
            if (str_contains($a, $morceau)) {
                return true;
            }
        }

        return false;
    }

    // ------------------------------------------------------------------
    // Accès
    // ------------------------------------------------------------------

    public function test_jeton_obligatoire(): void
    {
        $this->getJson("/api/rapports/bilan?company_id={$this->company->id}")->assertUnauthorized();
    }

    public function test_company_id_obligatoire_et_societe_connue(): void
    {
        $this->withHeaders(['X-Hub-Token' => self::JETON])->getJson('/api/rapports/balance')->assertStatus(422);
        $this->withHeaders(['X-Hub-Token' => self::JETON])->getJson('/api/rapports/balance?company_id=999999')->assertNotFound();
    }

    public function test_un_exercice_d_une_autre_societe_est_refuse(): void
    {
        $autre = Company::create(['company_name' => 'Autre', 'activity' => 'T', 'juridique_form' => 'SA', 'email_adresse' => 'autre@test.ci', 'account_digits' => 8]);
        $exAutre = ExerciceComptable::create([
            'company_id' => $autre->id, 'user_id' => $this->user->id, 'intitule' => 'AUTRE', 'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31',
        ]);

        $this->rapport('bilan', ['exercice_id' => $exAutre->id], 404);
        $this->rapport('bilan', ['month' => '13'], 422);
        $this->rapport('bilan', ['month' => '2025-12'], 422);
        $this->rapport('balance', ['classe' => 'x'], 422);
        $this->rapport('grand-livre', ['compte' => '41%'], 422);
        $this->withHeaders(['X-Hub-Token' => self::JETON])->getJson("/api/rapports/inconnu?company_id={$this->company->id}")->assertNotFound();
    }

    // ------------------------------------------------------------------
    // Balance
    // ------------------------------------------------------------------

    public function test_la_balance_est_equilibree_et_exclut_les_rejets(): void
    {
        $this->anneeDeDemo();
        $json = $this->rapport('balance');
        $total = $this->ligne($json, 'TOTAL GÉNÉRAL', 'intitule');

        // Ouverture : 3 500 000 de part et d'autre.
        $this->assertSame(3500000, $total['ouverture_debit']);
        $this->assertSame(3500000, $total['ouverture_credit']);
        $this->assertSame($total['mouvements_debit'], $total['mouvements_credit']);
        $this->assertSame($total['solde_debit'], $total['solde_credit']);

        // Ventes : 1 000 000 + 100 000 en attente ; la vente rejetée (999 000) n'y est pas.
        $ventes = $this->ligne($json, '70110000', 'compte');
        $this->assertSame(1100000, $ventes['mouvements_credit']);
        $this->assertSame(1100000, $ventes['solde_credit']);
        // Banque : 2 000 000 d'ouverture, 1 755 000 à la clôture.
        $banque = $this->ligne($json, '52110000', 'compte');
        $this->assertSame(2000000, $banque['ouverture_debit']);
        $this->assertSame(1755000, $banque['solde_debit']);

        $this->assertTrue($this->avertit($json, 'en attente de validation'));
        $this->assertFalse($this->avertit($json, "n'est pas équilibrée"));
        $this->assertNotEmpty($json['data']['options']['classe']);
    }

    public function test_la_balance_filtre_une_classe(): void
    {
        $this->anneeDeDemo();
        $json = $this->rapport('balance', ['classe' => '5']);
        $comptes = array_values(array_filter(array_map(fn ($l) => $l['valeurs']['compte'] ?? null, $json['data']['tableaux'][0]['lignes']), fn ($c) => $c && ctype_digit($c)));
        $this->assertSame(['52110000', '57110000'], $comptes);
        // Trésorerie : banque 1 755 000 + caisse 145 000.
        $this->assertSame(1900000, $this->ligne($json, 'TOTAL CLASSE 5', 'intitule')['solde_debit']);
    }

    // ------------------------------------------------------------------
    // Balance des tiers
    // ------------------------------------------------------------------

    public function test_la_balance_des_tiers_par_type(): void
    {
        $this->anneeDeDemo();

        $tous = $this->rapport('balance-tiers');
        // Client : 500 000 + 1 180 000 − 1 000 000 = 680 000 ; fournisseur : 472 000 − 300 000 = 172 000.
        $this->assertSame(680000, $tous['data']['indicateurs'][0]['valeur']);
        $this->assertSame(172000, $tous['data']['indicateurs'][1]['valeur']);

        $clients = $this->rapport('balance-tiers', ['type_tiers' => 'clients']);
        $lignes = array_values(array_filter($clients['data']['tableaux'][0]['lignes'], fn ($l) => $l['type'] === 'ligne'));
        $this->assertCount(1, $lignes);
        $this->assertSame('CLIENT ALPHA', $lignes[0]['valeurs']['intitule']);
        $this->assertSame(500000, $lignes[0]['valeurs']['ouverture_debit']);
        $this->assertSame(680000, $lignes[0]['valeurs']['solde_debit']);
        $this->assertSame('41110000', $lignes[0]['valeurs']['compte']);

        $this->rapport('balance-tiers', ['type_tiers' => 'salaries'], 422);
    }

    // ------------------------------------------------------------------
    // Bilan
    // ------------------------------------------------------------------

    public function test_le_bilan_est_equilibre_et_classe_les_comptes_selon_leur_solde(): void
    {
        $this->anneeDeDemo();
        $json = $this->rapport('bilan');

        // Matériel 1 600 000 brut, 300 000 amortis.
        $am = $this->ligne($json, 'AM');
        $this->assertSame([1600000, 300000, 1300000], [$am['brut'], $am['amort'], $am['net']]);
        $this->assertSame(80000, $this->ligne($json, 'BB')['net']);
        $this->assertSame(680000, $this->ligne($json, 'BI')['net']);
        $this->assertSame(72000, $this->ligne($json, 'BJ')['net']);
        $this->assertSame(1900000, $this->ligne($json, 'BS')['net']);
        $this->assertSame(4032000, $this->ligne($json, 'BZ')['net']);

        $this->assertSame(1500000, $this->ligne($json, 'CA', 'ref', 1)['net']);
        $this->assertSame(360000, $this->ligne($json, 'CJ', 'ref', 1)['net']);
        $this->assertSame(1500000, $this->ligne($json, 'DA', 'ref', 1)['net']);
        $this->assertSame(172000, $this->ligne($json, 'DJ', 'ref', 1)['net']);
        // 443 180 000 + 422 250 000 + 431 30 000 + 447 20 000 + 441 20 000.
        $this->assertSame(500000, $this->ligne($json, 'DK', 'ref', 1)['net']);
        $this->assertSame(4032000, $this->ligne($json, 'DZ', 'ref', 1)['net']);

        $this->assertFalse($this->avertit($json, "n'est pas équilibré"));
    }

    public function test_un_client_crediteur_est_une_avance_recue_au_passif(): void
    {
        $this->anneeDeDemo();
        // Le client verse 1 000 000 de plus que sa dette : solde 680 000 − 1 000 000 = −320 000.
        $this->piece($this->ex2026, '2026-10-01', [['52110000', 1000000, 0], ['41110000', 0, 1000000, 'CLI001']]);
        $json = $this->rapport('bilan');

        $this->assertSame(0, $this->ligne($json, 'BI')['net']);
        $this->assertSame(320000, $this->ligne($json, 'DI', 'ref', 1)['net']);
        $this->assertSame($this->ligne($json, 'BZ')['net'], $this->ligne($json, 'DZ', 'ref', 1)['net']);
    }

    public function test_le_bilan_a_la_fin_d_un_mois(): void
    {
        $this->anneeDeDemo();
        // Au 30/04 : 1 000 000 − 400 000 − 300 000 − 10 000 + 15 000 − 5 000 = 300 000.
        $json = $this->rapport('bilan', ['month' => 4]);
        $this->assertSame(300000, $this->ligne($json, 'CJ', 'ref', 1)['net']);
        $this->assertSame($this->ligne($json, 'BZ')['net'], $this->ligne($json, 'DZ', 'ref', 1)['net']);
        $this->assertSame('2026-04-30', $json['data']['periode']['fin']);
    }

    public function test_sans_report_a_nouveau_le_resultat_anterieur_va_en_report_a_nouveau(): void
    {
        $ex2025 = $this->exercice(2025, true);
        $this->piece($ex2025, '2025-06-01', [['52110000', 200000, 0], ['70110000', 0, 200000]]);
        $this->piece($this->ex2026, '2026-02-01', [['52110000', 50000, 0], ['70110000', 0, 50000]]);

        $bilan = $this->rapport('bilan');
        $this->assertSame(200000, $this->ligne($bilan, 'CH', 'ref', 1)['net']);
        $this->assertSame(50000, $this->ligne($bilan, 'CJ', 'ref', 1)['net']);
        $this->assertSame(250000, $this->ligne($bilan, 'BS')['net']);
        $this->assertSame(250000, $this->ligne($bilan, 'DZ', 'ref', 1)['net']);
        $this->assertTrue($this->avertit($bilan, 'Pas de report à nouveau'));

        // La balance garde ses comptes de gestion à l'exercice, et une ligne de synthèse en classe 1.
        $balance = $this->rapport('balance');
        $synthese = $this->ligne($balance, 'Résultats des exercices antérieurs sans report à nouveau (classes 6 à 8)', 'intitule');
        $this->assertSame(200000, $synthese['ouverture_credit']);
        $this->assertSame(50000, $this->ligne($balance, '70110000', 'compte')['solde_credit']);
        $total = $this->ligne($balance, 'TOTAL GÉNÉRAL', 'intitule');
        $this->assertSame($total['solde_debit'], $total['solde_credit']);
    }

    // ------------------------------------------------------------------
    // Compte de résultat et compte d'exploitation
    // ------------------------------------------------------------------

    public function test_le_compte_de_resultat_donne_le_resultat_net_des_kpi(): void
    {
        $this->anneeDeDemo();
        $json = $this->rapport('compte-resultat');

        $this->assertSame(1100000, $this->ligne($json, 'TA')['montant']);
        $this->assertSame(400000, $this->ligne($json, 'RA')['montant']);
        $this->assertSame(-80000, $this->ligne($json, 'RB')['montant']);
        $this->assertSame(780000, $this->ligne($json, 'XA')['montant']);
        $this->assertSame(480000, $this->ligne($json, 'XD')['montant']);
        $this->assertSame(380000, $this->ligne($json, 'XE')['montant']);
        $this->assertSame(-10000, $this->ligne($json, 'XF')['montant']);
        $this->assertSame(10000, $this->ligne($json, 'XH')['montant']);
        $this->assertSame(360000, $this->ligne($json, 'XI')['montant']);

        $kpis = $this->withHeaders(['X-Hub-Token' => self::JETON])
            ->getJson("/api/dashboard/kpis?company_id={$this->company->id}")->assertOk()->json('data');
        $this->assertEquals($kpis['resultat_net'], $this->ligne($json, 'XI')['montant']);
        $this->assertEquals($kpis['chiffre_affaires'], $this->ligne($json, 'XB')['montant']);
    }

    public function test_le_compte_d_exploitation_ventile_par_mois(): void
    {
        $this->anneeDeDemo();
        $json = $this->rapport('compte-exploitation');
        $data = $json['data'];

        $this->assertCount(2 + 12 + 1, $data['tableaux'][0]['colonnes']);
        $ca = $this->ligne($json, 'XB');
        $this->assertSame(1000000, $ca['m2026_03']);
        $this->assertSame(100000, $ca['m2026_11']);
        $this->assertNull($ca['m2026_12'], 'mois à venir : vide');
        $this->assertSame(1100000, $ca['total']);
        $net = $this->ligne($json, 'XI');
        $this->assertSame(360000, $net['total']);
        $mois = array_filter($net, fn ($v, $k) => str_starts_with($k, 'm2026_'), ARRAY_FILTER_USE_BOTH);
        $this->assertSame(360000, array_sum($mois));
        // Une ligne sans montant n'est pas affichée (pas de subventions d'exploitation).
        $this->assertNotContains('TG', array_map(fn ($l) => $l['valeurs']['ref'], $data['tableaux'][0]['lignes']));
        $this->assertSame(1000000, $data['graphiques'][0]['series'][0]['valeurs'][2]);
    }

    // ------------------------------------------------------------------
    // Flux de trésorerie
    // ------------------------------------------------------------------

    public function test_le_tableau_des_flux_finit_sur_la_tresorerie_du_bilan(): void
    {
        $this->anneeDeDemo();
        $json = $this->rapport('flux-tresorerie');

        $this->assertSame(2000000, $this->ligne($json, 'ZA')['montant']);
        // CAFG = 360 000 + dotation 100 000.
        $this->assertSame(460000, $this->ligne($json, 'FA')['montant']);
        $this->assertSame(-80000, $this->ligne($json, 'FC')['montant']);
        // Créances : client +180 000, TVA récupérable +72 000.
        $this->assertSame(-252000, $this->ligne($json, 'FD')['montant']);
        // Passif circulant : fournisseur 172 000, TVA 180 000, paie 300 000, impôt 20 000.
        $this->assertSame(672000, $this->ligne($json, 'FE')['montant']);
        $this->assertSame(800000, $this->ligne($json, 'ZB')['montant']);
        $this->assertSame(-600000, $this->ligne($json, 'FG')['montant']);
        $this->assertSame(-300000, $this->ligne($json, 'FQ')['montant']);
        $this->assertSame(-100000, $this->ligne($json, 'ZG')['montant']);
        $this->assertSame(1900000, $this->ligne($json, 'ZH')['montant']);

        $bilan = $this->rapport('bilan');
        $this->assertSame($this->ligne($bilan, 'BT')['net'] - $this->ligne($bilan, 'DT', 'ref', 1)['net'], $this->ligne($json, 'ZH')['montant']);
        $this->assertNotContains('Mouvements non ventilés (écart de construction)', array_map(fn ($l) => $l['valeurs']['libelle'], $json['data']['tableaux'][0]['lignes']));
    }

    // ------------------------------------------------------------------
    // Grands livres
    // ------------------------------------------------------------------

    public function test_le_grand_livre_donne_le_solde_progressif(): void
    {
        $this->anneeDeDemo();
        $json = $this->rapport('grand-livre', ['compte' => '52']);
        $lignes = $json['data']['tableaux'][0]['lignes'];

        $this->assertSame('titre', $lignes[0]['type']);
        $this->assertSame('52110000 · BANQUE', $lignes[0]['valeurs']['libelle']);
        $this->assertSame(2000000, $lignes[1]['valeurs']['solde']);
        $soldes = array_map(fn ($l) => $l['valeurs']['solde'], array_slice($lignes, 2, 7));
        $this->assertSame([1990000, 2005000, 3005000, 2705000, 2655000, 2055000, 1755000], $soldes);
        $total = $lignes[9]['valeurs'];
        $this->assertSame(['Total 52110000', 1015000, 1260000, 1755000], [$total['libelle'], $total['debit'], $total['credit'], $total['solde']]);
        $this->assertSame('total', end($lignes)['type']);
        $this->assertSame(['page' => 1, 'pages' => 1, 'lignes_page' => 7, 'total_lignes' => 7], $json['data']['pagination']);
        $this->assertSame('OD', $lignes[2]['valeurs']['journal']);
    }

    public function test_le_grand_livre_d_un_mois_part_du_solde_precedent(): void
    {
        $this->anneeDeDemo();
        // Mai : ouverture 3 005 000 (fin avril), puis −300 000 et −50 000.
        $json = $this->rapport('grand-livre', ['compte' => '52', 'month' => 5]);
        $lignes = $json['data']['tableaux'][0]['lignes'];
        $this->assertSame(3005000, $lignes[1]['valeurs']['solde']);
        $this->assertSame(2655000, $lignes[3]['valeurs']['solde']);
        $this->assertSame('2026-05-01', $json['data']['periode']['debut']);

        // Un compte de charges repart de zéro à l'exercice, mais garde les mois précédents.
        $charges = $this->rapport('grand-livre', ['compte' => '66', 'month' => 4]);
        $this->assertSame(300000, $charges['data']['tableaux'][0]['lignes'][1]['valeurs']['solde']);
    }

    public function test_le_grand_livre_se_pagine_sans_couper_les_comptes(): void
    {
        $this->anneeDeDemo();
        // 1 200 encaissements de caisse : caisse et ventes dépassent chacune une page.
        $lignes = [];
        $caisse = $this->compte('57110000');
        $ventes = $this->compte('70110000');
        for ($i = 1; $i <= 1200; $i++) {
            foreach ([[$caisse, 1000, 0], [$ventes, 0, 1000]] as [$compte, $d, $c]) {
                $lignes[] = [
                    'company_id' => $this->company->id, 'code_journal_id' => $this->journal->id, 'user_id' => $this->user->id,
                    'exercices_comptables_id' => $this->ex2026->id, 'date' => '2026-10-' . str_pad((string) (1 + $i % 28), 2, '0', STR_PAD_LEFT),
                    'n_saisie' => 'VOL-' . $i, 'description_operation' => 'Vente comptoir', 'plan_comptable_id' => $compte,
                    'plan_analytique' => 0, 'debit' => $d, 'credit' => $c, 'statut' => 'approved', 'is_ran' => false,
                    'created_at' => now(), 'updated_at' => now(),
                ];
            }
        }
        foreach (array_chunk($lignes, 400) as $paquet) {
            DB::table('ecriture_comptables')->insert($paquet);
        }

        $premiere = $this->rapport('grand-livre');
        $pages = $premiere['data']['pagination']['pages'];
        $this->assertGreaterThan(2, $pages);

        $toutes = [];
        $nbEcritures = 0;
        for ($p = 1; $p <= $pages; $p++) {
            $json = $p === 1 ? $premiere : $this->rapport('grand-livre', ['page' => $p]);
            $this->assertLessThanOrEqual(GrandsLivres::LIMITE, $json['data']['pagination']['lignes_page']);
            $this->assertSame($premiere['data']['tableaux'][0]['colonnes'], $json['data']['tableaux'][0]['colonnes']);
            $nbEcritures += $json['data']['pagination']['lignes_page'];
            $toutes = array_merge($toutes, $json['data']['tableaux'][0]['lignes']);
        }
        $this->assertSame($premiere['data']['pagination']['total_lignes'], $nbEcritures);
        $this->rapport('grand-livre', ['page' => $pages + 1], 404);

        // Chaque reprise (« Report ») part du dernier solde de la page précédente.
        $dernierSolde = null;
        foreach ($toutes as $l) {
            if (($l['valeurs']['libelle'] ?? null) === 'Report') {
                $this->assertSame($dernierSolde, $l['valeurs']['solde']);
            }
            if ($l['type'] === 'ligne') {
                $dernierSolde = $l['valeurs']['solde'];
            }
        }
        // Caisse : 145 000 + 1 200 000.
        $totalCaisse = array_values(array_filter($toutes, fn ($l) => ($l['valeurs']['libelle'] ?? '') === 'Total 57110000'));
        $this->assertSame(1345000, $totalCaisse[0]['valeurs']['solde']);
        // Un compte qui tient dans une page n'est jamais coupé.
        $titresBanque = array_filter($toutes, fn ($l) => $l['type'] === 'titre' && str_starts_with($l['valeurs']['libelle'], '52110000'));
        $this->assertCount(1, $titresBanque);
        $this->assertSame('total', end($toutes)['type']);
    }

    public function test_le_grand_livre_des_tiers(): void
    {
        $this->anneeDeDemo();
        $json = $this->rapport('grand-livre-tiers', ['type_tiers' => 'clients']);
        $lignes = $json['data']['tableaux'][0]['lignes'];

        $this->assertSame('titre', $lignes[0]['type']);
        $this->assertStringContainsString('CLIENT ALPHA', $lignes[0]['valeurs']['libelle']);
        $this->assertSame(500000, $lignes[1]['valeurs']['solde']);
        $this->assertSame([1680000, 680000], [$lignes[2]['valeurs']['solde'], $lignes[3]['valeurs']['solde']]);
        $this->assertSame(680000, $lignes[4]['valeurs']['solde']);
        $this->assertCount(1, array_filter($lignes, fn ($l) => $l['type'] === 'titre'));

        $fournisseurs = $this->rapport('grand-livre-tiers', ['type_tiers' => 'fournisseurs']);
        $this->assertSame(-172000, $this->ligneTotal($fournisseurs)['solde']);
    }

    private function ligneTotal(array $json): array
    {
        $lignes = $json['data']['tableaux'][0]['lignes'];

        return end($lignes)['valeurs'];
    }
}

