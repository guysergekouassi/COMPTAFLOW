<?php

namespace Tests\Feature;

use App\Models\ArchivedRecord;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\ImportStaging;
use App\Models\PlanComptable;
use App\Models\PlanTiers;
use App\Models\User;
use App\Services\Import\AnnulationImport;
use App\Services\Import\Sage\ImportDossierSage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Le dossier Sage (.mae) déposé en une fois, puis déposé de nouveau.
 *
 * Les dépôts viennent de tests/js/fabrique-fixture.mjs : un négoce INVENTÉ,
 * passé par le vrai lecteur du navigateur. Le second dépôt renomme un compte et
 * un tiers, corrige une pièce et une ventilation, supprime une pièce et en
 * ajoute une.
 */
class ImportDossierSageTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $entreprise;
    private ExerciceComptable $exercice2026;
    private array $depots;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->depots = json_decode(file_get_contents(base_path('tests/Fixtures/sage/depots-fictifs.json')), true);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->entreprise = Company::create([
            'company_name' => 'Négoce Fictif du Lac SARL', 'activity' => 'Test', 'juridique_form' => 'SARL', 'email_adresse' => 'lac@test.ci',
            'user_id' => $this->admin->id, 'account_digits' => 8, 'tier_digits' => 8, 'journal_code_digits' => 4,
        ]);
        $this->admin->update(['company_id' => $this->entreprise->id]);
        $this->exercice2026 = ExerciceComptable::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
    }

    private function appeler(string $chemin, array $corps)
    {
        return $this->actingAs($this->admin)->withSession(['current_company_id' => $this->entreprise->id])
            ->postJson('/admin/import/dossier-sage/' . $chemin, $corps);
    }

    private function ouvrir(array $d): int
    {
        return $this->appeler('ouvrir', ['nom' => $d['nom'], 'fichier' => 'fictif.mae', 'entreprise_id' => $this->entreprise->id, 'exercices' => $d['exercices']])
            ->assertOk()->json('import');
    }

    private function referentiel(int $import, array $d): array
    {
        $bilans = [];
        foreach (['comptes', 'tiers', 'journaux', 'sections'] as $nature) {
            $bilans[$nature] = $this->appeler("$import/$nature", ['lignes' => $d[$nature]])->assertOk()->json();
        }

        return $bilans;
    }

    /** Tout le parcours de l'écran. */
    private function deposer(string $lequel, bool $retirer = true): array
    {
        $d = $this->depots[$lequel];
        $etat = $this->appeler('etat', ['nom' => $d['nom'], 'exercices' => $d['exercices']])->assertOk()->json();
        $presentes = [];
        foreach ($d['pieces'] as [$x, $lignes]) {
            foreach ($lignes as $l) {
                $presentes[$x][$l[0]] = true;
            }
        }
        $disparues = [];
        foreach ($etat['exercices'] as $x => $e) {
            $disparues[$x] = array_values(array_diff(array_map('strval', array_keys($e['connues'])), array_map('strval', array_keys($presentes[$x] ?? []))));
        }
        $import = $this->ouvrir($d);
        $referentiel = $this->referentiel($import, $d);
        $lots = [];
        foreach (array_chunk($d['pieces'], 3) as $pieces) {
            $lots[] = $this->appeler("$import/ecritures", ['pieces' => $pieces])->assertOk()->json();
        }

        return ['import' => $import, 'etat' => $etat, 'lots' => $lots, 'disparues' => $disparues] + $this->appeler("$import/terminer", [
            'disparues' => $disparues, 'retirer' => $retirer, 'totaux' => $d['totaux'], 'remarques' => [], 'referentiel' => $referentiel,
        ])->assertOk()->json();
    }

    private function ecritures()
    {
        return EcritureComptable::withoutGlobalScopes()->where('company_id', $this->entreprise->id);
    }

    private function ecriture(string $no): EcritureComptable
    {
        return $this->ecritures()->where('cle_sage', 'like', "%|$no")->firstOrFail();
    }

    private function solde(): string
    {
        return number_format((float) $this->ecritures()->sum('debit') - (float) $this->ecritures()->sum('credit'), 2, '.', '');
    }

    public function test_un_seul_depot_importe_tout_le_dossier(): void
    {
        $r = $this->deposer('un');

        $this->assertTrue($r['etat']['nom_proche']);
        $this->assertSame(['a_creer', 'ouvert'], array_column($r['etat']['exercices'], 'statut'));
        $this->assertSame([], $r['errors']);
        $this->assertSame(0, $r['sage']['nb_ecarts'], json_encode($r['sage']['ecarts']));
        $this->assertSame(17, $this->ecritures()->count());
        $this->assertSame('0.00', $this->solde());

        $e2025 = ExerciceComptable::withoutGlobalScopes()->where('company_id', $this->entreprise->id)->where('intitule', 'EXERCICE 2025')->firstOrFail();
        $this->assertTrue($this->exercice2026->refresh()->is_active, "L'année par défaut ne change pas.");
        $this->assertSame(13, $this->ecritures()->where('exercices_comptables_id', $e2025->id)->count());

        // Numéros au format du dossier, code Sage conservé.
        $this->assertSame('60100000', PlanComptable::where('company_id', $this->entreprise->id)->where('numero_original', '601000')->value('numero_de_compte'));
        $this->assertFalse(PlanComptable::where('company_id', $this->entreprise->id)->where('numero_original', '40')->exists(), 'Un compte de total ne se reprend pas.');
        $fournisseur = PlanTiers::where('company_id', $this->entreprise->id)->where('numero_original', '401001')->firstOrFail();
        $this->assertSame(['40100100', 'Fournisseur', 'GROSSISTE EXEMPLE'], [$fournisseur->numero_de_tiers, $fournisseur->type_de_tiers, $fournisseur->intitule]);
        $this->assertSame('401000', $fournisseur->compte->numero_original);
        $this->assertSame('41000001', PlanTiers::where('company_id', $this->entreprise->id)->where('numero_original', 'CLAWA')->value('numero_de_tiers'));
        $journaux = CodeJournal::where('company_id', $this->entreprise->id)->get()->keyBy('numero_original');
        $this->assertSame(['BQ01', 'Trésorerie', 'Banque', '521000'], [$journaux['BQE-01']->code_journal, $journaux['BQE-01']->type, $journaux['BQE-01']->poste_tresorerie, $journaux['BQE-01']->account->numero_original]);
        $this->assertSame(['BQ02', 'Caisse'], [$journaux['BQE-02']->code_journal, $journaux['BQE-02']->poste_tresorerie]);
        $this->assertSame('REPORT A NOUVEAU', $journaux['RAN']->type);

        // Une pièce = un numéro de saisie ; montants et avoirs au centime.
        $this->assertSame($this->ecriture('n1')->n_saisie, $this->ecriture('n3')->n_saisie);
        $this->assertNotSame($this->ecriture('n1')->n_saisie, $this->ecriture('n4')->n_saisie);
        $this->assertSame($this->ecriture('n8')->n_saisie, $this->ecriture('n9')->n_saisie);
        $this->assertEquals('118000.30', number_format((float) $this->ecriture('n3')->credit, 2, '.', ''));
        $this->assertEquals(-50000, (float) $this->ecriture('n6')->debit);
        $this->assertTrue((bool) $this->ecriture('n14')->is_ran);
        $this->assertFalse((bool) $this->ecriture('n16')->is_ran);
        $this->assertNotNull($this->ecriture('n16')->journaux_saisis_id);

        // Analytique.
        $this->assertSame(4, DB::table('ventilations_analytiques')->whereIn('ecriture_id', $this->ecritures()->pluck('id'))->count());
        $this->assertEqualsCanonicalizing([60000.25, 40000.0, 100000.25], $this->ecriture('n1')->ventilations->map(fn ($v) => (float) $v->montant)->all());

        $this->get(route('admin.import.report.view', $r['import']))->assertOk();
        $this->get(route('admin.import.hub'))->assertOk()->assertSee('Dossier Sage');
    }

    public function test_deposer_le_meme_dossier_ne_double_rien(): void
    {
        $this->deposer('un');
        $avant = $this->ecritures()->orderBy('id')->get(['id', 'n_saisie', 'cle_sage'])->toArray();
        $r = $this->deposer('un');

        $this->assertSame($avant, $this->ecritures()->orderBy('id')->get(['id', 'n_saisie', 'cle_sage'])->toArray());
        $this->assertSame(17, array_sum(array_column($r['lots'], 'identiques')));
        $this->assertSame(0, array_sum(array_column($r['lots'], 'creees')));
        $this->assertSame([0, 8], [$r['sage']['referentiel']['comptes']['crees'], $r['sage']['referentiel']['comptes']['existants']]);
        $this->assertSame([0, 3], [$r['sage']['referentiel']['tiers']['crees'], $r['sage']['referentiel']['tiers']['existants']]);
        $this->assertSame([0, 6], [$r['sage']['referentiel']['journaux']['crees'], $r['sage']['referentiel']['journaux']['existants']]);
        $this->assertSame([0, 3], [$r['sage']['referentiel']['sections']['crees'], $r['sage']['referentiel']['sections']['existants']]);
        $this->assertSame(0, $r['processed_g']);
    }

    public function test_un_nouveau_depot_met_a_jour_sans_toucher_au_travail_fait_dans_comptaflow(): void
    {
        $premier = $this->deposer('un');
        $poste = DB::table('compte_tresoreries')->first()?->id;
        // Complété dans ComptaFlow : un flux sur la pièce corrigée, un libellé sur une pièce inchangée.
        $this->ecritures()->whereKey($this->ecriture('n4')->id)->toBase()->update(['type_flux' => 'encaissement', 'poste_tresorerie_id' => $poste]);
        $this->ecritures()->whereKey($this->ecriture('n8')->id)->toBase()->update(['description_operation' => 'RETOUCHÉ ICI']);
        PlanTiers::where('company_id', $this->entreprise->id)->where('numero_original', '401001')->toBase()->update(['intitule' => 'NOM CORRIGÉ ICI']);
        $numero = $this->ecriture('n4')->n_saisie;

        $r = $this->deposer('deux');

        $this->assertSame([['n10', 'n11'], []], $r['disparues']);
        $this->assertSame([2, 3, 2], [$r['sage']['compte']['creees'], $r['sage']['compte']['modifiees'], $r['sage']['retirees']]);
        $this->assertSame(0, $r['sage']['nb_ecarts'], json_encode($r['sage']['ecarts']));
        $this->assertSame('0.00', $this->solde());
        $this->assertEquals(260000, (float) $this->ecriture('n4')->debit);
        $this->assertSame([$numero, 'encaissement'], [$this->ecriture('n4')->n_saisie, $this->ecriture('n4')->type_flux]);
        $this->assertSame('RETOUCHÉ ICI', $this->ecriture('n8')->description_operation);
        $this->assertSame([100000.25], $this->ecriture('n1')->ventilations->map(fn ($v) => (float) $v->montant)->all());
        $this->assertSame('ACHATS DE MARCHANDISES', PlanComptable::where('company_id', $this->entreprise->id)->where('numero_original', '601000')->value('intitule'));
        $this->assertSame('AWA MODÈLE ET FILS', PlanTiers::where('company_id', $this->entreprise->id)->where('numero_original', 'CLAWA')->value('intitule'));
        $this->assertSame('NOM CORRIGÉ ICI', PlanTiers::where('company_id', $this->entreprise->id)->where('numero_original', '401001')->value('intitule'), "Inchangé dans Sage : la correction d'ici reste.");

        // Les écritures retirées sont archivées, et le compte du premier import suit.
        $this->assertSame(2, ArchivedRecord::where('company_id', $this->entreprise->id)->where('model_type', EcritureComptable::class)->count());
        $this->assertSame(15, AnnulationImport::annonce(ImportStaging::find($premier['import'])));
    }

    public function test_garder_les_ecritures_supprimees_dans_sage(): void
    {
        $this->deposer('un');
        $r = $this->deposer('deux', false);

        $this->assertSame(19, $this->ecritures()->count());
        $this->assertSame([0, 2], [$r['sage']['retirees'], $r['sage']['restantes']]);
        $this->assertGreaterThan(0, $r['sage']['nb_ecarts'], 'La différence avec Sage est montrée.');
        $this->assertStringContainsString('restées dans ComptaFlow', $r['warnings'][0]);
    }

    public function test_une_piece_lettree_ne_se_retire_pas(): void
    {
        $this->deposer('un');
        $lettrage = DB::table('lettrages')->insertGetId(array_filter([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'code' => 'A', 'date_lettrage' => '2025-07-01', 'created_at' => now(), 'updated_at' => now(),
        ], fn ($v, $k) => \Illuminate\Support\Facades\Schema::hasColumn('lettrages', $k), ARRAY_FILTER_USE_BOTH));
        $this->ecritures()->whereKey($this->ecriture('n10')->id)->toBase()->update(['lettrage_id' => $lettrage]);
        $r = $this->deposer('deux');

        $this->assertSame([0, 2], [$r['sage']['retirees'], $r['sage']['gardees']]);
        $this->assertSame(19, $this->ecritures()->count());
        $this->assertSame('0.00', $this->solde());
    }

    public function test_ce_qui_a_deja_ete_importe_fichier_par_fichier_est_reconnu(): void
    {
        // Les comptes, le journal et la pièce FA9 sont déjà là, venus de l'ancien import.
        $compte = fn ($numero, $origine) => PlanComptable::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id,
            'numero_de_compte' => $numero, 'intitule' => 'DÉJÀ LÀ', 'numero_original' => $origine, 'adding_strategy' => 'imported', 'type_de_compte' => 'Bilan', 'classe' => 4]);
        $achats = $compte('60100000', '601000');
        $fournisseurs = $compte('40100000', null); // plan SYSCOHADA chargé dans l'application
        $journal = CodeJournal::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'code_journal' => 'ACH1', 'numero_original' => 'ACH', 'intitule' => 'ACHATS', 'traitement_analytique' => 0]);
        foreach ([[$achats, 7000, 0], [$fournisseurs, 0, 7000]] as [$c, $debit, $credit]) {
            EcritureComptable::withoutGlobalScopes()->forceCreate([
                'date' => '2026-02-11', 'n_saisie' => 'ECR-110226-000001', 'reference_piece' => 'FA9', 'plan_comptable_id' => $c->id, 'code_journal_id' => $journal->id,
                'description_operation' => 'ANCIEN IMPORT', 'debit' => $debit, 'credit' => $credit, 'exercices_comptables_id' => $this->exercice2026->id,
                'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'statut' => 'approved', 'plan_analytique' => 0,
            ]);
        }

        $r = $this->deposer('un');

        $this->assertCount(2, $r['etat']['exercices'][1]['presentes']);
        $this->assertSame([15, 2], [$r['sage']['compte']['creees'], $r['sage']['compte']['reconnues']]);
        $this->assertSame(17, $this->ecritures()->count());
        $this->assertSame('ANCIEN IMPORT', $this->ecriture('n16')->description_operation);
        $this->assertSame('DÉJÀ LÀ', $achats->refresh()->intitule);
        $this->assertSame(1, PlanComptable::where('company_id', $this->entreprise->id)->where('numero_de_compte', 'like', '401%')->count(), '401000 et 40100000 sont le même compte.');
        $this->assertSame(0, $r['sage']['nb_ecarts'], json_encode($r['sage']['ecarts']));
    }

    public function test_un_import_interrompu_reprend_sous_le_meme_numero(): void
    {
        $d = $this->depots['un'];
        $import = $this->ouvrir($d);
        $this->referentiel($import, $d);
        $this->appeler("$import/ecritures", ['pieces' => array_slice($d['pieces'], 0, 2)])->assertOk();
        $this->assertSame('0.00', $this->solde(), 'Des pièces entières, même coupé au milieu.');

        $r = $this->deposer('un');
        $this->assertSame($import, $r['import']);
        $this->assertSame([17, 17], [$this->ecritures()->count(), $r['processed_g']]);
    }

    public function test_ce_qui_est_refuse(): void
    {
        $d = $this->depots['un'];
        $import = $this->ouvrir($d);
        $this->referentiel($import, $d);

        $fausse = $d['pieces'][0];
        $fausse[1][0][10] = '1.00';
        $r = $this->appeler("$import/ecritures", ['pieces' => [$fausse]])->assertOk()->json();
        $this->assertStringContainsString('débit et crédit ne sont pas égaux', $r['erreurs'][0]);
        $troisDecimales = $d['pieces'][0];
        $troisDecimales[1][0][10] = '100000.255';
        $this->assertStringContainsString('tel quel', $this->appeler("$import/ecritures", ['pieces' => [$troisDecimales]])->json('erreurs.0'));
        $this->assertSame(0, $this->ecritures()->count());

        // Exercice clôturé entre-temps.
        ExerciceComptable::withoutGlobalScopes()->where('company_id', $this->entreprise->id)->toBase()->update(['cloturer' => 1]);
        $this->assertStringContainsString('clôturé', $this->appeler("$import/ecritures", ['pieces' => [$d['pieces'][0]]])->json('erreurs.0'));
        $this->assertSame(0, $this->ecritures()->count());
        $this->assertSame(['cloture', 'cloture'], array_column($this->appeler('etat', ['nom' => 'X', 'exercices' => $d['exercices']])->json('exercices'), 'statut'));

        // Une autre entreprise ouverte : l'import ne la suit pas.
        $autre = Company::create(['company_name' => 'AUTRE', 'activity' => 'T', 'juridique_form' => 'SA', 'email_adresse' => 'a@test.ci', 'user_id' => $this->admin->id]);
        $this->actingAs($this->admin)->withSession(['current_company_id' => $autre->id])
            ->postJson("/admin/import/dossier-sage/$import/ecritures", ['pieces' => [$d['pieces'][0]]])->assertStatus(409);

        // Sans l'habilitation d'import.
        $membre = User::factory()->create(['role' => 'comptable', 'company_id' => $this->entreprise->id, 'habilitations' => []]);
        $this->actingAs($membre)->withSession(['current_company_id' => $this->entreprise->id])
            ->postJson('/admin/import/dossier-sage/etat', ['nom' => 'X', 'exercices' => $d['exercices']])->assertForbidden();
    }

    public function test_un_exercice_aux_dates_differentes_nest_pas_repris(): void
    {
        $this->exercice2026->update(['date_debut' => '2026-02-01', 'date_fin' => '2027-01-31']);
        $etat = $this->appeler('etat', ['nom' => 'Autre chose', 'exercices' => $this->depots['un']['exercices']])->assertOk()->json();
        $this->assertSame('chevauche', $etat['exercices'][1]['statut']);
        $this->assertFalse($etat['nom_proche']);
    }

    public function test_les_depots_sannulent_du_dernier_au_premier_ou_ensemble(): void
    {
        $un = ImportStaging::find($this->deposer('un')['import']);
        $deux = ImportStaging::find($this->deposer('deux')['import']);

        $seul = AnnulationImport::apercu(collect([$un]));
        $this->assertFalse($seul['possible']);
        $this->assertSame([$deux->id], $seul['avec']);
        $this->assertFalse(AnnulationImport::apercu(collect([$deux]))['possible'], 'Il a aussi modifié des écritures du premier.');

        // Relus, comme à l'écran : le second dépôt a retiré deux écritures du premier.
        AnnulationImport::annuler(collect([$un->refresh(), $deux->refresh()]), $this->admin->id);
        $this->assertSame(0, $this->ecritures()->count());

        // Et le dossier peut être déposé à nouveau.
        $this->assertSame(17, $this->deposer('un')['sage']['compte']['creees']);
    }

    public function test_les_noms_proches(): void
    {
        $this->assertTrue(ImportDossierSage::nomsProches('NEGOCE DU LAC', 'Négoce du Lac SARL'));
        $this->assertFalse(ImportDossierSage::nomsProches('ALPHA DISTRIBUTION', 'BETA DISTRIBUTION SARL'), 'Un mot courant ne suffit pas.');
        $this->assertFalse(ImportDossierSage::nomsProches('', 'BETA'));
    }

    public function test_lecran_propose_les_deux_voies(): void
    {
        $this->actingAs($this->admin)->withSession(['current_company_id' => $this->entreprise->id])
            ->get(route('admin.config.external_import'))->assertOk()
            ->assertSee('Déposer le fichier .mae ici')->assertSee('lecteur-mae.js')
            ->assertSee('Charger et associer les colonnes')->assertSee("Lancer l'analyse", false);
    }

    public function test_cinq_exercices_absents_sont_crees_avec_leurs_dates_meme_decales(): void
    {
        $dates = [['2020-10-01', '2021-12-31'], ['2022-01-01', '2022-06-30'], ['2022-07-01', '2023-06-30'], ['2023-07-01', '2024-06-30'], ['2024-07-01', '2025-06-30']];
        $d = ['nom' => 'NEGOCE FICTIF DU LAC', 'exercices' => array_map(fn ($x) => ['debut' => $x[0], 'fin' => $x[1], 'premier' => $x[0], 'dernier' => $x[1]], $dates)];

        $etat = $this->appeler('etat', $d)->assertOk()->json();
        $this->assertSame(array_fill(0, 5, 'a_creer'), array_column($etat['exercices'], 'statut'));

        $this->ouvrir($d);
        $crees = ExerciceComptable::withoutGlobalScopes()->where('company_id', $this->entreprise->id)
            ->where('id', '!=', $this->exercice2026->id)->orderBy('date_debut')->get();
        $this->assertSame($dates, $crees->map(fn ($e) => [$e->date_debut->toDateString(), $e->date_fin->toDateString()])->all());

        // Rouvrir le même dossier retrouve les cinq, sans en créer d'autres.
        $this->assertSame(array_fill(0, 5, 'ouvert'), array_column($this->appeler('etat', $d)->json('exercices'), 'statut'));
        $this->ouvrir($d);
        $this->assertSame(6, ExerciceComptable::withoutGlobalScopes()->where('company_id', $this->entreprise->id)->count());
    }

    public function test_le_rapport_dit_quels_comptes_sont_analytiques_et_un_nouveau_depot_garde_les_regles(): void
    {
        $r = $this->deposer('un');
        $comptes = array_column($r['comptes_analytiques'], null, 0);
        $this->assertSame(['60100000', '70100000'], array_map('strval', array_keys($comptes)));
        $this->assertSame([2, 2], [$r['sage']['analytiques'], $r['sage']['analytiques_sans_regle']]);
        $this->assertSame([1, 2], [$comptes['60100000'][2], $comptes['60100000'][3]], 'Une ligne ventilée sur deux.');
        $this->assertCount(3, $comptes['60100000'][4]);
        $this->assertSame(0, DB::table('regles_ventilation')->where('company_id', $this->entreprise->id)->count());

        $achats = PlanComptable::where('company_id', $this->entreprise->id)->where('numero_original', '601000')->firstOrFail();
        $this->assertTrue((bool) $achats->saisie_analytique);
        $section = DB::table('sections_analytiques')->where('company_id', $this->entreprise->id)->value('id');
        DB::table('regles_ventilation')->insert(['company_id' => $this->entreprise->id, 'plan_comptable_id' => $achats->id, 'section_id' => $section, 'pourcentage_defaut' => 100]);

        $r = $this->deposer('deux');
        $this->assertSame([2, 1], [$r['sage']['analytiques'], $r['sage']['analytiques_sans_regle']]);
        $this->assertSame([[$achats->id, $section]], DB::table('regles_ventilation')->where('company_id', $this->entreprise->id)
            ->get(['plan_comptable_id', 'section_id'])->map(fn ($x) => [(int) $x->plan_comptable_id, (int) $x->section_id])->all());
    }
}
