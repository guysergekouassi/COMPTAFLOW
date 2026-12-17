<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\User;
use App\Support\DroitsSuperAdmin;
use App\Support\EquipeDossier;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Gouvernance du super admin : pages refondues, fenêtres de modification,
 * aperçus de suppression chiffrés, création rapide en deux pages, contrôle
 * d'accès, super admins secondaires aux droits limités, Mon compte.
 */
class GouvernanceSuperAdminTest extends TestCase
{
    use DatabaseTransactions;

    private User $principal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        $this->principal = User::factory()->create(['role' => 'super_admin', 'super_admin_type' => 'primary']);
        $this->actingAs($this->principal);
    }

    private function entreprise(string $nom = 'GOUV TEST SARL'): Company
    {
        return Company::create([
            'company_name' => $nom, 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'contact' . uniqid() . '@test.ci',
        ]);
    }

    /** Un compte avec un exercice et $lignes écritures saisies. */
    private function comptable(Company $company, int $lignes = 3): array
    {
        $user = User::factory()->create(['company_id' => $company->id]);
        $exercice = ExerciceComptable::create([
            'company_id' => $company->id, 'user_id' => $user->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true,
        ]);
        $journal = CodeJournal::create([
            'company_id' => $company->id, 'user_id' => $user->id,
            'code_journal' => 'ACH' . rand(1, 9), 'intitule' => 'Achats', 'traitement_analytique' => 0,
        ]);
        $compte = PlanComptable::create([
            'company_id' => $company->id, 'user_id' => $user->id,
            'numero_de_compte' => '60100000', 'intitule' => 'ACHATS',
        ]);
        for ($i = 0; $i < $lignes; $i++) {
            EcritureComptable::create([
                'company_id' => $company->id, 'code_journal_id' => $journal->id,
                'user_id' => $user->id, 'exercices_comptables_id' => $exercice->id,
                'date' => '2026-03-01', 'n_saisie' => 'GV-' . $i,
                'description_operation' => 'Test', 'plan_comptable_id' => $compte->id,
                'debit' => 1000, 'credit' => 0, 'statut' => 'approved',
            ]);
        }

        return [$user, $exercice];
    }

    private function noeud(array $arbre, string $table): ?array
    {
        foreach ($arbre as $n) {
            if ($n['table'] === $table) {
                return $n;
            }
        }

        return null;
    }

    private function secondaire(array $espaces): User
    {
        return User::factory()->create([
            'role' => 'super_admin', 'super_admin_type' => 'secondary', 'is_active' => true,
            'habilitations' => array_fill_keys($espaces, '1'),
        ]);
    }

    // ── Pages et anciennes adresses ─────────────────────────────────────

    public function test_les_pages_de_gouvernance_saffichent(): void
    {
        foreach ([
            'superadmin.entreprises.index', 'superadmin.users', 'superadmin.creation.entreprise',
            'superadmin.creation.utilisateur', 'superadmin.access', 'superadmin.affectations',
            'superadmin.secondary.index', 'superadmin.mon_compte',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('superadmin.entreprises.index', ['onglet' => 'exercices']))->assertOk()->assertSee('Exercices comptables');
        foreach (['archives', 'corbeille', 'mot_de_passe'] as $section) {
            $this->get(route('superadmin.mon_compte', ['section' => $section]))->assertOk();
        }
    }

    public function test_les_anciennes_adresses_renvoient_vers_les_nouvelles_pages(): void
    {
        $company = $this->entreprise();
        [$user, $exercice] = $this->comptable($company, 0);

        $this->get('/entities')->assertRedirect(route('superadmin.entreprises.index'));
        $this->get(route('superadmin.companies.create'))->assertRedirect(route('superadmin.creation.entreprise'));
        $this->get(route('superadmin.companies.edit', $company->id))->assertRedirectContains('modifier=' . $company->id);
        $this->get(route('superadmin.accounting.index'))->assertRedirectContains('onglet=exercices');
        $this->get(route('superadmin.accounting.edit', $exercice->id))->assertRedirectContains('modifier_exercice=' . $exercice->id);
        $this->get(route('superadmin.users.edit', $user->id))->assertRedirectContains('modifier=' . $user->id);
        $this->get(route('superadmin.users.create'))->assertRedirectContains('creation/utilisateur');
        $this->get(route('superadmin.admins.create'))->assertRedirectContains('type=administrateur');
        $this->get(route('superadmin.habilitations.index'))->assertRedirectContains('onglet=habilitations');
        $this->get(route('superadmin.secondary.create'))->assertRedirectContains('nouveau=1');
        $this->get(route('superadmin.archives', ['orphelines' => 1]))->assertRedirect(route('superadmin.mon_compte', ['section' => 'archives', 'orphelines' => 1]));
        $this->get(route('superadmin.corbeille'))->assertRedirect(route('superadmin.mon_compte', ['section' => 'corbeille']));
        $this->get(route('superadmin.mot_de_passe'))->assertRedirect(route('superadmin.mon_compte', ['section' => 'mot_de_passe']));
    }

    public function test_la_modification_dun_utilisateur_se_fait_dans_la_fenetre(): void
    {
        $company = $this->entreprise();
        $user = User::factory()->create(['company_id' => $company->id, 'name' => 'Avant']);

        $this->get(route('superadmin.users', ['modifier' => $user->id]))->assertOk()->assertSee('modalUtilisateur', false);

        $this->putJson(route('superadmin.users.update', $user->id), [
            'name' => 'Après', 'last_name' => 'Test', 'email_adresse' => $user->email_adresse,
            'is_active' => 1, 'company_id' => $company->id, 'type' => 'administrateur',
        ])->assertOk();

        $this->assertSame('Après', $user->fresh()->name);
    }

    // ── Aperçus de suppression : la vraie chaîne, chiffrée ─────────────

    public function test_lapercu_de_suppression_dun_utilisateur_annonce_les_saisies_conservees(): void
    {
        [$user] = $this->comptable($this->entreprise(), 4);
        DB::table('company_user')->insert(['company_id' => $user->company_id, 'user_id' => $user->id, 'role' => 'collaborateur', 'created_at' => now(), 'updated_at' => now()]);

        $c = $this->getJson(route('superadmin.users.apercu_suppression', $user->id))->assertOk()->json('cascade');

        // Les saisies ne partent plus : elles sont conservées, sans auteur.
        $this->assertNull($this->noeud($c['arbre'], 'ecriture_comptables'));
        $this->assertSame(4, $this->noeud($c['conserves'], 'ecriture_comptables')['nombre'] ?? null);
        $this->assertSame(1, $this->noeud($c['conserves'], 'exercices_comptables')['nombre'] ?? null);
        $this->assertStringContainsString('Utilisateur supprimé', collect($c['etapes'])->pluck('texte')->implode(' '));
        // Ce qui n'a pas de sens sans lui part toujours.
        $this->assertSame(1, $this->noeud($c['arbre'], 'company_user')['nombre'] ?? null);
        $this->assertSame($user->email_adresse, $c['saisie']);
        $this->assertFalse($c['reversible']);
    }

    public function test_la_suppression_dun_utilisateur_conserve_ses_saisies_sans_auteur(): void
    {
        [$user, $exercice] = $this->comptable($this->entreprise(), 3);

        $this->delete(route('superadmin.users.destroy', $user->id), ['confirmation' => 'non'])->assertSessionHas('error');
        $this->assertNotNull(User::find($user->id));

        $this->delete(route('superadmin.users.destroy', $user->id), ['confirmation' => strtoupper($user->email_adresse)])->assertSessionHas('success');
        $this->assertNull(User::find($user->id));

        $ecritures = EcritureComptable::withoutGlobalScopes()->where('exercices_comptables_id', $exercice->id)->get();
        $this->assertCount(3, $ecritures, 'Les écritures sont conservées.');
        $this->assertNull($ecritures->first()->user_id);
        $this->assertSame('Utilisateur supprimé', $ecritures->first()->user->name);
        $this->assertNotNull(ExerciceComptable::withoutGlobalScopes()->find($exercice->id), "L'exercice est conservé.");
        $this->assertSame('Utilisateur supprimé', ExerciceComptable::withoutGlobalScopes()->find($exercice->id)->user->name);
    }

    public function test_lapercu_de_suppression_dun_exercice_compte_ses_ecritures(): void
    {
        [, $exercice] = $this->comptable($this->entreprise(), 5);

        $c = $this->getJson(route('superadmin.accounting.apercu_suppression', $exercice->id))->assertOk()->json('cascade');

        $this->assertSame(5, $this->noeud($c['arbre'], 'ecriture_comptables')['nombre'] ?? null);
        $this->assertSame($exercice->intitule, $c['saisie']);
    }

    public function test_lapercu_de_suppression_dune_entreprise_donne_la_chaine(): void
    {
        $company = $this->entreprise();
        $this->comptable($company, 2);

        $r = $this->getJson(route('superadmin.companies.apercu_suppression', $company->id))->assertOk();

        $this->assertTrue($r->json('cascade.reversible'), 'Une entreprise part d\'abord en corbeille.');
        $this->assertNotEmpty($r->json('cascade.etapes'));
        $this->assertSame(2, $r->json('ecritures'));
    }

    // ── Création rapide ─────────────────────────────────────────────────

    public function test_nouvelle_entreprise_avec_deux_exercices_et_son_administrateur(): void
    {
        $donnees = [
            'company_name' => 'CREATION RAPIDE SA', 'juridique_form' => 'SA', 'activity' => 'Négoce',
            'exercices' => [['debut' => '2025-01-01', 'fin' => '2025-12-31'], ['debut' => '2026-01-01', 'fin' => '2026-12-31']],
            'admin_mode' => 'nouveau', 'admin_prenom' => 'Kofi', 'admin_nom' => 'Mensah',
            'admin_courriel' => 'kofi.creation@test.ci', 'admin_secret' => 'Secret2026x', 'admin_secret_confirmation' => 'Secret2026x',
        ];
        if (class_exists(\App\Services\Abonnements\GestionAbonnements::class) && \App\Services\Abonnements\GestionAbonnements::disponible()) {
            $offre = DB::table('offres_abonnement')->value('id');
            if ($offre) {
                $donnees += ['offre_id' => $offre, 'periodicite' => 'mensuel'];
            }
        }

        $this->post(route('superadmin.creation.entreprise.enregistrer'), $donnees)
            ->assertSessionHasNoErrors()->assertRedirect();

        $company = Company::where('company_name', 'CREATION RAPIDE SA')->firstOrFail();
        $admin = User::where('email_adresse', 'kofi.creation@test.ci')->firstOrFail();

        $this->assertSame($admin->id, (int) $company->user_id);
        $this->assertSame(2, ExerciceComptable::withoutGlobalScopes()->where('company_id', $company->id)->count());
        $this->assertTrue(Hash::check('Secret2026x', $admin->password));
        if (Schema::hasTable('company_user')) {
            $this->assertTrue(DB::table('company_user')->where('company_id', $company->id)->where('user_id', $admin->id)->exists());
        }
    }

    public function test_nouvelle_entreprise_refuse_des_exercices_qui_se_chevauchent(): void
    {
        $this->post(route('superadmin.creation.entreprise.enregistrer'), [
            'company_name' => 'CHEVAUCHEMENT SA', 'juridique_form' => 'SA', 'activity' => 'Négoce',
            'exercices' => [['debut' => '2026-01-01', 'fin' => '2026-12-31'], ['debut' => '2026-06-01', 'fin' => '2027-05-31']],
            'admin_mode' => 'nouveau', 'admin_prenom' => 'A', 'admin_courriel' => 'chev@test.ci',
            'admin_secret' => 'Secret2026x', 'admin_secret_confirmation' => 'Secret2026x',
        ])->assertSessionHasErrors();

        $this->assertFalse(Company::where('company_name', 'CHEVAUCHEMENT SA')->exists());
    }

    public function test_nouvel_administrateur_secondaire_avec_ses_habilitations(): void
    {
        $company = $this->entreprise();
        $cles = array_slice(array_keys(EquipeDossier::filtrer(array_fill_keys(array_keys(\App\Models\User::catalogueMetier()), '1'))), 0, 2);
        $this->assertCount(2, $cles);

        $this->post(route('superadmin.creation.utilisateur.enregistrer'), [
            'type' => 'admin_secondaire', 'company_id' => $company->id, 'prenom' => 'Awa', 'nom' => 'Traoré',
            'nouveau_courriel' => 'awa.secondaire@test.ci', 'nouveau_secret' => 'Secret2026x',
            'nouveau_secret_confirmation' => 'Secret2026x', 'habilitations' => $cles,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $user = User::where('email_adresse', 'awa.secondaire@test.ci')->firstOrFail();
        $this->assertSame($company->id, (int) $user->company_id);
        $this->assertEqualsCanonicalizing($cles, array_keys((array) $user->habilitations));
    }

    public function test_un_compte_limite_sans_habilitation_est_refuse_en_francais(): void
    {
        $this->post(route('superadmin.creation.utilisateur.enregistrer'), [
            'type' => 'collaborateur', 'company_id' => $this->entreprise()->id, 'prenom' => 'X',
            'nouveau_courriel' => 'x.sans@test.ci', 'nouveau_secret' => 'Secret2026x', 'nouveau_secret_confirmation' => 'Secret2026x',
        ])->assertSessionHasErrors(['habilitations' => 'Cochez au moins une habilitation pour ce type de compte.']);
    }

    // ── Contrôle d'accès ────────────────────────────────────────────────

    public function test_suspendre_exige_un_motif_et_revoquer_retire_les_rattachements(): void
    {
        $company = $this->entreprise();
        $user = User::factory()->create(['company_id' => $company->id, 'is_active' => true]);
        if (Schema::hasTable('company_user')) {
            DB::table('company_user')->insert(['company_id' => $company->id, 'user_id' => $user->id, 'role' => 'collaborateur', 'created_at' => now(), 'updated_at' => now()]);
        }

        $this->post(route('superadmin.access.compte', [$user->id, 'suspendre']))->assertSessionHasErrors('motif');
        $this->post(route('superadmin.access.compte', [$user->id, 'suspendre']), ['motif' => 'Contrôle'])->assertSessionHas('success');
        $this->assertTrue((bool) $user->fresh()->is_blocked);

        $this->post(route('superadmin.access.compte', [$user->id, 'revoquer']))->assertSessionHas('success');
        $frais = $user->fresh();
        $this->assertFalse((bool) $frais->is_active);
        $this->assertNull($frais->company_id);
        if (Schema::hasTable('company_user')) {
            $this->assertFalse(DB::table('company_user')->where('user_id', $user->id)->exists());
        }
    }

    // ── Super admins secondaires ────────────────────────────────────────

    public function test_le_principal_cree_un_super_admin_secondaire(): void
    {
        $this->postJson(route('superadmin.secondary.store'), [
            'prenom' => 'Sali', 'nom' => 'Diallo', 'courriel' => 'sali.second@test.ci',
            'secret' => 'Secret2026xy', 'secret_confirmation' => 'Secret2026xy',
            'espaces' => ['gouvernance.utilisateurs', 'pas.un.espace'],
        ])->assertStatus(422);

        $this->postJson(route('superadmin.secondary.store'), [
            'prenom' => 'Sali', 'nom' => 'Diallo', 'courriel' => 'sali.second@test.ci',
            'secret' => 'Secret2026xy', 'secret_confirmation' => 'Secret2026xy',
            'espaces' => ['gouvernance.utilisateurs'],
        ])->assertOk();

        $s = User::where('email_adresse', 'sali.second@test.ci')->firstOrFail();
        $this->assertSame('super_admin', $s->role);
        $this->assertSame('secondary', $s->super_admin_type);
        $this->assertSame([], (array) $s->supervised_companies, 'Il ne supervise aucune entreprise.');
        $this->assertSame(['gouvernance.utilisateurs'], DroitsSuperAdmin::espacesDe($s));
    }

    public function test_un_secondaire_nentre_que_dans_ses_espaces(): void
    {
        $s = $this->secondaire(['gouvernance.utilisateurs']);
        $this->actingAs($s);

        $this->get(route('superadmin.users'))->assertOk();
        $this->get(route('superadmin.dashboard'))->assertOk();
        $this->get(route('superadmin.entreprises.index'))->assertRedirect(route('superadmin.dashboard'));
        $this->getJson(route('superadmin.entreprises.index'))->assertForbidden();
        $this->get(route('superadmin.secondary.index'))->assertRedirect(route('superadmin.dashboard'));
        $this->postJson(route('superadmin.secondary.store'), [])->assertForbidden();

        $this->assertTrue($s->hasPermission('superadmin.users'));
        $this->assertFalse($s->hasPermission('superadmin.entities'));
        $this->assertFalse($s->hasPermission('superadmin.secondary.index'));
        $this->assertTrue($s->hasPermission('superadmin.mon_compte'));
    }

    public function test_mon_compte_dun_secondaire_sans_corbeille_ne_montre_que_le_mot_de_passe(): void
    {
        $this->actingAs($this->secondaire(['gouvernance.utilisateurs']));

        $this->get(route('superadmin.mon_compte', ['section' => 'archives']))
            ->assertOk()
            ->assertSee('Changer mon mot de passe')
            ->assertDontSee('Archives des suppressions')
            ->assertDontSee('Corbeille des entreprises');
    }

    public function test_un_secondaire_desactive_est_refuse(): void
    {
        $s = $this->secondaire(['gouvernance.utilisateurs']);
        $s->forceFill(['is_active' => false])->save();

        $this->assertFalse(DroitsSuperAdmin::autorise($s->fresh(), 'superadmin.users'));
    }
}
