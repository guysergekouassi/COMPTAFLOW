<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\PlanComptable;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * ANO-CF-02 : le modèle SYSCOHADA était bloqué dès qu'un compte existait.
 *
 * Le blocage n'existait que dans l'écran. Le serveur complète le plan : un
 * compte déjà présent n'est ni écrasé ni dupliqué. L'écran propose donc
 * « Compléter le plan existant » au lieu d'un bouton grisé.
 */
class CompleterLePlanExistantTest extends TestCase
{
    use DatabaseTransactions;

    private Company $company;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->company = Company::create([
            'company_name' => 'Completer SARL',
            'activity' => 'Test',
            'juridique_form' => 'SARL',
            'email_adresse' => 'completer' . uniqid() . '@test.ci',
            'account_digits' => 8,
            'user_id' => $this->admin->id,
        ]);
        $this->admin->update(['company_id' => $this->company->id]);
    }

    private function ouvrir(): self
    {
        return $this->actingAs($this->admin)->withSession(['current_company_id' => $this->company->id]);
    }

    private function comptes()
    {
        return PlanComptable::withoutGlobalScopes()->where('company_id', $this->company->id);
    }

    public function test_l_ecran_propose_de_completer_un_plan_existant(): void
    {
        PlanComptable::create([
            'company_id' => $this->company->id, 'user_id' => $this->admin->id,
            'numero_de_compte' => '60100000', 'intitule' => 'MES ACHATS',
        ]);

        $page = $this->ouvrir()->get(route('admin.config.plan_comptable'))->assertOk()->getContent();

        $this->assertStringContainsString('COMPLÉTER LE PLAN EXISTANT (8 CHIFFRES)', $page);
        // Le bouton du format du dossier n'est plus grisé.
        $this->assertMatchesRegularExpression(
            '#load-syscohada-8"[^>]*>\s*<input[^>]*>\s*<button type="submit"[^>]*?\s+title=#s',
            $page
        );
        $this->assertDoesNotMatchRegularExpression(
            '#load-syscohada-8"[^>]*>\s*<input[^>]*>\s*<button type="submit"[^>]*disabled#s',
            $page
        );
    }

    public function test_completer_n_ecrase_ni_ne_duplique_les_comptes_existants(): void
    {
        $perso = PlanComptable::create([
            'company_id' => $this->company->id, 'user_id' => $this->admin->id,
            'numero_de_compte' => '60100000', 'intitule' => 'MES ACHATS PERSONNALISES',
        ]);
        PlanComptable::create([
            'company_id' => $this->company->id, 'user_id' => $this->admin->id,
            'numero_de_compte' => '41100001', 'intitule' => 'CLIENT MAISON',
        ]);

        $this->ouvrir()->from(route('admin.config.plan_comptable'))
            ->post(route('admin.config.load_syscohada8'))
            ->assertRedirect(route('admin.config.plan_comptable'))
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'les 2 comptes existants sont conservés'));

        // Le compte existant garde son intitulé et n'est pas doublé.
        $this->assertSame('MES ACHATS PERSONNALISES', $perso->fresh()->intitule);
        $this->assertSame(1, $this->comptes()->where('numero_de_compte', '60100000')->count());
        $this->assertSame(1, $this->comptes()->where('numero_de_compte', '41100001')->count());
        // Les comptes manquants sont ajoutés.
        $this->assertTrue($this->comptes()->where('numero_de_compte', '10100000')->exists());

        $total = $this->comptes()->count();
        $this->assertSame(
            $total,
            $this->comptes()->distinct()->count('numero_de_compte'),
            'Aucun numéro en double.'
        );

        // Recharger une deuxième fois n'ajoute rien.
        $this->ouvrir()->from(route('admin.config.plan_comptable'))
            ->post(route('admin.config.load_syscohada8'))
            ->assertSessionHas('success', fn ($m) => str_contains($m, '0 comptes ajoutés'));
        $this->assertSame($total, $this->comptes()->count());
    }

    public function test_une_longueur_differente_de_celle_du_dossier_est_refusee(): void
    {
        // Le bouton à 6 chiffres est grisé pour un dossier à 8 : le serveur refuse aussi.
        $this->ouvrir()->from(route('admin.config.plan_comptable'))
            ->post(route('admin.config.load_syscohada6'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, '8 chiffres'));

        $this->assertSame(0, $this->comptes()->count());
    }
}
