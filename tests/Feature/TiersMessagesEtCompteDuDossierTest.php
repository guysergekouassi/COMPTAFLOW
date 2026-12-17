<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\PlanComptable;
use App\Models\PlanTiers;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * ANO-CF-07 : création d'un tiers.
 *
 * - le refus de validation était remplacé par « Une erreur est survenue » :
 *   la vraie raison est maintenant renvoyée, en français ;
 * - les pages de configuration n'affichaient aucun message ;
 * - le compte de rattachement pouvait appartenir à une autre société.
 */
class TiersMessagesEtCompteDuDossierTest extends TestCase
{
    use DatabaseTransactions;

    private Company $dossier;
    private Company $autre;
    private User $admin;
    private PlanComptable $compteDuDossier;
    private PlanComptable $compteEtranger;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        $this->admin = User::factory()->create(['role' => 'admin']);
        $creer = fn (string $nom) => Company::create([
            'company_name' => $nom, 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => strtolower($nom) . uniqid() . '@test.ci',
            'user_id' => $this->admin->id, 'tier_digits' => 8,
        ]);
        $this->dossier = $creer('DOSSIER');
        $this->autre = $creer('AUTRE');
        $this->admin->update(['company_id' => $this->dossier->id]);

        $this->compteDuDossier = PlanComptable::create([
            'company_id' => $this->dossier->id, 'user_id' => $this->admin->id,
            'numero_de_compte' => '41110000', 'intitule' => 'CLIENTS',
        ]);
        $this->compteEtranger = PlanComptable::create([
            'company_id' => $this->autre->id, 'user_id' => $this->admin->id,
            'numero_de_compte' => '41120000', 'intitule' => 'CLIENTS AUTRE SOCIETE',
        ]);
    }

    private function ouvrir(): self
    {
        return $this->actingAs($this->admin)->withSession(['current_company_id' => $this->dossier->id]);
    }

    private function tiers(): \Illuminate\Database\Eloquent\Builder
    {
        return PlanTiers::withoutGlobalScopes()->where('company_id', $this->dossier->id);
    }

    // ── Modèle de plan tiers (page de configuration) ──

    public function test_le_modele_refuse_un_compte_de_rattachement_d_une_autre_societe(): void
    {
        $this->ouvrir()->from(route('admin.config.plan_tiers'))
            ->post(route('admin.config.store_tier'), [
                'numero_de_tiers' => '41100001', 'intitule' => 'Client pirate',
                'type_de_tiers' => 'Clients', 'compte_general' => $this->compteEtranger->id,
            ])
            ->assertRedirect(route('admin.config.plan_tiers'))
            ->assertSessionHasErrors(['compte_general' => "Ce compte général n'existe pas dans le plan comptable de ce dossier."]);

        $this->assertSame(0, $this->tiers()->count());
    }

    public function test_le_modele_cree_un_tiers_rattache_a_un_compte_du_dossier(): void
    {
        $this->ouvrir()->from(route('admin.config.plan_tiers'))
            ->post(route('admin.config.store_tier'), [
                'numero_de_tiers' => '41100001', 'intitule' => 'Client maison',
                'type_de_tiers' => 'Clients', 'compte_general' => $this->compteDuDossier->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame($this->compteDuDossier->id, (int) $this->tiers()->sole()->compte_general);
    }

    public function test_la_modification_refuse_aussi_un_compte_etranger(): void
    {
        $tiers = PlanTiers::create([
            'company_id' => $this->dossier->id, 'user_id' => $this->admin->id,
            'numero_de_tiers' => '41100001', 'intitule' => 'CLIENT', 'type_de_tiers' => 'Clients',
            'compte_general' => $this->compteDuDossier->id,
        ]);

        $this->ouvrir()->from(route('admin.config.plan_tiers'))
            ->put(route('admin.config.update_tier', $tiers->id), [
                'numero_de_tiers' => '41100001', 'intitule' => 'CLIENT', 'type_de_tiers' => 'Clients',
                'compte_general' => $this->compteEtranger->id,
            ])
            ->assertSessionHasErrors('compte_general');

        $this->assertSame($this->compteDuDossier->id, (int) $tiers->fresh()->compte_general);
    }

    public function test_la_page_de_configuration_affiche_les_messages(): void
    {
        $this->ouvrir()->withSession(['current_company_id' => $this->dossier->id, 'error' => 'Le numéro de tiers 41100001 existe déjà.'])
            ->get(route('admin.config.plan_tiers'))
            ->assertOk()
            ->assertSee('Le numéro de tiers 41100001 existe déjà.', false)
            ->assertSee('data-message-session="error"', false);

        foreach (['admin.config.plan_comptable', 'admin.config.journals'] as $page) {
            $this->ouvrir()->withSession(['current_company_id' => $this->dossier->id, 'success' => 'Bien enregistré <b>ici</b>'])
                ->get(route($page))
                ->assertOk()
                // Le message est échappé.
                ->assertSee('Bien enregistré &lt;b&gt;ici&lt;/b&gt;', false);
        }
    }

    // ── Création depuis la saisie (JSON) ──

    public function test_la_saisie_recoit_la_vraie_raison_du_refus(): void
    {
        $reponse = $this->ouvrir()->postJson(route('plan_tiers.store'), [
            'numero_de_tiers' => '41100002', 'type_de_tiers' => 'Clients',
            'compte_general' => $this->compteDuDossier->id,
        ]);

        $reponse->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error', 'Le nom du tiers est obligatoire.');
        $this->assertStringNotContainsString('Une erreur est survenue', $reponse->getContent());
    }

    public function test_la_saisie_refuse_un_compte_d_une_autre_societe(): void
    {
        $this->ouvrir()->postJson(route('plan_tiers.store'), [
            'numero_de_tiers' => '41100002', 'intitule' => 'Pirate', 'type_de_tiers' => 'Clients',
            'compte_general' => $this->compteEtranger->id,
        ])
            ->assertStatus(422)
            ->assertJsonPath('error', "Ce compte général n'existe pas dans le plan comptable de ce dossier.");

        $this->assertSame(0, $this->tiers()->count());
    }

    public function test_la_saisie_cree_toujours_un_tiers_valide(): void
    {
        $this->ouvrir()->postJson(route('plan_tiers.store'), [
            'numero_de_tiers' => '41100002', 'intitule' => 'Client comptant', 'type_de_tiers' => 'Clients',
            'compte_general' => $this->compteDuDossier->id,
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertSame(1, $this->tiers()->count());
    }

    public function test_un_formulaire_classique_revient_avec_les_erreurs(): void
    {
        $this->ouvrir()->from('/tiers/hub')
            ->post(route('plan_tiers.store'), [
                'numero_de_tiers' => '41100002', 'intitule' => 'X', 'type_de_tiers' => 'Clients',
            ])
            ->assertRedirect('/tiers/hub')
            ->assertSessionHasErrors(['compte_general' => 'Choisissez le compte général auquel rattacher ce tiers.']);
    }
}
