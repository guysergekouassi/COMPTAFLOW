<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\DashboardApiController;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Les indicateurs que ComptaFlow envoie au FlowHub (GET /api/dashboard/kpis).
 *
 * Écritures de démonstration à montants ronds : chaque attendu se recalcule
 * à la main dans le commentaire du test.
 */
class HubDashboardKpisTest extends TestCase
{
    use DatabaseTransactions;

    private const JETON = 'jeton-hub-de-test-0123456789abcdef';

    private Company $company;
    private User $user;
    private CodeJournal $journal;
    private int $numero = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        Carbon::setTestNow('2026-11-23 10:00:00');
        // Les deux clés : celle du filtre corrigé (config/flowhub.php) et celle
        // de l'ancien, pour que l'épreuve passe avant comme après le correctif du jeton.
        config(['flowhub.shared_token' => self::JETON, 'services.flowhub.shared_token' => self::JETON]);

        $this->company = Company::create([
            'company_name' => 'Demo Hub SARL',
            'activity' => 'Test',
            'juridique_form' => 'SARL',
            'email_adresse' => 'demo-hub@test.ci',
            'account_digits' => 8,
        ]);
        $this->user = User::factory()->create(['company_id' => $this->company->id]);
        // Les modèles tracent l'auteur et la société : on saisit comme un comptable connecté.
        $this->actingAs($this->user);
        session(['current_company_id' => $this->company->id]);

        $this->journal = CodeJournal::create([
            'company_id' => $this->company->id,
            'user_id' => $this->user->id,
            'code_journal' => 'OD',
            'intitule' => 'Opérations diverses',
            'traitement_analytique' => 0,
        ]);

        foreach ([
            '10110000' => 'CAPITAL', '13010000' => 'RESULTAT BENEFICE', '28110000' => 'AMORTISSEMENTS',
            '31110000' => 'STOCKS', '40110000' => 'FOURNISSEURS', '41110000' => 'CLIENTS',
            '42210000' => 'REMUNERATIONS DUES', '43110000' => 'CNPS', '44100000' => 'ETAT IMPOT SUR BENEFICES',
            '44310000' => 'TVA FACTUREE', '44510000' => 'TVA RECUPERABLE', '44710000' => 'IMPOTS RETENUS A LA SOURCE',
            '52110000' => 'BANQUE', '57110000' => 'CAISSE', '60110000' => 'ACHATS',
            '60310000' => 'VARIATION DES STOCKS', '66110000' => 'SALAIRES', '67110000' => 'INTERETS',
            '68110000' => 'DOTATIONS', '70110000' => 'VENTES', '83110000' => 'CHARGES HAO',
            '84110000' => 'PRODUITS HAO', '89110000' => 'IMPOT SUR LE RESULTAT',
        ] as $numero => $intitule) {
            PlanComptable::create([
                'company_id' => $this->company->id,
                'user_id' => $this->user->id,
                'numero_de_compte' => $numero,
                'intitule' => $intitule,
            ]);
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ------------------------------------------------------------------
    // Outils
    // ------------------------------------------------------------------

    private function exercice(int $annee, bool $cloture = false): ExerciceComptable
    {
        return ExerciceComptable::create([
            'company_id' => $this->company->id,
            'user_id' => $this->user->id,
            'intitule' => "EXERCICE $annee",
            'date_debut' => "$annee-01-01",
            'date_fin' => "$annee-12-31",
            'is_active' => !$cloture,
            'cloturer' => $cloture ? 1 : 0,
        ]);
    }

    /**
     * @param  array<int, array{0:string,1:float,2:float}>  $lignes  [compte, débit, crédit]
     */
    private function piece(ExerciceComptable $exercice, string $date, array $lignes, string $statut = 'approved', bool $ran = false): void
    {
        $numero = 'ECR-' . str_pad((string) ++$this->numero, 6, '0', STR_PAD_LEFT);
        foreach ($lignes as [$compte, $debit, $credit]) {
            EcritureComptable::create([
                'company_id' => $this->company->id,
                'code_journal_id' => $this->journal->id,
                'user_id' => $this->user->id,
                'exercices_comptables_id' => $exercice->id,
                'date' => $date,
                'n_saisie' => $numero,
                'description_operation' => 'Démo',
                'plan_comptable_id' => PlanComptable::where('company_id', $this->company->id)
                    ->where('numero_de_compte', $compte)->firstOrFail()->id,
                'debit' => $debit,
                'credit' => $credit,
                'statut' => $statut,
                'is_ran' => $ran,
            ]);
        }
    }

    private function kpis(array $query = []): array
    {
        $reponse = $this->withHeaders(['X-Hub-Token' => self::JETON, 'Accept' => 'application/json'])
            ->getJson('/api/dashboard/kpis?' . http_build_query(['company_id' => $this->company->id] + $query));
        $reponse->assertOk();

        return $reponse->json();
    }

    private function avertissementContient(array $json, string $morceau): bool
    {
        foreach ($json['data']['avertissements'] as $a) {
            if (str_contains($a, $morceau)) {
                return true;
            }
        }

        return false;
    }

    /** Une année complète d'écritures, montants ronds. */
    private function anneeDeDemo(ExerciceComptable $ex): void
    {
        // Vente 1 000 000 HT + TVA 180 000.
        $this->piece($ex, '2026-03-10', [['41110000', 1180000, 0], ['70110000', 0, 1000000], ['44310000', 0, 180000]]);
        // Achat 400 000 HT + TVA 72 000.
        $this->piece($ex, '2026-03-12', [['60110000', 400000, 0], ['44510000', 72000, 0], ['40110000', 0, 472000]]);
        // Paie : brut 300 000 = net dû 250 000 + CNPS 30 000 + impôts retenus 20 000.
        $this->piece($ex, '2026-03-31', [['66110000', 300000, 0], ['42210000', 0, 250000], ['43110000', 0, 30000], ['44710000', 0, 20000]]);
        // Frais financiers payés par banque.
        $this->piece($ex, '2026-04-05', [['67110000', 10000, 0], ['52110000', 0, 10000]]);
        // Charge HAO payée en caisse ; produit HAO encaissé en banque.
        $this->piece($ex, '2026-04-10', [['83110000', 5000, 0], ['57110000', 0, 5000]]);
        $this->piece($ex, '2026-04-11', [['52110000', 15000, 0], ['84110000', 0, 15000]]);
        // Encaissement client.
        $this->piece($ex, '2026-04-15', [['52110000', 1000000, 0], ['41110000', 0, 1000000]]);
        // Règlement fournisseur.
        $this->piece($ex, '2026-05-02', [['40110000', 300000, 0], ['52110000', 0, 300000]]);
        // Versement de la caisse à la banque : virement interne, pas un flux.
        $this->piece($ex, '2026-05-03', [['52110000', 100000, 0], ['57110000', 0, 100000]]);
        // Dotation et impôt sur le résultat.
        $this->piece($ex, '2026-06-30', [['68110000', 50000, 0], ['28110000', 0, 50000]]);
        $this->piece($ex, '2026-06-30', [['89110000', 20000, 0], ['44100000', 0, 20000]]);
        // Vente comptant en attente de validation : comptée, et signalée.
        $this->piece($ex, '2026-05-20', [['57110000', 50000, 0], ['70110000', 0, 50000]], 'pending');
        // Vente rejetée : exclue.
        $this->piece($ex, '2026-05-21', [['41110000', 999999, 0], ['70110000', 0, 999999]], 'rejected');
    }

    // ------------------------------------------------------------------
    // a. Résultat et charges selon le SYSCOHADA
    // ------------------------------------------------------------------

    public function test_le_resultat_suit_le_syscohada(): void
    {
        $this->anneeDeDemo($this->exercice(2026));
        $d = $this->kpis()['data'];

        // Produits : 1 000 000 + 50 000 (en attente) ; la vente rejetée est exclue.
        $this->assertEqualsWithDelta(1050000, $d['revenus'], 0.01);
        $this->assertEqualsWithDelta(1050000, $d['chiffre_affaires'], 0.01);
        // Charges : 400 000 + 300 000 (66) + 10 000 (67) + 50 000 (68), toute la classe 6.
        $this->assertEqualsWithDelta(760000, $d['depenses'], 0.01);
        $this->assertEqualsWithDelta(290000, $d['resultat_activites_ordinaires'], 0.01);
        // HAO : 15 000 − 5 000 ; impôt 20 000 → net 290 000 + 10 000 − 20 000.
        $this->assertEqualsWithDelta(10000, $d['resultat_hao'], 0.01);
        $this->assertEqualsWithDelta(20000, $d['impot_sur_resultat'], 0.01);
        $this->assertEqualsWithDelta(280000, $d['resultat_net'], 0.01);

        $parts = array_combine($d['chart_charges']['labels'], $d['chart_charges']['data']);
        $this->assertSame(300000.0, (float) $parts['Charges de personnel (66)']);
        $this->assertSame(10000.0, (float) $parts['Frais financiers (67)']);
        $this->assertSame(50000.0, (float) $parts['Dotations aux amortissements (68)']);
        $this->assertSame(400000.0, (float) $parts['Achats et variations de stocks (60)']);
        $this->assertArrayNotHasKey('Personnel (64)', $parts);
        $this->assertArrayNotHasKey('Impôts (63)', $parts);
    }

    // ------------------------------------------------------------------
    // c. TVA et dettes sociales ; tiers ; trésorerie
    // ------------------------------------------------------------------

    public function test_tva_dettes_sociales_tiers_et_tresorerie(): void
    {
        $this->anneeDeDemo($this->exercice(2026));
        $d = $this->kpis()['data'];

        // TVA : 180 000 collectée − 72 000 récupérable.
        $this->assertEqualsWithDelta(108000, $d['tva_a_declarer'], 0.01);
        $this->assertEqualsWithDelta(108000, $d['fiscalite']['tva_a_declarer'], 0.01);
        $this->assertEqualsWithDelta(0, $d['fiscalite']['credit_de_tva'], 0.01);
        $this->assertEqualsWithDelta(180000, $d['fiscalite']['tva_collectee_brute'], 0.01);
        $this->assertEqualsWithDelta(72000, $d['fiscalite']['tva_deductible_brute'], 0.01);

        $this->assertEqualsWithDelta(30000, $d['provisions_sociales'], 0.01);
        $this->assertEqualsWithDelta(30000, $d['dettes_sociales']['cnps'], 0.01);
        $this->assertEqualsWithDelta(20000, $d['dettes_sociales']['impots_retenus_salaires'], 0.01);
        $this->assertEqualsWithDelta(250000, $d['dettes_sociales']['remunerations_dues'], 0.01);

        // Clients 1 180 000 − 1 000 000 ; fournisseurs 472 000 − 300 000.
        $this->assertEqualsWithDelta(180000, $d['creances_clients'], 0.01);
        $this->assertEqualsWithDelta(172000, $d['dettes_fournisseurs'], 0.01);

        // Banque : 15 000 + 1 000 000 + 100 000 − 10 000 − 300 000 ; caisse : 50 000 − 5 000 − 100 000.
        $this->assertEqualsWithDelta(805000, $d['solde_banque'], 0.01);
        $this->assertEqualsWithDelta(-55000, $d['solde_caisse'], 0.01);
        $this->assertEqualsWithDelta(750000, $d['tresorerie_nette'], 0.01);

        $this->assertTrue($this->avertissementContient(['data' => $d], "2 ligne(s) d'écriture en attente"));
    }

    // ------------------------------------------------------------------
    // b. Flux de trésorerie : les mois de l'exercice, hors virements internes
    // ------------------------------------------------------------------

    public function test_les_flux_couvrent_les_mois_de_l_exercice(): void
    {
        $ex = $this->exercice(2026);
        $this->anneeDeDemo($ex);
        $json = $this->kpis();
        $flux = $json['data']['chart_flux'];

        // Exercice en cours au 23/11/2026 : de janvier à novembre.
        $this->assertSame(['Jan 26', 'Fév 26', 'Mar 26', 'Avr 26', 'Mai 26', 'Juin 26', 'Juil 26', 'Aoû 26', 'Sep 26', 'Oct 26', 'Nov 26'], $flux['labels']);
        $mois = array_combine($flux['labels'], array_map(null, $flux['encaissements'], $flux['decaissements']));

        // Avril : 15 000 + 1 000 000 encaissés ; 10 000 + 5 000 décaissés.
        $this->assertEquals([1015.0, 15.0], $mois['Avr 26']);
        // Mai : 50 000 encaissés en caisse ; 300 000 versés au fournisseur ; le virement caisse → banque ne compte pas.
        $this->assertEquals([50.0, 300.0], $mois['Mai 26']);
        $this->assertEquals([0.0, 0.0], $mois['Mar 26']);
        $this->assertSame('tft', $json['meta']['methode_flux']);
    }

    public function test_le_calcul_simplifie_donne_les_memes_flux(): void
    {
        $ex = $this->exercice(2026);
        $this->anneeDeDemo($ex);
        $exercice = \DB::table('exercices_comptables')->where('id', $ex->id)->first();

        $methode = new \ReflectionMethod(DashboardApiController::class, 'fluxMensuels');
        $methode->setAccessible(true);
        $controleur = new DashboardApiController();

        [$tft] = $methode->invoke($controleur, $this->company->id, $exercice, '2026-01-01', '2026-12-31', true);
        [$simple, $nom] = $methode->invoke($controleur, $this->company->id, $exercice, '2026-01-01', '2026-12-31', false);

        $this->assertSame('simplifiee', $nom);
        $this->assertEquals($tft, $simple);
    }

    public function test_un_exercice_passe_montre_ses_propres_mois(): void
    {
        $passe = $this->exercice(2025, true);
        $this->exercice(2026);
        $this->piece($passe, '2025-06-01', [['52110000', 200000, 0], ['10110000', 0, 200000]]);

        $flux = $this->kpis(['exercice_id' => $passe->id])['data']['chart_flux'];

        $this->assertCount(12, $flux['labels']);
        $this->assertSame('Jan 25', $flux['labels'][0]);
        $this->assertSame('Déc 25', $flux['labels'][11]);
        $this->assertEquals(200.0, $flux['encaissements'][5]);
    }

    public function test_un_exercice_introuvable_est_signale(): void
    {
        $ex = $this->exercice(2026);
        $json = $this->kpis(['exercice_id' => 999999]);

        $this->assertSame($ex->id, $json['data']['exercice_id']);
        $this->assertTrue($this->avertissementContient($json, 'introuvable'));
    }

    // ------------------------------------------------------------------
    // d. Soldes de bilan et report à nouveau
    // ------------------------------------------------------------------

    private function exercice2025AvecUneVenteNonEncaissee(): ExerciceComptable
    {
        $passe = $this->exercice(2025, true);
        $this->piece($passe, '2025-01-02', [['52110000', 200000, 0], ['10110000', 0, 200000]]);
        $this->piece($passe, '2025-06-01', [['41110000', 500000, 0], ['70110000', 0, 500000]]);

        return $passe;
    }

    public function test_le_report_a_nouveau_n_est_pas_compte_deux_fois(): void
    {
        $this->exercice2025AvecUneVenteNonEncaissee();
        $courant = $this->exercice(2026);
        // Report à nouveau issu de la clôture 2025.
        $this->piece($courant, '2026-01-01', [
            ['52110000', 200000, 0], ['41110000', 500000, 0],
            ['10110000', 0, 200000], ['13010000', 0, 500000],
        ], 'approved', true);
        $this->piece($courant, '2026-02-01', [['41110000', 300000, 0], ['70110000', 0, 300000]]);

        $json = $this->kpis();
        $d = $json['data'];

        // 500 000 reportés + 300 000 de 2026 ; l'ancien calcul donnait 1 300 000.
        $this->assertEqualsWithDelta(800000, $d['creances_clients'], 0.01);
        // 200 000 reportés ; l'ancien calcul donnait 400 000.
        $this->assertEqualsWithDelta(200000, $d['solde_banque'], 0.01);
        $this->assertEqualsWithDelta(300000, $d['revenus'], 0.01);
        $this->assertSame([$courant->id], $json['meta']['exercices_bilan']);
        $this->assertFalse($this->avertissementContient($json, 'report à nouveau'));
        // Le report n'est pas un encaissement de janvier.
        $this->assertEquals(0.0, $d['chart_flux']['encaissements'][0]);
    }

    public function test_sans_report_les_exercices_precedents_sont_cumules_et_signales(): void
    {
        $passe = $this->exercice2025AvecUneVenteNonEncaissee();
        $courant = $this->exercice(2026);
        $this->piece($courant, '2026-02-01', [['41110000', 300000, 0], ['70110000', 0, 300000]]);

        $json = $this->kpis();

        $this->assertEqualsWithDelta(800000, $json['data']['creances_clients'], 0.01);
        $this->assertEqualsWithDelta(200000, $json['data']['solde_banque'], 0.01);
        $this->assertSame([$courant->id, $passe->id], $json['meta']['exercices_bilan']);
        $this->assertTrue($this->avertissementContient($json, 'Pas de report à nouveau'));
        // Créances (800 000) supérieures aux produits de l'exercice (300 000).
        $this->assertTrue($this->avertissementContient($json, 'supérieures aux produits'));
    }

    // ------------------------------------------------------------------
    // e. Signe des charges, et autres signaux
    // ------------------------------------------------------------------

    public function test_des_charges_crediteures_restent_negatives_et_sont_signalees(): void
    {
        $ex = $this->exercice(2026);
        // Stock final supérieur au stock initial : 603 au crédit, sans achat.
        $this->piece($ex, '2026-03-01', [['31110000', 1000, 0], ['60310000', 0, 1000]]);
        $this->piece($ex, '2026-03-02', [['57110000', 12000, 0], ['70110000', 0, 12000]]);

        $json = $this->kpis();

        $this->assertEqualsWithDelta(-1000, $json['data']['depenses'], 0.01);
        $this->assertTrue($this->avertissementContient($json, 'charges créditeur'));
        $this->assertTrue($this->avertissementContient($json, 'Aucune TVA collectée'));
    }

    public function test_des_charges_identiques_a_l_exercice_precedent_sont_signalees(): void
    {
        $passe = $this->exercice(2025, true);
        $courant = $this->exercice(2026);
        $this->piece($passe, '2025-04-01', [['60110000', 123456, 0], ['40110000', 0, 123456]]);
        $this->piece($courant, '2026-04-01', [['60110000', 123456, 0], ['40110000', 0, 123456]]);

        $this->assertTrue($this->avertissementContient($this->kpis(), 'identiques'));
    }

    public function test_les_avertissements_sont_toujours_presents_et_les_cles_historiques_aussi(): void
    {
        $this->exercice(2026);
        $d = $this->kpis()['data'];

        $this->assertIsArray($d['avertissements']);
        foreach (['company_name', 'exercice', 'periode', 'solde_banque', 'solde_caisse', 'revenus', 'depenses',
                  'creances_clients', 'dettes_fournisseurs', 'tva_a_declarer', 'provisions_sociales',
                  'chart_flux', 'chart_charges'] as $cle) {
            $this->assertArrayHasKey($cle, $d);
        }
        $this->assertCount(4, $d['chart_charges']['data']);
    }

    public function test_la_liste_des_exercices_dit_lesquels_sont_clotures(): void
    {
        $this->exercice(2025, true);
        $this->exercice(2026);

        $data = $this->withHeaders(['X-Hub-Token' => self::JETON])
            ->getJson('/api/dashboard/exercices?company_id=' . $this->company->id)
            ->assertOk()->json('data');

        $this->assertSame('EXERCICE 2026', $data[0]['name']);
        $this->assertSame('2026-01-01', $data[0]['date_debut']);
        $this->assertFalse($data[0]['cloture']);
        $this->assertTrue($data[1]['cloture']);
    }

    public function test_sans_jeton_l_acces_est_refuse(): void
    {
        $this->getJson('/api/dashboard/kpis?company_id=' . $this->company->id)->assertStatus(401);
    }
}
