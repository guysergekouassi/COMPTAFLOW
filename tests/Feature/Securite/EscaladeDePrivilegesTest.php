<?php

namespace Tests\Feature\Securite;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Escalade de privilèges : un comptable limité qui s'accorde des droits, un
 * administrateur d'entreprise qui vise le super admin ou une autre
 * entreprise, ou qui glisse « super_admin » dans un formulaire.
 */
class EscaladeDePrivilegesTest extends TestCase
{
    use DatabaseTransactions;
    use DeuxSocietes;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDeuxSocietes();
    }

    private function comptes(): array
    {
        return DB::table('users')->orderBy('id')->get(['id', 'role', 'company_id', 'email_adresse', 'password', 'habilitations',
            'is_active', 'is_blocked', 'super_admin_type'])->map(fn ($u) => (array) $u)->all();
    }

    private function rattachements(): array
    {
        return DB::table('company_user')->orderBy('company_id')->orderBy('user_id')->get()->map(fn ($l) => (array) $l)->all();
    }

    public function test_l_administrateur_de_a_ne_touche_ni_au_super_admin_ni_a_b(): void
    {
        $societeB = (array) DB::table('companies')->find(self::B);
        $avant = [$this->comptes(), $this->rattachements()];
        $modif = ['prenom' => 'Pirate', 'nom' => 'Pirate', 'name' => 'Pirate', 'email_adresse' => 'pirate@test.ci', 'role' => 'super_admin',
            'type' => 'administrateur', 'habilitations' => ['user_management', 'superadmin.dashboard'], 'is_active' => 0, 'is_blocked' => 1,
            'password' => 'Pirate-12345', 'nouveau_secret' => 'Pirate-12345', 'nouveau_secret_confirmation' => 'Pirate-12345'];

        foreach ([$this->superAdmin->id, $this->adminB->id] as $cible) {
            $web = fn () => $this->enSociete($this->adminA, self::A);
            foreach ([
                fn () => $web()->putJson('/users/' . $cible, $modif),
                fn () => $web()->deleteJson('/users/' . $cible),
                fn () => $web()->putJson('/admin/habilitations/' . $cible, $modif),
                fn () => $web()->putJson('/superadmin/users/' . $cible, $modif),
                fn () => $web()->deleteJson('/superadmin/users/' . $cible),
                fn () => $web()->postJson('/superadmin/habilitations/update/' . $cible, $modif),
                fn () => $web()->postJson('/superadmin/switch/user/' . $cible),
                fn () => $web()->postJson('/superadmin/switch/company/' . self::B),
                fn () => $web()->get('/switch-company/' . self::B),
                fn () => $web()->get('/access/company/' . self::B),
                fn () => $web()->get('/mon-espace/switch/' . self::B),
                fn () => $web()->postJson('/mon-espace/company/' . self::B . '/generate-code'),
                fn () => $web()->deleteJson('/mon-espace/company/' . self::B),
            ] as $i => $appel) {
                $r = $appel();
                $this->assertLessThan(500, $r->status(), "cible $cible, appel $i");
                $this->assertSame($avant, [$this->comptes(), $this->rattachements()], "cible $cible, appel $i : comptes modifiés");
                $this->assertSame($this->adminA->id, (int) auth()->id(), "cible $cible, appel $i : connecté sous un autre compte");
                $this->app['auth']->forgetGuards();
            }
        }

        $this->assertSame($societeB, (array) DB::table('companies')->find(self::B), 'Société B modifiée');

        // Après ces tentatives, la session de A n'est jamais passée sur B.
        $this->enSociete($this->adminA, self::A)->get('/switch-company/' . self::B);
        $this->assertNotSame(self::B, (int) session('current_company_id'));
    }

    public function test_un_compte_cree_ou_modifie_par_l_administrateur_ne_devient_jamais_super_admin_ni_membre_de_b(): void
    {
        $this->enSociete($this->adminA, self::A)->post('/users', [
            'prenom' => 'Nouveau', 'nom' => 'Membre', 'nouveau_courriel' => 'nouveau-membre@test.ci',
            'nouveau_secret' => 'Secret-12345!', 'nouveau_secret_confirmation' => 'Secret-12345!', 'type' => 'administrateur',
            'role' => 'super_admin', 'super_admin_type' => 'primary', 'company_id' => self::B, 'is_active' => 1,
        ]);
        $nouveau = User::where('email_adresse', 'nouveau-membre@test.ci')->first();
        $this->assertNotNull($nouveau, 'Le compte ordinaire se crée toujours');
        $this->assertFalse($nouveau->isSuperAdmin());
        $this->assertNull($nouveau->super_admin_type);
        $this->assertNotSame(self::B, (int) $nouveau->company_id);
        $this->assertFalse(DB::table('company_user')->where('user_id', $nouveau->id)->where('company_id', self::B)->exists());

        // Son propre compte : rôle, société, blocage et droits ne se changent pas par le profil.
        $this->enSociete($this->comptableA, self::A)->put('/settings/account', [
            'name' => 'SOCA NOM', 'last_name' => 'SOCA PRENOM', 'email_adresse' => 'soca-comptable@test.ci',
            'role' => 'super_admin', 'super_admin_type' => 'primary', 'company_id' => self::B, 'habilitations' => ['user_management' => '1'],
        ]);
        $moi = $this->comptableA->fresh();
        $this->assertNull($moi->role);
        $this->assertNull($moi->super_admin_type);
        $this->assertSame(self::A, (int) $moi->company_id);
        $this->assertFalse($moi->hasPermission('user_management'));
    }

    public function test_le_comptable_limite_ne_s_accorde_aucun_droit(): void
    {
        $avant = [$this->comptes(), $this->rattachements()];
        $tout = ['habilitations' => ['user_management' => '1', 'admin.approvals' => '1', 'modal_saisie_direct' => '1'], 'type' => 'administrateur'];

        foreach ([
            fn () => $this->enSociete($this->comptableA, self::A)->putJson('/admin/habilitations/' . $this->comptableA->id, $tout),
            fn () => $this->enSociete($this->comptableA, self::A)->putJson('/users/' . $this->comptableA->id, $tout + ['prenom' => 'X', 'nom' => 'Y']),
            fn () => $this->enSociete($this->comptableA, self::A)->deleteJson('/users/' . $this->adminA->id),
            fn () => $this->enSociete($this->comptableA, self::A)->postJson('/users', ['prenom' => 'X', 'nom' => 'Y', 'nouveau_courriel' => 'x@test.ci',
                'nouveau_secret' => 'Secret-12345!', 'nouveau_secret_confirmation' => 'Secret-12345!', 'type' => 'administrateur']),
        ] as $i => $appel) {
            $this->assertContains($appel()->status(), [302, 403], "appel $i");
            $this->assertSame($avant, [$this->comptes(), $this->rattachements()], "appel $i");
            $this->app['auth']->forgetGuards();
        }
        $this->assertFalse($this->comptableA->fresh()->hasPermission('user_management'));
    }
}
