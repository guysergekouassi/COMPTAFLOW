<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Support\EquipeDossier;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * « Équipe & accès » et « Contrôle d'accès » : une entreprise ne voit, ne crée
 * et ne modifie que ses propres membres ; le catalogue des habilitations ne
 * cite que des pages qui existent.
 */
class EquipeAccesTest extends TestCase
{
    use DatabaseTransactions;

    private Company $a;
    private Company $b;
    private User $adminA;
    private User $membreA;
    private User $membreB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        $this->adminA = User::factory()->create(['role' => 'admin', 'email_adresse' => 'admin-a@equipe.test']);
        $this->a = Company::create(['company_name' => 'ALPHA', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'alpha@equipe.test', 'user_id' => $this->adminA->id]);
        $this->adminA->update(['company_id' => $this->a->id]);

        $adminB = User::factory()->create(['role' => 'admin', 'email_adresse' => 'admin-b@equipe.test']);
        $this->b = Company::create(['company_name' => 'BETA', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'beta@equipe.test', 'user_id' => $adminB->id]);
        $adminB->update(['company_id' => $this->b->id]);

        $this->membreA = User::factory()->create(['role' => null, 'company_id' => $this->a->id, 'created_by_id' => $this->adminA->id,
            'email_adresse' => 'membre-a@equipe.test', 'name' => 'Aline', 'last_name' => 'Alpha']);
        $this->membreB = User::factory()->create(['role' => null, 'company_id' => $this->b->id,
            'email_adresse' => 'membre-b@equipe.test', 'name' => 'Bruno', 'last_name' => 'Beta']);
    }

    private function enA()
    {
        return $this->actingAs($this->adminA)->withSession(['current_company_id' => $this->a->id]);
    }

    public function test_la_page_ne_liste_que_les_membres_de_lentreprise_ouverte(): void
    {
        $this->enA()->get(route('user_management'))
            ->assertOk()
            ->assertSee('membre-a@equipe.test')
            ->assertDontSee('membre-b@equipe.test')
            ->assertDontSee('admin-b@equipe.test');

        $this->enA()->get(route('admin.access'))
            ->assertOk()
            ->assertSee('membre-a@equipe.test')
            ->assertDontSee('membre-b@equipe.test');
    }

    public function test_les_actions_sur_un_membre_dune_autre_entreprise_sont_refusees(): void
    {
        $id = $this->membreB->id;

        $this->enA()->put(route('admin.habilitations.update', $id), ['acces' => 'total'])->assertNotFound();
        $this->enA()->put(route('users.update', $id), ['name' => 'X', 'last_name' => 'Y', 'email_adresse' => 'x@y.test'])->assertNotFound();
        $this->enA()->delete(route('users.destroy', $id))->assertNotFound();
        foreach (['activer', 'desactiver', 'suspendre', 'retablir', 'revoquer'] as $action) {
            $this->enA()->post(route('admin.access.action', [$id, $action]), ['motif' => 'test'])->assertNotFound();
        }

        $this->membreB->refresh();
        $this->assertSame('Bruno', $this->membreB->name);
        $this->assertFalse((bool) $this->membreB->is_blocked);
        $this->assertTrue((bool) $this->membreB->is_active);
        $this->assertDatabaseMissing('company_user', ['user_id' => $id, 'company_id' => $this->a->id]);
    }

    public function test_un_utilisateur_cree_est_toujours_rattache_a_lentreprise_ouverte(): void
    {
        $this->enA()->post(route('admin.admins.store'), [
            'prenom' => 'Nadia', 'nom' => 'Nouvelle', 'nouveau_courriel' => 'Nadia@Equipe.test',
            'nouveau_secret' => 'Secret#2026x', 'nouveau_secret_confirmation' => 'Secret#2026x',
            'type' => 'administrateur',
            'company_id' => $this->b->id, // ignoré : jamais d'autre entreprise
        ])->assertRedirect(route('user_management', ['onglet' => 'membres']));

        $nadia = User::where('email_adresse', 'nadia@equipe.test')->firstOrFail();
        $this->assertSame($this->a->id, (int) $nadia->company_id);
        $this->assertSame('admin', $nadia->role);
        $this->assertDatabaseHas('company_user', ['user_id' => $nadia->id, 'company_id' => $this->a->id, 'role' => 'admin']);
        $this->assertDatabaseMissing('company_user', ['user_id' => $nadia->id, 'company_id' => $this->b->id]);
    }

    public function test_un_admin_secondaire_na_que_les_habilitations_cochees(): void
    {
        $this->enA()->post(route('admin.admins.store'), [
            'prenom' => 'Sami', 'nom' => 'Second', 'nouveau_courriel' => 'sami@equipe.test',
            'nouveau_secret' => 'Secret#2026x', 'nouveau_secret_confirmation' => 'Secret#2026x',
            'type' => 'admin_secondaire', 'habilitations' => ['user_management', 'accounting_ledger', 'cle.inexistante'],
        ])->assertRedirect();

        $sami = User::where('email_adresse', 'sami@equipe.test')->firstOrFail();
        $this->actingAs($sami)->withSession(['current_company_id' => $this->a->id]);
        $this->assertTrue($sami->hasPermission('user_management'));
        $this->assertTrue($sami->hasPermission('accounting_ledger'));
        $this->assertFalse($sami->hasPermission('admin.access'));
        $this->assertFalse($sami->hasPermission('cle.inexistante'));
    }

    public function test_la_creation_valide_les_champs_en_francais(): void
    {
        $this->enA()->post(route('admin.admins.store'), [
            'prenom' => '', 'nom' => 'X', 'nouveau_courriel' => 'membre-b@equipe.test',
            'nouveau_secret' => 'faible', 'nouveau_secret_confirmation' => 'autre',
            'type' => 'collaborateur', 'habilitations' => [],
        ])->assertSessionHasErrors([
            'prenom' => 'Le prénom est obligatoire.',
            'nouveau_courriel' => 'Un compte utilise déjà cette adresse email.',
            'habilitations',
        ])->assertSessionHasErrors('nouveau_secret');

        $this->assertSame(0, User::where('name', 'X')->count());
    }

    public function test_habilitations_et_gestes_daccès_sur_un_membre(): void
    {
        $this->enA()->put(route('admin.habilitations.update', $this->membreA->id), [
            'acces' => 'personnalise', 'habilitations' => ['bilan', 'compte_resultat'],
        ])->assertRedirect();

        $droits = (new EquipeDossier($this->a))->droits($this->membreA->fresh());
        $this->assertFalse($droits['total']);
        $this->assertEqualsCanonicalizing(['bilan', 'compte_resultat'], $droits['cles']);

        $this->enA()->post(route('admin.access.action', [$this->membreA->id, 'suspendre']), ['motif' => 'Congé'])->assertRedirect();
        $this->assertTrue((bool) $this->membreA->fresh()->is_blocked);
        $this->assertSame($this->adminA->id, (int) $this->membreA->fresh()->blocked_by);

        $this->enA()->post(route('admin.access.action', [$this->membreA->id, 'retablir']))->assertRedirect();
        $this->assertFalse((bool) $this->membreA->fresh()->is_blocked);

        $this->enA()->post(route('admin.access.action', [$this->membreA->id, 'desactiver']))->assertRedirect();
        $this->assertFalse((bool) $this->membreA->fresh()->is_active);

        $this->enA()->post(route('admin.access.action', [$this->membreA->id, 'revoquer']))->assertRedirect();
        $this->assertNull($this->membreA->fresh()->company_id);
        $this->assertDatabaseMissing('company_user', ['user_id' => $this->membreA->id, 'company_id' => $this->a->id]);
    }

    public function test_on_ne_modifie_ni_soi_meme_ni_le_proprietaire(): void
    {
        $this->enA()->post(route('admin.access.action', [$this->adminA->id, 'desactiver']))->assertRedirect();
        $this->assertTrue((bool) $this->adminA->fresh()->is_active);

        $this->enA()->put(route('admin.habilitations.update', $this->adminA->id), ['acces' => 'personnalise', 'habilitations' => ['bilan']]);
        $this->assertTrue((new EquipeDossier($this->a))->droits($this->adminA->fresh())['total']);
    }

    public function test_les_anciennes_pages_sont_redirigees_ou_supprimees(): void
    {
        $this->enA()->get('/admin/habilitations')->assertRedirect('/user_management?onglet=habilitations');
        $this->enA()->get('/admin/admins/create')->assertRedirect('/user_management?onglet=ajouter');
        $this->enA()->get('/admin/secondary-admins/create')->assertRedirect('/user_management?onglet=ajouter&type=admin_secondaire');
        $this->enA()->get('/admin/switch')->assertRedirect(route('accountant.space', ['page' => 'companies']));
        $this->assertFalse(Route::has('admin.switch'));
        $this->assertFalse(Route::has('admin.fusion.index'));
        $this->assertFalse(Route::has('admin.secondary_admins.create'));
    }

    public function test_le_catalogue_ne_cite_que_des_pages_existantes(): void
    {
        $catalogue = EquipeDossier::catalogue();
        $pages = config('accounting_permissions.pages');

        foreach ($catalogue as $cle => $libelle) {
            $this->assertArrayHasKey($cle, $pages, "La clé « $cle » n'indique pas les pages qu'elle ouvre.");
            $this->assertStringNotContainsString('fusion', $cle);
            $this->assertNotContains($cle, ['admin.switch', 'admin.secondary_admins.create', 'admin.users.create']);
        }
        foreach ($pages as $cle => $routes) {
            $this->assertArrayHasKey($cle, $catalogue, "« $cle » est décrite mais absente du catalogue.");
            foreach (array_keys($routes) as $route) {
                $this->assertTrue(Route::has($route), "La route « $route » (clé $cle) n'existe plus.");
            }
        }
        foreach (config('accounting_permissions.pages_libres') as $routes) {
            foreach (array_keys($routes) as $route) {
                $this->assertTrue(Route::has($route), "La page libre « $route » n'existe plus.");
            }
        }

        // Chaque route protégée doit pouvoir être accordée depuis le catalogue.
        foreach (Route::getRoutes() as $r) {
            foreach ($r->gatherMiddleware() as $m) {
                if (is_string($m) && str_starts_with($m, 'permission:')) {
                    $cles = explode(',', substr($m, 11));
                    $this->assertNotEmpty(array_intersect($cles, array_keys($catalogue)),
                        'La route ' . $r->uri() . ' exige ' . $m . ', absente du catalogue.');
                }
            }
        }
    }
}
