<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\ExerciceComptable;
use App\Models\Immobilisation;
use App\Models\PlanComptable;
use App\Models\User;
use App\Services\Immobilisations\BaremeAmortissement;
use App\Services\Immobilisations\RegistreImmobilisations;
use App\Services\ImmobilisationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Immobilisations : plan complet avec prorata, registre de l'exercice,
 * barème indicatif et cloisonnement par entreprise.
 */
class ImmobilisationsRegistreTest extends TestCase
{
    use DatabaseTransactions;

    private function entreprise(string $nom): array
    {
        $u = User::factory()->create(['role' => 'admin']);
        $c = Company::create(['company_name' => $nom, 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => strtolower($nom) . '@test.ci', 'user_id' => $u->id, 'account_digits' => 6]);
        $u->update(['company_id' => $c->id]);
        $ex = ExerciceComptable::create(['company_id' => $c->id, 'user_id' => $u->id, 'intitule' => '2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0]);
        $cpt = fn ($n) => PlanComptable::create(['company_id' => $c->id, 'numero_de_compte' => $n, 'intitule' => 'C' . $n, 'user_id' => $u->id])->id;

        return [$u->fresh(), $c, $ex, $cpt('245100'), $cpt('284500'), $cpt('681300')];
    }

    public function test_plan_prorata_registre_et_cloisonnement(): void
    {
        $this->artisan('migrate');
        [$u, $c, $ex, $c2x, $c28, $c681] = $this->entreprise('IMMOA');
        [$u2, $cB] = $this->entreprise('IMMOB');
        $this->actingAs($u)->withSession(['current_company_id' => $c->id, 'current_exercice_id' => $ex->id]);

        $immo = app(ImmobilisationService::class)->creerImmobilisation([
            'company_id' => $c->id, 'exercice_id' => $ex->id, 'libelle' => 'Camion', 'categorie' => 'corporelle',
            'compte_immobilisation_id' => $c2x, 'compte_amortissement_id' => $c28, 'compte_dotation_id' => $c681,
            'date_acquisition' => '2025-07-01', 'date_mise_en_service' => '2025-07-01', 'valeur_acquisition' => 12000000,
            'duree_amortissement' => 4, 'methode_amortissement' => 'lineaire', 'valeur_residuelle' => 0,
        ]);
        $plan = $immo->amortissements()->orderBy('annee')->pluck('dotation_annuelle', 'annee')->map(fn ($v) => (float) $v)->all();
        // 6 mois en 2025, 3 annuités pleines, reliquat de 6 mois en 2029.
        $this->assertSame([2025 => 1500000.0, 2026 => 3000000.0, 2027 => 3000000.0, 2028 => 3000000.0, 2029 => 1500000.0], $plan);

        $reg = app(RegistreImmobilisations::class)->construire($c->id, $ex);
        $l = $reg['groupes'][0]['lignes'][0];
        $this->assertSame('245100', $reg['groupes'][0]['compte']);
        $this->assertSame([1500000.0, 3000000.0, 4500000.0, 7500000.0], [$l['cumul_debut'], $l['dotation'], $l['cumul_fin'], $l['vnc']]);
        $this->assertSame(3000000.0, $reg['totaux']['dotation']);

        $this->get(route('immobilisations.index'))->assertOk()->assertSee('Registre des immobilisations')->assertSee('Camion');

        $bareme = BaremeAmortissement::pour('24510000');
        $this->assertSame(4, $bareme['duree']);
        $this->assertSame('2845', BaremeAmortissement::compteAmortissement('2451'));
        $this->assertFalse(BaremeAmortissement::pour('2211')['amortissable']);

        // Une autre entreprise ne voit pas la fiche et ne peut pas utiliser ces comptes.
        $this->actingAs($u2)->withSession(['current_company_id' => $cB->id]);
        $this->get(route('immobilisations.show', $immo->id))->assertNotFound();
        $this->get(route('immobilisations.index'))->assertOk()->assertDontSee('Camion');
        $this->post(route('immobilisations.store'), [
            'libelle' => 'X', 'categorie' => 'corporelle', 'compte_immobilisation_id' => $c2x, 'compte_amortissement_id' => $c28,
            'compte_dotation_id' => $c681, 'date_acquisition' => '2026-01-01', 'valeur_acquisition' => 1000,
            'date_mise_en_service' => '2026-01-01', 'duree_amortissement' => 3, 'methode_amortissement' => 'lineaire',
        ])->assertSessionHasErrors(['compte_immobilisation_id']);
        $this->assertSame(1, Immobilisation::where('company_id', $c->id)->count());
        $this->assertSame(0, Immobilisation::where('company_id', $cB->id)->count());
    }
}
