<?php

namespace Tests\Feature;

use App\Models\AxeAnalytique;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\SectionAnalytique;
use App\Models\User;
use App\Models\VentilationAnalytique;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * Exportation de données : chaque format proposé produit un fichier lisible,
 * aux colonnes de l'import, limité à l'entreprise et à la période choisies.
 */
class ExportFormatsTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;
    private Company $company;
    private ExerciceComptable $exercice;

    private function preparer(): void
    {
        $this->artisan('migrate');
        $this->user = User::factory()->create(['role' => 'admin']);
        $this->company = Company::create([
            'company_name' => 'EXPORT SARL', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'export@test.ci', 'user_id' => $this->user->id, 'account_digits' => 6,
        ]);
        $this->user->update(['company_id' => $this->company->id]);
        $this->exercice = ExerciceComptable::create([
            'company_id' => $this->company->id, 'user_id' => $this->user->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        $journal = CodeJournal::create(['company_id' => $this->company->id, 'user_id' => $this->user->id, 'code_journal' => 'ACH', 'intitule' => 'Achats', 'traitement_analytique' => 1]);
        $comptes = [];
        foreach (['601000' => 'Achats de marchandises', '401000' => 'Fournisseurs'] as $n => $i) {
            $comptes[$n] = PlanComptable::create(['company_id' => $this->company->id, 'user_id' => $this->user->id, 'numero_de_compte' => $n, 'intitule' => $i]);
        }
        $axe = AxeAnalytique::create(['code' => '1', 'libelle' => 'Magasins', 'type' => 'divers', 'company_id' => $this->company->id]);
        $section = SectionAnalytique::create(['axe_id' => $axe->id, 'code' => 'MAG01', 'libelle' => 'Magasin 1', 'company_id' => $this->company->id]);

        $ligne = fn ($compte, $d, $c, $date = '2026-02-03') => EcritureComptable::withoutGlobalScopes()->forceCreate([
            'date' => $date, 'n_saisie' => 'ECR1', 'n_saisie_user' => '110', 'reference_piece' => 'FN01', 'description_operation' => 'Achat épices',
            'plan_comptable_id' => $comptes[$compte]->id, 'code_journal_id' => $journal->id, 'exercices_comptables_id' => $this->exercice->id,
            'debit' => $d, 'credit' => $c, 'company_id' => $this->company->id, 'user_id' => $this->user->id, 'statut' => 'approved',
        ]);
        $charge = $ligne('601000', 1500.5, 0);
        $ligne('401000', 0, 1500.5);
        VentilationAnalytique::create(['ecriture_id' => $charge->id, 'section_id' => $section->id, 'montant' => 1500.5, 'pourcentage' => 100]);
        // hors période choisie dans le test de période
        $ligne('601000', 99, 0, '2026-06-01');
        $ligne('401000', 0, 99, '2026-06-01');

        // une autre entreprise : jamais exportée
        $autre = Company::create(['company_name' => 'AUTRE', 'activity' => 'T', 'juridique_form' => 'SA', 'email_adresse' => 'a@t.ci', 'user_id' => $this->user->id]);
        PlanComptable::create(['company_id' => $autre->id, 'user_id' => $this->user->id, 'numero_de_compte' => '999999', 'intitule' => 'SECRET AUTRE']);
    }

    private function exporter(array $donnees)
    {
        return $this->actingAs($this->user)
            ->withSession(['current_company_id' => $this->company->id, 'current_exercice_id' => $this->exercice->id])
            ->post(route('admin.export.process'), $donnees);
    }

    private function contenu($reponse): string
    {
        return method_exists($reponse->baseResponse, 'getFile')
            ? file_get_contents($reponse->baseResponse->getFile()->getPathname())
            : $reponse->getContent();
    }

    public function test_les_referentiels_sexportent_dans_chaque_format(): void
    {
        $this->preparer();

        foreach (['plan_comptable', 'plan_tiers', 'journals'] as $type) {
            $csv = $this->exporter(['type' => $type, 'format' => 'csv'])->assertOk();
            $this->assertStringContainsString('text/csv', $csv->headers->get('Content-Type'));
            $this->assertStringStartsWith("\xEF\xBB\xBF", $this->contenu($csv));

            $txt = $this->exporter(['type' => $type, 'format' => 'txt'])->assertOk();
            $this->assertStringContainsString('.txt', $txt->headers->get('Content-Disposition'));

            $xlsx = $this->exporter(['type' => $type, 'format' => 'excel'])->assertOk();
            $this->assertStringContainsString('.xlsx', $xlsx->headers->get('Content-Disposition'));
        }

        $plan = $this->contenu($this->exporter(['type' => 'plan_comptable', 'format' => 'csv']));
        $this->assertStringContainsString("Numéro de compte;Intitulé du compte", $plan);
        $this->assertStringContainsString('601000;Achats de marchandises', $plan);
        $this->assertStringNotContainsString('SECRET AUTRE', $plan, 'Aucune donnée d\'une autre entreprise.');

        $chemin = $this->exporter(['type' => 'journals', 'format' => 'excel'])->baseResponse->getFile()->getPathname();
        $feuille = IOFactory::load($chemin)->getActiveSheet()->toArray();
        $this->assertSame(['Code journal', 'Intitulé', 'Type', 'Compte de trésorerie'], $feuille[0]);
        $this->assertSame('ACH', $feuille[1][0]);
    }

    public function test_les_ecritures_en_texte_suivent_le_format_standard_avec_lanalytique(): void
    {
        $this->preparer();

        $txt = $this->exporter(['type' => 'ecritures', 'format' => 'txt', 'periode' => 'all', 'journal' => 'all', 'status' => 'validated'])->assertOk();
        $lignes = array_values(array_filter(explode("\r\n", mb_convert_encoding($this->contenu($txt), 'UTF-8', 'Windows-1252'))));
        $this->assertCount(5, $lignes, '4 lignes générales + 1 ligne analytique');
        $this->assertSame(['030226', '110', 'ACH', 'FN01', '601000', 'Achat épices', '1500,50', '0', '', '0', ''], explode("\t", $lignes[0]));
        $this->assertSame(['030226', '110', 'ACH', 'FN01', '601000', 'Achat épices', '1500,50', '0', '', '1', 'MAG01'], explode("\t", $lignes[1]));

        // Sans les lignes analytiques
        $sans = $this->exporter(['type' => 'ecritures', 'format' => 'txt', 'periode' => 'all', 'analytique' => '0']);
        $this->assertCount(4, array_filter(explode("\r\n", $this->contenu($sans))));
    }

    public function test_les_ecritures_en_excel_et_csv_et_la_periode_personnalisee(): void
    {
        $this->preparer();

        $chemin = $this->exporter(['type' => 'ecritures', 'format' => 'excel', 'periode' => 'all', 'analytique' => '0'])->assertOk()->baseResponse->getFile()->getPathname();
        $feuille = IOFactory::load($chemin)->getActiveSheet();
        $this->assertSame('Date', $feuille->getCell('A1')->getValue());
        $this->assertSame('03/02/2026', $feuille->getCell('A2')->getFormattedValue());
        $this->assertEquals(1500.5, $feuille->getCell('G2')->getValue());
        $this->assertSame(5, $feuille->getHighestRow());

        $csv = $this->contenu($this->exporter(['type' => 'ecritures', 'format' => 'csv', 'periode' => 'custom', 'date_debut' => '01/02/2026', 'date_fin' => '28/02/2026', 'analytique' => '0']));
        $lignes = array_values(array_filter(explode("\r\n", substr($csv, 3))));
        $this->assertCount(3, $lignes, 'en-tête + 2 lignes de février');
        $this->assertStringStartsWith('03/02/2026;110;ACH', $lignes[1]);

        $this->exporter(['type' => 'ecritures', 'format' => 'csv', 'periode' => 'custom', 'date_debut' => '31/02/2026', 'date_fin' => '28/02/2026'])
            ->assertRedirect()->assertSessionHas('error');
    }

    public function test_les_formats_retires_sont_refuses(): void
    {
        $this->preparer();
        $this->exporter(['type' => 'ecritures', 'format' => 'fec'])->assertRedirect()->assertSessionHas('error');
    }

    public function test_un_journal_dune_autre_entreprise_est_refuse(): void
    {
        $this->preparer();
        $autre = Company::where('company_name', 'AUTRE')->first();
        $journal = CodeJournal::create(['company_id' => $autre->id, 'user_id' => $this->user->id, 'code_journal' => 'VTE', 'intitule' => 'Ventes', 'traitement_analytique' => 0]);
        $this->exporter(['type' => 'ecritures', 'format' => 'csv', 'journal' => $journal->id])->assertRedirect()->assertSessionHas('error');
    }
}
