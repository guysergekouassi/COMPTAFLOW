<?php

namespace Tests\Feature;

use App\Mail\AvisAbonnementMail;
use App\Models\Abonnement;
use App\Models\Cabinet;
use App\Models\Company;
use App\Models\InternalNotification;
use App\Models\OffreAbonnement;
use App\Models\User;
use App\Services\Abonnements\GestionAbonnements;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Abonnements, deuxième série : fin des anciennes tables d'honoraires, offres
 * sur la page publique, bandeau d'échéance, essais gratuits (indéterminé et
 * 7 jours), bascule groupée et avis aux clients (notification + e-mail).
 */
class AbonnementsEssaisBasculeTest extends TestCase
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
        config(['mail.from.address' => 'noreply@comptaflow.test']);

        $this->gestion = app(GestionAbonnements::class);
        $this->superAdmin = User::factory()->create(['role' => 'super_admin', 'super_admin_type' => 'primary', 'pack' => 'cabinet']);
        $this->offreEntreprise = OffreAbonnement::where('code', 'ENT_STARTER')->firstOrFail();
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

    private function utilisateurDe(Company $company): User
    {
        $user = User::factory()->create(['company_id' => $company->id, 'role' => 'admin']);
        $company->update(['user_id' => $company->user_id ?: $user->id]);

        return $user;
    }

    private function cabinet(string $nom): array
    {
        $gerant = User::factory()->create(['pack' => 'cabinet', 'role' => 'admin']);
        $cabinet = Cabinet::create(['nom' => $nom, 'code' => Cabinet::genererCode($nom), 'user_id' => $gerant->id]);
        $cabinet->membres()->syncWithoutDetaching([$gerant->id => ['role' => 'gerant']]);

        return [$cabinet, $gerant];
    }

    private function ouvrir(User $user, Company $company)
    {
        return $this->actingAs($user)->withSession(['current_company_id' => $company->id])->followingRedirects()->get('/dashboard');
    }

    private function abonnementPaye(Company $company, int $joursRestants): Abonnement
    {
        $a = $this->gestion->souscrire($company, ['offre_id' => $this->offreEntreprise->id, 'periodicite' => 'mensuel']);
        $a->update(['date_echeance' => now()->addDays($joursRestants)->toDateString()]);

        return $a->fresh();
    }

    // 1. Anciennes tables ────────────────────────────────────────────────

    public function test_les_anciennes_tables_d_honoraires_sont_supprimees_et_plus_aucun_code_n_y_fait_reference(): void
    {
        foreach (['service_honoraires', 'catalog_prices', 'app_subscriptions'] as $table) {
            $this->assertFalse(Schema::hasTable($table), $table . ' doit être supprimée');
        }
        $this->assertTrue(Schema::hasColumn('abonnements', 'essai'));

        $fichiers = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path('app')));
        $vues = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ([$fichiers, $vues] as $iterateur) {
            foreach ($iterateur as $fichier) {
                if (!$fichier->isFile() || !str_ends_with($fichier->getFilename(), '.php')) {
                    continue;
                }
                $contenu = file_get_contents($fichier->getPathname());
                foreach (['app_subscriptions', 'catalog_prices', 'service_honoraires', 'AppSubscription', 'CatalogPrice', 'ServiceHonoraire'] as $ancien) {
                    $this->assertStringNotContainsString($ancien, $contenu, $fichier->getPathname() . ' cite encore ' . $ancien);
                }
            }
        }
    }

    public function test_la_page_publique_affiche_les_offres_comptaflow_modifiables(): void
    {
        $this->offreEntreprise->update(['prix_mensuel' => 17500]);
        OffreAbonnement::where('code', 'ENT_ENTERPRISE')->update(['actif' => false]);

        $this->get(route('landing.pricing'))
            ->assertOk()
            ->assertSee('Essai gratuit de 7 jours')
            ->assertSee($this->offreEntreprise->nom)
            ->assertSee('17 500')
            ->assertSee('210 000')
            ->assertSee($this->offreCabinet->nom)
            ->assertDontSee('Enterprise')
            ->assertDontSee('SELFLOW')
            ->assertDontSee('ESSENTIEL');
    }

    // 3. Comptes existants : essai à durée indéterminée ─────────────────

    public function test_la_migration_place_les_comptes_sans_abonnement_en_essai_indetermine(): void
    {
        [$cabinet] = $this->cabinet('Cabinet Ancien');
        $dossier = $this->entreprise('DOSSIER ANCIEN', $cabinet->id);
        $independante = $this->entreprise('INDEP ANCIENNE');
        $abonnee = $this->entreprise('INDEP ABONNEE');
        $this->gestion->souscrire($abonnee, ['offre_id' => $this->offreEntreprise->id, 'periodicite' => 'mensuel']);

        (require database_path('migrations/2026_12_14_100000_abonnements_essais_et_fin_des_honoraires.php'))->up();

        $this->assertSame('indetermine', Abonnement::where('cabinet_id', $cabinet->id)->value('essai'));
        $this->assertSame('indetermine', Abonnement::where('company_id', $independante->id)->value('essai'));
        $this->assertNull(Abonnement::where('company_id', $abonnee->id)->value('essai'));
        $this->assertSame(0, Abonnement::where('company_id', $dossier->id)->count());
        $this->assertSame(1, Abonnement::where('company_id', $abonnee->id)->count());

        $essai = Abonnement::where('company_id', $independante->id)->first();
        $this->assertSame('essai_indetermine', $essai->etat());
        $this->assertNull($essai->date_echeance);
        $this->assertSame('Essai gratuit — durée indéterminée', $essai->libelleOffre());
    }

    public function test_un_compte_en_essai_indetermine_n_est_jamais_bloque_et_voit_le_bandeau(): void
    {
        $company = $this->entreprise('INDEP ESSAI');
        $user = $this->utilisateurDe($company);
        $this->gestion->mettreEnEssaiIndetermine('entreprise', $company->id);

        Carbon::setTestNow('2030-01-01 10:00:00');
        $this->gestion->marquerLesEchus();

        $this->ouvrir($user, $company)->assertOk()
            ->assertSee('plan gratuit à durée indéterminée', false);
    }

    public function test_le_cabinet_en_essai_indetermine_voit_le_bandeau_dans_son_espace(): void
    {
        [$cabinet, $gerant] = $this->cabinet('Cabinet Gratuit');
        $this->gestion->mettreEnEssaiIndetermine('cabinet', $cabinet->id);

        $this->actingAs($gerant)->get(route('accountant.space'))->assertOk()
            ->assertSee('Cabinet Gratuit est actuellement sur un plan gratuit à durée indéterminée', false);
    }

    public function test_la_page_abonnements_montre_les_essais(): void
    {
        $company = $this->entreprise('INDEP VISIBLE');
        $this->gestion->mettreEnEssaiIndetermine('entreprise', $company->id);

        $this->actingAs($this->superAdmin)->get(route('superadmin.abonnements.index', ['filtre' => 'essais']))
            ->assertOk()
            ->assertSee('INDEP VISIBLE')
            ->assertSee('Essai gratuit — durée indéterminée')
            ->assertSee('Basculer vers une offre')
            ->assertSee('Préparer leur bascule');
    }

    // 2. Bandeau d'échéance ──────────────────────────────────────────────

    public function test_le_bandeau_d_echeance_apparait_a_15_jours_et_s_intensifie_a_7_et_3_jours(): void
    {
        $company = $this->entreprise('INDEP BANDEAU');
        $user = $this->utilisateurDe($company);

        $this->abonnementPaye($company, 20);
        $this->assertNull($this->gestion->bandeau($user, $company));
        $this->ouvrir($user, $company)->assertOk()->assertDontSee('ab-bandeau info', false);

        $attendus = [15 => 'info', 8 => 'info', 7 => 'alerte', 4 => 'alerte', 3 => 'urgent', 0 => 'urgent'];
        foreach ($attendus as $jours => $niveau) {
            Abonnement::where('company_id', $company->id)->update(['date_echeance' => now()->addDays($jours)->toDateString()]);
            $bandeau = $this->gestion->bandeau($user, $company);
            $this->assertSame($niveau, $bandeau['niveau'], 'à J-' . $jours);
            $this->assertSame($jours, $bandeau['jours']);
        }

        Abonnement::where('company_id', $company->id)->update(['date_echeance' => now()->addDays(6)->toDateString()]);
        $this->ouvrir($user, $company)->assertOk()
            ->assertSee('arrive à échéance dans 6 jours', false)
            ->assertSee('J-6');
    }

    public function test_le_bandeau_cote_cabinet_et_cote_dossier_du_cabinet(): void
    {
        [$cabinet, $gerant] = $this->cabinet('Cabinet Echeance');
        $dossier = $this->entreprise('DOSSIER ECHEANCE', $cabinet->id);
        $client = $this->utilisateurDe($dossier);
        $a = $this->gestion->souscrireCabinet($cabinet, ['offre_id' => $this->offreCabinet->id, 'periodicite' => 'mensuel']);
        $a->update(['date_echeance' => now()->addDays(5)->toDateString()]);

        $this->actingAs($gerant)->get(route('accountant.space'))->assertOk()
            ->assertSee('Votre abonnement du cabinet', false)->assertSee('J-5');

        $bandeau = $this->gestion->bandeau($client, $dossier);
        $this->assertSame('alerte', $bandeau['niveau']);
        $this->assertStringContainsString('contactez votre cabinet', $bandeau['texte']);
    }

    public function test_pas_de_bandeau_pour_le_super_admin(): void
    {
        $company = $this->entreprise('INDEP SA');
        $this->abonnementPaye($company, 2);
        $this->assertNull($this->gestion->bandeau($this->superAdmin, $company));
    }

    // 4. Bascule groupée ─────────────────────────────────────────────────

    public function test_la_bascule_groupee_passe_cabinets_et_entreprises_sur_l_offre_choisie(): void
    {
        Mail::fake();
        [$cabinet, $gerant] = $this->cabinet('Cabinet Bascule');
        $indep = $this->entreprise('INDEP BASCULE');
        $userIndep = $this->utilisateurDe($indep);
        $payee = $this->entreprise('INDEP DEJA PAYEE');
        $this->utilisateurDe($payee);
        $this->gestion->mettreEnEssaiIndetermine('cabinet', $cabinet->id);
        $this->gestion->mettreEnEssaiIndetermine('entreprise', $indep->id);
        $this->gestion->souscrire($payee, ['offre_id' => $this->offreEntreprise->id, 'periodicite' => 'mensuel', 'date_debut_abonnement' => '2026-12-01']);
        $pro = OffreAbonnement::where('code', 'ENT_PRO')->firstOrFail();

        $this->actingAs($this->superAdmin)->post(route('superadmin.abonnements.basculer'), [
            'titulaires' => ['cabinet:' . $cabinet->id, 'entreprise:' . $indep->id, 'entreprise:' . $payee->id],
            'offre_cabinet_id' => $this->offreCabinet->id,
            'offre_entreprise_id' => $pro->id,
            'periodicite' => 'annuel',
            'date_debut' => '2027-01-01',
        ])->assertRedirect()->assertSessionHas('success');

        foreach ([['cabinet_id', $cabinet->id, $this->offreCabinet->id], ['company_id', $indep->id, $pro->id], ['company_id', $payee->id, $pro->id]] as [$col, $id, $offre]) {
            $a = Abonnement::where($col, $id)->firstOrFail();
            $this->assertNull($a->essai);
            $this->assertSame($offre, $a->offre_id);
            $this->assertSame('annuel', $a->periodicite);
            $this->assertSame('2027-12-31', $a->date_echeance->toDateString());
        }
        $this->assertSame(2, Abonnement::where('company_id', $payee->id)->first()->periodes()->count());

        $this->assertTrue(InternalNotification::where('receiver_id', $gerant->id)->whereNull('company_id')->exists());
        $this->assertTrue(InternalNotification::where('receiver_id', $userIndep->id)->where('company_id', $indep->id)->exists());
        $this->assertStringContainsString('Changement d\'offre', InternalNotification::whereIn('receiver_id', User::where('company_id', $payee->id)->pluck('id'))->latest('id')->value('title'));
        Mail::assertSent(AvisAbonnementMail::class);
    }

    public function test_la_bascule_exige_une_selection_et_l_offre_du_type_selectionne(): void
    {
        $company = $this->entreprise('INDEP SANS OFFRE');

        $this->actingAs($this->superAdmin)->post(route('superadmin.abonnements.basculer'), [
            'titulaires' => [], 'periodicite' => 'mensuel', 'date_debut' => '2027-01-01',
        ])->assertSessionHasErrors('titulaires');

        $this->actingAs($this->superAdmin)->post(route('superadmin.abonnements.basculer'), [
            'titulaires' => ['entreprise:' . $company->id], 'periodicite' => 'mensuel', 'date_debut' => '2027-01-01',
        ])->assertSessionHasErrors('offre_entreprise_id');

        $this->actingAs($this->superAdmin)->post(route('superadmin.abonnements.basculer'), [
            'titulaires' => ['entreprise:' . $company->id], 'offre_entreprise_id' => $this->offreCabinet->id,
            'periodicite' => 'mensuel', 'date_debut' => '2027-01-01',
        ])->assertSessionHasErrors('offre_entreprise_id');

        $this->assertSame(0, Abonnement::where('company_id', $company->id)->count());
    }

    public function test_la_bascule_ignore_un_dossier_de_cabinet_et_est_reservee_au_super_admin(): void
    {
        [$cabinet] = $this->cabinet('Cabinet Dossier');
        $dossier = $this->entreprise('DOSSIER INTERDIT', $cabinet->id);
        $user = $this->utilisateurDe($dossier);

        $this->actingAs($this->superAdmin)->post(route('superadmin.abonnements.basculer'), [
            'titulaires' => ['entreprise:' . $dossier->id], 'offre_entreprise_id' => $this->offreEntreprise->id,
            'periodicite' => 'mensuel', 'date_debut' => '2027-01-01',
        ])->assertSessionHas('error');
        $this->assertSame(0, Abonnement::where('company_id', $dossier->id)->count());

        $this->actingAs($user)->post(route('superadmin.abonnements.basculer'), [
            'titulaires' => ['cabinet:' . $cabinet->id], 'offre_cabinet_id' => $this->offreCabinet->id,
            'periodicite' => 'mensuel', 'date_debut' => '2027-01-01',
        ])->assertStatus(403);
        $this->assertSame(0, Abonnement::where('cabinet_id', $cabinet->id)->count());
    }

    // 5. Avis aux clients ────────────────────────────────────────────────

    public function test_chaque_evenement_previent_le_client_par_notification_et_e_mail(): void
    {
        Mail::fake();
        $company = $this->entreprise('INDEP AVIS');
        $user = $this->utilisateurDe($company);
        $autre = $this->entreprise('INDEP AUTRE');
        $userAutre = $this->utilisateurDe($autre);

        $a = $this->gestion->souscrire($company, ['offre_id' => $this->offreEntreprise->id, 'periodicite' => 'mensuel']);
        $this->gestion->bloquer($a, 'Règlement non reçu');
        $this->gestion->debloquer($a->fresh());
        $this->gestion->renouveler($a->fresh(), ['offre_id' => $this->offreEntreprise->id, 'periodicite' => 'mensuel']);

        $titres = InternalNotification::where('receiver_id', $user->id)->orderBy('id')->pluck('title')->all();
        $this->assertCount(4, $titres);
        $this->assertStringContainsString('Abonnement activé', $titres[0]);
        $this->assertStringContainsString('Accès suspendu', $titres[1]);
        $this->assertStringContainsString('Blocage levé', $titres[2]);
        $this->assertStringContainsString('Réabonnement', $titres[3]);
        $this->assertSame([$company->id], InternalNotification::where('receiver_id', $user->id)->distinct()->pluck('company_id')->all());
        $this->assertSame(0, InternalNotification::where('receiver_id', $userAutre->id)->count(), 'isolation : aucune autre entreprise prévenue');
        $this->assertSame(0, InternalNotification::where('receiver_id', $this->superAdmin->id)->count());
        Mail::assertSent(AvisAbonnementMail::class, 4);
    }

    public function test_un_changement_de_prix_previent_les_abonnes_de_l_offre(): void
    {
        Mail::fake();
        $company = $this->entreprise('INDEP PRIX');
        $user = $this->utilisateurDe($company);
        $this->gestion->souscrire($company, ['offre_id' => $this->offreEntreprise->id, 'periodicite' => 'mensuel']);
        InternalNotification::query()->delete();

        $this->actingAs($this->superAdmin)->put(route('superadmin.offres.update', $this->offreEntreprise), [
            'nom' => $this->offreEntreprise->nom,
            'cible' => $this->offreEntreprise->cible,
            'niveau' => $this->offreEntreprise->niveau,
            'prix_mensuel' => 20000,
            'duree_mois' => $this->offreEntreprise->duree_mois,
            'actif' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $notif = InternalNotification::where('receiver_id', $user->id)->latest('id')->first();
        $this->assertNotNull($notif);
        $this->assertStringContainsString('Nouveau tarif', $notif->title);
        $this->assertStringContainsString('20 000', $notif->message);
    }

    public function test_les_echeances_proches_sont_annoncees_par_la_tache_quotidienne(): void
    {
        Mail::fake();
        $company = $this->entreprise('INDEP PROCHE');
        $user = $this->utilisateurDe($company);
        $this->abonnementPaye($company, 7);
        InternalNotification::query()->delete();

        $this->artisan('abonnements:verifier-echeances')->assertExitCode(0);

        $notif = InternalNotification::where('receiver_id', $user->id)->first();
        $this->assertNotNull($notif);
        $this->assertStringContainsString('7 jours restants', $notif->title);
    }

    public function test_sans_configuration_d_envoi_aucun_e_mail_n_est_envoye(): void
    {
        Mail::fake();
        config(['mail.default' => 'log']);
        $company = $this->entreprise('INDEP SANS MAIL');
        $user = $this->utilisateurDe($company);

        $this->gestion->souscrire($company, ['offre_id' => $this->offreEntreprise->id, 'periodicite' => 'mensuel']);

        $this->assertTrue(InternalNotification::where('receiver_id', $user->id)->exists());
        Mail::assertNothingSent();
    }

    // 6. Inscription : essai de 7 jours ──────────────────────────────────

    public function test_l_inscription_publique_ouvre_un_essai_de_7_jours_puis_bloque_l_acces(): void
    {
        Mail::fake();
        $this->post(route('landing.register_submit'), [
            'type' => 'entreprise',
            'company_name' => 'NOUVELLE INSCRITE',
            'juridique_form' => 'SARL',
            'activity' => 'Commerce',
            'company_code' => 'NINS01',
            'admin_name' => 'Awa',
            'admin_last_name' => 'Kone',
            'admin_email' => 'awa.inscrite@test.ci',
            'admin_password' => 'motdepasse123',
            'admin_password_confirmation' => 'motdepasse123',
        ])->assertRedirect()->assertSessionHas('success');

        $company = Company::where('company_name', 'NOUVELLE INSCRITE')->firstOrFail();
        $abonnement = Abonnement::where('company_id', $company->id)->firstOrFail();
        $this->assertSame(Abonnement::ESSAI_7_JOURS, $abonnement->essai);
        $this->assertSame('2026-12-20', $abonnement->date_echeance->toDateString());
        $this->assertSame('essai', $abonnement->etat());

        $user = User::where('email_adresse', 'awa.inscrite@test.ci')->firstOrFail();
        Carbon::setTestNow('2026-12-18 10:00:00');
        $this->assertSame('urgent', $this->gestion->bandeau($user, $company)['niveau']);
        $this->assertStringContainsString('Essai gratuit', $this->gestion->bandeau($user, $company)['texte']);

        Carbon::setTestNow('2026-12-21 09:00:00');
        $this->ouvrir($user, $company)->assertStatus(423)
            ->assertSee('Essai gratuit terminé')
            ->assertSee('Voir les offres');
    }

    public function test_l_inscription_d_un_cabinet_ouvre_l_essai_du_cabinet(): void
    {
        Mail::fake();
        $this->post(route('landing.register_submit'), [
            'type' => 'cabinet',
            'cabinet_nom' => 'Cabinet Inscrit',
            'admin_name' => 'Yao',
            'admin_last_name' => 'Kouame',
            'admin_email' => 'yao.cabinet@test.ci',
            'admin_password' => 'motdepasse123',
            'admin_password_confirmation' => 'motdepasse123',
        ])->assertRedirect();

        $cabinet = Cabinet::where('nom', 'Cabinet Inscrit')->first();
        $this->assertNotNull($cabinet);
        $this->assertSame(Abonnement::ESSAI_7_JOURS, Abonnement::where('cabinet_id', $cabinet->id)->value('essai'));
    }
}
