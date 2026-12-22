<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\PlanTiers;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Des textes restaient invisibles : leur couleur venait d'une classe absente
 * de la feuille Tailwind compilée des serveurs (« !text-indigo-700 »,
 * « bg-emerald-500 »), ou d'une classe qui n'existe nulle part
 * (« bg-soft-primary »).
 */
class CouleursLisiblesTest extends TestCase
{
    use DatabaseTransactions;

    private Company $dossier;
    private User $admin;
    private PlanComptable $compte;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->dossier = Company::create([
            'company_name' => 'LISIBLE', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'lisible' . uniqid() . '@test.ci',
            'user_id' => $this->admin->id, 'tier_digits' => 8,
        ]);
        $this->admin->update(['company_id' => $this->dossier->id]);
        $this->compte = PlanComptable::create([
            'company_id' => $this->dossier->id, 'user_id' => $this->admin->id,
            'numero_de_compte' => '40110000', 'intitule' => 'FOURNISSEURS',
        ]);
    }

    private function ouvrir(): self
    {
        return $this->actingAs($this->admin)->withSession(['current_company_id' => $this->dossier->id]);
    }

    public function test_la_fiche_d_un_tiers_ecrit_elle_meme_ses_couleurs(): void
    {
        $tiers = PlanTiers::create([
            'company_id' => $this->dossier->id, 'user_id' => $this->admin->id,
            'numero_de_tiers' => '40100001', 'intitule' => 'Fournisseur Exemple',
            'type_de_tiers' => 'Fournisseur', 'compte_general' => $this->compte->id,
        ]);

        $page = $this->ouvrir()->get(route('plan_tiers.show', $tiers->id))
            ->assertOk()
            ->assertSee('Modifier le profil')
            ->getContent();

        $this->assertMatchesRegularExpression('/<button[^>]*btn-premium-clair[^>]*>\s*<i[^>]*><\/i>\s*Modifier le profil/', $page);
        $this->assertMatchesRegularExpression('/\.btn-premium-clair\s*\{[^}]*color:\s*#4338ca/', $page);
        $this->assertMatchesRegularExpression('/<h1 class="text-white[^"]*">Fournisseur Exemple<\/h1>/', $page);
        $this->assertStringNotContainsString('class="w-28 h-28 bg-white/20', $page);
    }

    public function test_les_codes_journaux_se_lisent_dans_la_reimputation(): void
    {
        $exercice = ExerciceComptable::create([
            'company_id' => $this->dossier->id, 'user_id' => $this->admin->id,
            'intitule' => 'EXERCICE 2026', 'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31',
            'is_active' => true, 'cloturer' => 0,
        ]);
        $journal = CodeJournal::create([
            'company_id' => $this->dossier->id, 'user_id' => $this->admin->id,
            'code_journal' => 'ZQX', 'intitule' => 'ACHATS', 'type' => 'Achats', 'traitement_analytique' => 0,
        ]);
        EcritureComptable::create([
            'company_id' => $this->dossier->id, 'user_id' => $this->admin->id,
            'exercices_comptables_id' => $exercice->id, 'code_journal_id' => $journal->id,
            'plan_analytique' => 0, 'plan_comptable_id' => $this->compte->id, 'date' => '2026-03-01',
            'n_saisie' => 'ECR-LISIBLE-1', 'description_operation' => 'Achat', 'reference_piece' => 'FA-1',
            'debit' => 1000, 'credit' => 0, 'statut' => 'approved',
        ]);

        $page = $this->ouvrir()->withSession([
            'current_company_id' => $this->dossier->id, 'current_exercice_id' => $exercice->id,
        ])->get(route('adjustment.reimputation'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<span class="badge bg-soft-primary[^"]*">\s*ZQX\s*<\/span>/', $page);
        $this->assertMatchesRegularExpression(
            '/\.badge\.bg-soft-primary\s*\{\s*background-color:\s*#eff6ff;\s*color:\s*#1d4ed8 !important;/',
            $page
        );
    }

    /** Un badge « bg-soft-… » sans définition prend le fond violet plein du thème. */
    public function test_chaque_fond_bg_soft_employe_est_defini(): void
    {
        $tete = file_get_contents(resource_path('views/components/head.blade.php'));
        $vues = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));

        foreach ($vues as $vue) {
            if (! str_ends_with($vue->getFilename(), '.blade.php')) {
                continue;
            }
            preg_match_all('/(?<![.\w-])bg-soft-[a-z]+/', file_get_contents($vue->getPathname()), $trouves);
            foreach (array_unique($trouves[0]) as $classe) {
                $this->assertStringContainsString(
                    '.badge.' . $classe, $tete, "{$classe} n'a pas de couleur ({$vue->getFilename()})."
                );
            }
        }
    }
}
