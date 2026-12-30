<?php

namespace Tests\Feature;

use App\Models\AxeAnalytique;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\PlanComptable;
use App\Models\SectionAnalytique;
use App\Models\User;
use App\Services\Analytique\ComptesAnalytiques;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * « Saisie analytique » sur le compte général, comme dans Sage : la saisie
 * propose la ventilation d'office pour ces comptes, sans bloquer les autres.
 */
class ComptesAnalytiquesTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $entreprise;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->entreprise = Company::create([
            'company_name' => 'LA FABRIQUE', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'fab@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 6,
        ]);
    }

    private function compte(string $numero): PlanComptable
    {
        return PlanComptable::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'numero_de_compte' => $numero, 'intitule' => 'Compte ' . $numero]);
    }

    public function test_les_valeurs_oui_d_un_export_sont_reconnues(): void
    {
        foreach (['Oui', 'O', '1', 'x', 'VRAI', 'yes'] as $v) {
            $this->assertTrue(ComptesAnalytiques::estOui($v), $v);
        }
        foreach (['Non', 'N', '0', '', null] as $v) {
            $this->assertFalse(ComptesAnalytiques::estOui($v), (string) $v);
        }
    }

    public function test_reglage_et_regle_rendent_un_compte_analytique(): void
    {
        $achats = $this->compte('601000');
        $loyer = $this->compte('622000');
        $banque = $this->compte('521000');

        $axe = AxeAnalytique::create(['company_id' => $this->entreprise->id, 'code' => '1', 'libelle' => 'Projets']);
        $section = SectionAnalytique::create(['company_id' => $this->entreprise->id, 'axe_id' => $axe->id, 'code' => 'VEN', 'libelle' => 'Projet Vénise']);
        DB::table('regles_ventilation')->insert(['company_id' => $this->entreprise->id, 'plan_comptable_id' => $loyer->id, 'section_id' => $section->id, 'pourcentage_defaut' => 100]);

        $service = app(ComptesAnalytiques::class);
        $this->assertSame(1, $service->marquer($this->entreprise->id, [$achats->id]));

        $comptes = $service->pourSociete($this->entreprise->id);
        $this->assertSame([], $comptes[$achats->id]);
        $this->assertSame([['section_id' => $section->id, 'pourcentage' => 100.0]], $comptes[$loyer->id]);
        $this->assertArrayNotHasKey($banque->id, $comptes);
    }

    public function test_les_comptes_deja_ventiles_sont_marques(): void
    {
        $achats = $this->compte('601000');
        $banque = $this->compte('521000');
        $journal = CodeJournal::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'code_journal' => 'ACH', 'intitule' => 'Achats', 'traitement_analytique' => 0]);
        $axe = AxeAnalytique::create(['company_id' => $this->entreprise->id, 'code' => '1', 'libelle' => 'Projets']);
        $section = SectionAnalytique::create(['company_id' => $this->entreprise->id, 'axe_id' => $axe->id, 'code' => 'VEN', 'libelle' => 'Projet Vénise']);

        foreach ([[$achats, 1000, 0], [$banque, 0, 1000]] as [$c, $d, $cr]) {
            $e = EcritureComptable::create([
                'date' => '2026-03-01', 'n_saisie' => 'X1', 'description_operation' => 'Achat', 'reference_piece' => 'F1',
                'plan_comptable_id' => $c->id, 'code_journal_id' => $journal->id, 'debit' => $d, 'credit' => $cr,
                'plan_analytique' => 0, 'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id,
            ]);
            if ($c->is($achats)) {
                $e->ventilations()->create(['section_id' => $section->id, 'montant' => 1000, 'pourcentage' => 100]);
            }
        }

        $this->assertSame(1, app(ComptesAnalytiques::class)->deduireDesEcritures($this->entreprise->id));
        $this->assertTrue((bool) $achats->fresh()->saisie_analytique);
        $this->assertFalse((bool) $banque->fresh()->saisie_analytique);
    }

    /** Un compte 601000 ventilé trois fois sur quatre, sur deux sections homonymes de deux axes. */
    private function dossierVentile(): array
    {
        $achats = $this->compte('601000');
        $banque = $this->compte('521000');
        $journal = CodeJournal::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'code_journal' => 'ACH', 'intitule' => 'Achats', 'traitement_analytique' => 0]);
        $sections = [];
        foreach (['Plan 1', 'Plan 2'] as $i => $libelle) {
            $axe = AxeAnalytique::create(['company_id' => $this->entreprise->id, 'code' => (string) ($i + 1), 'libelle' => $libelle]);
            $sections[] = SectionAnalytique::create(['company_id' => $this->entreprise->id, 'axe_id' => $axe->id, 'code' => 'PISTE', 'libelle' => 'Piste']);
        }
        foreach ([[0], [0, 1], [0], []] as $n => $choix) {
            foreach ([[$achats, 1000, 0], [$banque, 0, 1000]] as [$c, $d, $cr]) {
                $e = EcritureComptable::create([
                    'date' => '2026-03-0' . ($n + 1), 'n_saisie' => 'X' . $n, 'description_operation' => 'Achat', 'reference_piece' => 'F' . $n,
                    'plan_comptable_id' => $c->id, 'code_journal_id' => $journal->id, 'debit' => $d, 'credit' => $cr,
                    'plan_analytique' => 0, 'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id,
                ]);
                foreach ($c->is($achats) ? $choix : [] as $s) {
                    $e->ventilations()->create(['section_id' => $sections[$s]->id, 'montant' => 1000 / count($choix), 'pourcentage' => 100 / count($choix)]);
                }
            }
        }

        return [$achats, $sections];
    }

    public function test_les_comptes_ventiles_sont_listes_avec_leurs_sections_sans_repartition(): void
    {
        [$achats, $sections] = $this->dossierVentile();

        $liste = app(ComptesAnalytiques::class)->liste($this->entreprise->id);
        $this->assertCount(1, $liste);
        $this->assertSame(['601000', 4, 3, []], [$liste[0]['numero'], $liste[0]['lignes'], $liste[0]['ventilees'], $liste[0]['regle']]);
        $this->assertSame([
            ['id' => $sections[0]->id, 'code' => 'PISTE', 'axe' => 'Plan 1', 'lignes' => 3],
            ['id' => $sections[1]->id, 'code' => 'PISTE', 'axe' => 'Plan 2', 'lignes' => 1],
        ], $liste[0]['sections']);
        $this->assertSame(0, DB::table('regles_ventilation')->where('company_id', $this->entreprise->id)->count(), 'Aucune règle ne se crée toute seule.');

        // Une autre société ne voit rien de ce dossier.
        $autre = Company::create(['company_name' => 'AUTRE', 'activity' => 'Test', 'juridique_form' => 'SA', 'email_adresse' => 'autre@test.ci', 'user_id' => $this->admin->id]);
        $this->assertSame([], app(ComptesAnalytiques::class)->liste($autre->id));
        $this->assertSame($achats->id, $liste[0]['id']);
    }

    public function test_la_page_des_regles_montre_les_comptes_a_completer_et_garde_la_regle_saisie(): void
    {
        [$achats, $sections] = $this->dossierVentile();
        $this->admin->update(['company_id' => $this->entreprise->id]);
        $appel = fn () => $this->actingAs($this->admin)->withSession(['current_company_id' => $this->entreprise->id]);

        $appel()->get('/analytique/regles')->assertOk()->assertSee('Comptes analytiques du dossier')->assertSee('3 sur 4')->assertSee('dont 1 sans règle')->assertSee('À compléter');

        $appel()->post('/analytique/regles', ['plan_comptable_id' => $achats->id, 'ventilations' => [
            ['section_id' => $sections[0]->id, 'pourcentage' => 62.5], ['section_id' => $sections[1]->id, 'pourcentage' => 37.5],
        ]])->assertSessionHas('success');

        $appel()->get('/analytique/regles')->assertOk()->assertSee('PISTE 62,5 %')->assertDontSee('sans règle<', false)->assertDontSee('À compléter');
        $regle = $appel()->getJson('/analytique/regles/get/' . $achats->id)->assertOk()->json('rules');
        $this->assertSame([62.5, 37.5], array_map(fn ($r) => (float) $r['pourcentage_defaut'], $regle));
    }
}
