<?php

namespace Tests\Feature;

use App\Models\Abonnement;
use App\Models\AbonnementPeriode;
use App\Models\Cabinet;
use App\Models\Company;
use App\Models\OffreAbonnement;
use App\Models\User;
use App\Services\Abonnements\GestionAbonnements;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Abonnements : activation, réabonnement, réactivation, blocage à l'échéance
 * (entreprise indépendante, et cabinet avec tous ses dossiers), prix annuel,
 * isolation entre titulaires, page super admin et création d'entreprise.
 */
class AbonnementsTest extends TestCase
{
    use DatabaseTransactions;

    private User $superAdmin;
    private GestionAbonnements $gestion;
    private OffreAbonnement $offreEntreprise;
    private OffreAbonnement $offreCabinet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        GestionAbonnements::oublierLeSchema();
        Carbon::setTestNow('2026-12-14 10:00:00');

        $this->gestion = app(GestionAbonnements::class);
        $this->superAdmin = User::factory()->create(['role' => 'super_admin', 'super_admin_type' => 'primary', 'pack' => 'cabinet']);
        $this->offreEntreprise = OffreAbonnement::where('code', 'ENT_PRO')->firstOrFail();
        $this->offreCabinet = OffreAbonnement::where('cible', 'cabinet')->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function entreprise(string $nom, ?int $cabinetId = null): Company
    {
        return Company::create([
            'company_name' => $nom, 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => strtolower(str_replace(' ', '', $nom)) . '@test.ci', 'cabinet_id' => $cabinetId, 'is_active' => 1,
        ]);
    }

    private function utilisateurDe(Company $company, array $attributs = []): User
    {
        $user = User::factory()->create(['company_id' => $company->id] + $attributs);
        $company->update(['user_id' => $company->user_id ?: $user->id]);

        return $user;
    }

    private function cabinet(string $nom): array
    {
        $gerant = User::factory()->create(['pack' => 'cabinet']);
        $cabinet = Cabinet::create(['nom' => $nom, 'code' => Cabinet::genererCode($nom), 'user_id' => $gerant->id]);
        $cabinet->membres()->syncWithoutDetaching([$gerant->id => ['role' => 'gerant']]);

        return [$cabinet, $gerant];
    }

    private function ouvrir(User $user, Company $company)
    {
        return $this->actingAs($user)->withSession(['current_company_id' => $company->id])->get('/dashboard');
    }

    public function test_les_offres_par_defaut_et_le_prix_annuel_calcule(): void
    {
        $this->assertSame(['cabinet', 'entreprise'], OffreAbonnement::distinct()->orderBy('cible')->pluck('cible')->all());
        $this->assertEquals($this->offreEntreprise->prix_mensuel * 12, $this->offreEntreprise->prix_annuel);
        $this->assertEquals(360000, $this->offreEntreprise->prix_annuel);
        $this->assertEquals(360000, $this->offreEntreprise->montantPour('annuel'));
        $this->assertEquals(30000, $this->offreEntreprise->montantPour('mensuel'));
    }

    public function test_activation_mensuelle_fixe_l_echeance_et_enregistre_la_periode(): void
    {
        $company = $this->entreprise('INDEP UN');

        $this->actingAs($this->superAdmin)->post(route('superadmin.abonnements.activer'), [
            'titulaire' => 'entreprise:' . $company->id,
            'offre_id' => $this->offreEntreprise->id,
            'periodicite' => 'mensuel',
            'date_debut' => '2026-12-14',
        ])->assertRedirect()->assertSessionHas('success');

        $abonnement = Abonnement::where('company_id', $company->id)->firstOrFail();
        $this->assertSame('entreprise', $abonnement->titulaire_type);
        $this->assertSame('2027-01-13', $abonnement->date_echeance->toDateString());
        $periode = $abonnement->periodes()->first();
        $this->assertSame('abonnement', $periode->nature);
        $this->assertEquals(30000, $periode->montant);
        $this->assertSame('entreprise', $company->fresh()->pack);
    }

    public function test_activation_annuelle_couvre_douze_mois_au_prix_mensuel_fois_douze(): void
    {
        $company = $this->entreprise('INDEP ANNUEL');

        $abonnement = $this->gestion->souscrire($company, [
            'offre_id' => $this->offreEntreprise->id, 'periodicite' => 'annuel', 'date_debut_abonnement' => '2026-12-14',
        ]);

        $this->assertSame('2027-12-13', $abonnement->date_echeance->toDateString());
        $this->assertEquals(360000, $abonnement->periodes()->first()->montant);
        $this->assertEquals(360000, $abonnement->montantRenouvellement());
    }

    public function test_un_dossier_de_cabinet_ne_souscrit_pas_et_une_offre_cabinet_est_refusee_a_une_entreprise(): void
    {
        [$cabinet] = $this->cabinet('Cabinet Test');
        $dossier = $this->entreprise('DOSSIER CAB', $cabinet->id);

        $this->assertNull($this->gestion->souscrire($dossier, ['offre_id' => $this->offreEntreprise->id, 'periodicite' => 'mensuel']));
        $this->assertSame(0, Abonnement::where('company_id', $dossier->id)->count());

        $independante = $this->entreprise('INDEP CIBLE');
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->gestion->souscrire($independante, ['offre_id' => $this->offreCabinet->id, 'periodicite' => 'mensuel']);
    }

    public function test_reabonnement_avant_echeance_prolonge_a_partir_de_l_echeance(): void
    {
        $company = $this->entreprise('INDEP REABO');
        $abonnement = $this->gestion->souscrire($company, [
            'offre_id' => $this->offreEntreprise->id, 'periodicite' => 'mensuel', 'date_debut_abonnement' => '2026-12-01',
        ]);
        $this->assertSame('2026-12-31', $abonnement->date_echeance->toDateString());

        $this->actingAs($this->superAdmin)->post(route('superadmin.abonnements.renouveler', $abonnement->id), [
            'offre_id' => $this->offreEntreprise->id, 'periodicite' => 'annuel',
        ])->assertRedirect()->assertSessionHas('success');

        $abonnement->refresh();
        $this->assertSame('2027-12-31', $abonnement->date_echeance->toDateString());
        $this->assertSame('annuel', $abonnement->periodicite);
        $derniere = AbonnementPeriode::where('abonnement_id', $abonnement->id)->latest('id')->first();
        $this->assertSame('reabonnement', $derniere->nature);
        $this->assertSame('2027-01-01', $derniere->du->toDateString());
        $this->assertEquals(360000, $derniere->montant);
    }

    public function test_echeance_depassee_bloque_l_entreprise_independante_et_la_reactivation_la_rouvre(): void
    {
        $company = $this->entreprise('INDEP ECHUE');
        $user = $this->utilisateurDe($company);
        $abonnement = $this->gestion->souscrire($company, [
            'offre_id' => $this->offreEntreprise->id, 'periodicite' => 'mensuel', 'date_debut_abonnement' => '2026-10-01',
        ]);
        $this->assertSame('2026-10-31', $abonnement->date_echeance->toDateString());

        $this->ouvrir($user, $company)->assertStatus(423)
            ->assertSee('Abonnement échu')->assertSee('DC-KNOWING');

        // JSON : statut 423 et message clair
        $this->actingAs($user)->withSession(['current_company_id' => $company->id])
            ->getJson('/dashboard')->assertStatus(423)->assertJson(['code' => 'abonnement_echu']);

        // Tâche planifiée : le statut passe à « échu »
        $this->artisan('abonnements:verifier-echeances')->assertExitCode(0);
        $this->assertSame('echu', $abonnement->fresh()->statut);

        // Réactivation : la période repart d'aujourd'hui
        $this->actingAs($this->superAdmin)->post(route('superadmin.abonnements.renouveler', $abonnement->id), [
            'offre_id' => $this->offreEntreprise->id, 'periodicite' => 'mensuel',
        ])->assertSessionHas('success');

        $abonnement->refresh();
        $this->assertSame('actif', $abonnement->statut);
        $this->assertSame('2027-01-13', $abonnement->date_echeance->toDateString());
        $this->assertSame('reactivation', AbonnementPeriode::where('abonnement_id', $abonnement->id)->latest('id')->value('nature'));

        $this->assertNotEquals(423, $this->ouvrir($user, $company)->getStatusCode());
    }

    public function test_cabinet_echu_coupe_tous_ses_dossiers_sans_toucher_aux_autres_titulaires(): void
    {
        [$cabinet, $gerant] = $this->cabinet('Cabinet Echu');
        $dossierA = $this->entreprise('DOSSIER A', $cabinet->id);
        $dossierB = $this->entreprise('DOSSIER B', $cabinet->id);
        $client = $this->utilisateurDe($dossierB, ['pack' => 'entreprise']);
        $this->gestion->souscrireCabinet($cabinet, [
            'offre_id' => $this->offreCabinet->id, 'periodicite' => 'mensuel', 'date_debut' => '2026-10-01',
        ]);

        // Un autre cabinet à jour et une entreprise indépendante à jour
        [$autreCabinet, $autreGerant] = $this->cabinet('Cabinet A Jour');
        $dossierC = $this->entreprise('DOSSIER C', $autreCabinet->id);
        $this->gestion->souscrireCabinet($autreCabinet, ['offre_id' => $this->offreCabinet->id, 'periodicite' => 'annuel']);
        $independante = $this->entreprise('INDEP A JOUR');
        $userIndep = $this->utilisateurDe($independante);
        $this->gestion->souscrire($independante, ['offre_id' => $this->offreEntreprise->id, 'periodicite' => 'mensuel']);

        // Le gérant : coupé sur chaque dossier, renvoyé vers DC-KNOWING
        $this->ouvrir($gerant, $dossierA)->assertStatus(423)->assertSee('Abonnement du cabinet échu')->assertSee('DC-KNOWING');
        $this->ouvrir($gerant, $dossierB)->assertStatus(423);
        // Son espace cabinet aussi
        $this->actingAs($gerant)->get(route('accountant.space'))->assertStatus(423);

        // Le client du dossier : « contactez votre cabinet », pas « accès interdit »
        $this->ouvrir($client, $dossierB)->assertStatus(423)
            ->assertSee('Abonnement échu — contactez votre cabinet')->assertSee('Cabinet Echu')
            ->assertDontSee('Accès interdit');

        // Isolation : les autres titulaires travaillent
        $this->assertNotEquals(423, $this->ouvrir($autreGerant, $dossierC)->getStatusCode());
        $this->assertNotEquals(423, $this->ouvrir($userIndep, $independante)->getStatusCode());

        $this->assertNull($this->gestion->blocagePourDossier($dossierC));
        $this->assertNull($this->gestion->blocagePourDossier($independante));
        $this->assertNotNull($this->gestion->blocagePourDossier($dossierA));
    }

    public function test_blocage_manuel_puis_deblocage(): void
    {
        $company = $this->entreprise('INDEP MANUEL');
        $user = $this->utilisateurDe($company);
        $abonnement = $this->gestion->souscrire($company, ['offre_id' => $this->offreEntreprise->id, 'periodicite' => 'mensuel']);

        $this->actingAs($this->superAdmin)->post(route('superadmin.abonnements.bloquer', $abonnement->id), ['motif' => 'Règlement non reçu'])
            ->assertSessionHas('success');
        $this->ouvrir($user, $company)->assertStatus(423)->assertSee('Règlement non reçu');

        $this->actingAs($this->superAdmin)->post(route('superadmin.abonnements.debloquer', $abonnement->id))->assertSessionHas('success');
        $this->assertNotEquals(423, $this->ouvrir($user, $company)->getStatusCode());
    }

    public function test_le_super_admin_n_est_jamais_bloque(): void
    {
        $company = $this->entreprise('INDEP SA');
        $this->gestion->souscrire($company, [
            'offre_id' => $this->offreEntreprise->id, 'periodicite' => 'mensuel', 'date_debut_abonnement' => '2026-01-01',
        ]);

        $this->actingAs($this->superAdmin)->withSession(['current_company_id' => $company->id, 'switched_company_id' => $company->id])
            ->get(route('superadmin.abonnements.index'))->assertOk();
        $this->assertNotEquals(423, $this->actingAs($this->superAdmin)
            ->withSession(['current_company_id' => $company->id, 'switched_company_id' => $company->id])
            ->get('/dashboard')->getStatusCode());
    }

    public function test_titulaire_sans_abonnement_n_est_pas_bloque(): void
    {
        $company = $this->entreprise('INDEP ANCIENNE');
        $user = $this->utilisateurDe($company);

        $this->assertNotEquals(423, $this->ouvrir($user, $company)->getStatusCode());
    }

    public function test_page_abonnements_reservee_au_super_admin_et_indicateurs(): void
    {
        $company = $this->entreprise('INDEP KPI');
        $admin = $this->utilisateurDe($company);
        $this->gestion->souscrire($company, [
            'offre_id' => $this->offreEntreprise->id, 'periodicite' => 'mensuel', 'date_debut_abonnement' => '2026-12-05',
        ]); // échéance 04/01/2027 : le mois prochain, sous 30 jours

        $this->actingAs($admin)->withSession(['current_company_id' => $company->id])
            ->get(route('superadmin.abonnements.index'))->assertForbidden();

        $this->actingAs($this->superAdmin)->get(route('superadmin.abonnements.index'))
            ->assertOk()->assertSee('INDEP KPI')->assertSee('Revenus attendus');

        $kpi = $this->gestion->indicateurs();
        $this->assertGreaterThanOrEqual(1, $kpi['mois_prochain']);
        $this->assertGreaterThanOrEqual(1, $kpi['sous_30_jours']);
        $this->assertGreaterThanOrEqual(30000, $kpi['attendu_reabonnements']);
        $this->assertGreaterThanOrEqual(30000, $kpi['encaisse_abonnements']);
    }

    public function test_anciennes_pages_honoraires_redirigent(): void
    {
        $this->actingAs($this->superAdmin)->get('/superadmin/honoraires')->assertRedirect('/superadmin/abonnements');
        $this->actingAs($this->superAdmin)->get('/superadmin/honoraires-parametrage')->assertRedirect('/superadmin/offres');
        // Les anciennes tables restent en base tant que leur suppression n'est pas décidée.
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('superadmin.honoraires.parametrage'));
    }

    public function test_offres_modifiables_avec_prix_annuel_calcule(): void
    {
        $this->actingAs($this->superAdmin)->get(route('superadmin.packs'))->assertOk()
            ->assertSee('Offres Cabinet')->assertSee('Offres Entreprise indépendante')->assertSee('360 000 F');

        $this->actingAs($this->superAdmin)->put(route('superadmin.offres.update', $this->offreEntreprise->id), [
            'nom' => 'Pro', 'prix_mensuel' => 35000, 'duree_mois' => 1, 'niveau' => 2, 'actif' => 1,
        ])->assertSessionHas('success');
        $this->assertEquals(420000, $this->offreEntreprise->fresh()->prix_annuel);

        $this->actingAs($this->superAdmin)->post(route('superadmin.offres.store'), [
            'nom' => 'Cabinet Premium', 'cible' => 'cabinet', 'prix_mensuel' => 100000, 'duree_mois' => 1, 'max_dossiers' => 50, 'actif' => 1,
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('offres_abonnement', ['nom' => 'Cabinet Premium', 'cible' => 'cabinet']);
    }

    public function test_creation_d_entreprise_souscrit_l_offre_choisie(): void
    {
        // La création d'entreprise passe par la page « Nouvelle entreprise » (entreprise + exercices + administrateur + offre).
        $this->actingAs($this->superAdmin)->post(route('superadmin.creation.entreprise.enregistrer'), [
            'company_name' => 'NOUVELLE INDEP', 'juridique_form' => 'SARL', 'activity' => 'Commerce',
            'exercices' => [['debut' => '2026-01-01', 'fin' => '2026-12-31']],
            'admin_mode' => 'nouveau', 'admin_prenom' => 'Awa', 'admin_nom' => 'Kone', 'admin_courriel' => 'nouvelle.indep@test.ci',
            'admin_secret' => 'motdepasse1', 'admin_secret_confirmation' => 'motdepasse1',
            'offre_id' => $this->offreEntreprise->id, 'periodicite' => 'annuel', 'date_debut_abonnement' => '2026-12-14',
        ])->assertRedirect();

        $company = Company::where('company_name', 'NOUVELLE INDEP')->firstOrFail();
        $abonnement = Abonnement::where('company_id', $company->id)->firstOrFail();
        $this->assertSame('annuel', $abonnement->periodicite);
        $this->assertSame('2027-12-13', $abonnement->date_echeance->toDateString());

        // Sans offre : refusé
        $this->actingAs($this->superAdmin)->post(route('superadmin.creation.entreprise.enregistrer'), [
            'company_name' => 'SANS OFFRE', 'juridique_form' => 'SARL', 'activity' => 'Commerce',
            'exercices' => [['debut' => '2026-01-01', 'fin' => '2026-12-31']],
            'admin_mode' => 'nouveau', 'admin_prenom' => 'Awa', 'admin_nom' => 'Kone', 'admin_courriel' => 'sans.offre@test.ci',
            'admin_secret' => 'motdepasse1', 'admin_secret_confirmation' => 'motdepasse1',
        ])->assertSessionHasErrors('offre_id');
    }
}
