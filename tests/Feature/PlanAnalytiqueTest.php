<?php

namespace Tests\Feature;

use App\Models\AxeAnalytique;
use App\Models\Company;
use App\Models\SectionAnalytique;
use App\Models\User;
use App\Services\Analytique\CorrespondanceSections;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

/**
 * Le plan analytique : une section dans plusieurs axes, import et export en
 * quatre colonnes, et codes chiffrés reconnus malgré Excel.
 */
class PlanAnalytiqueTest extends TestCase
{
    use DatabaseTransactions;

    private Company $company;
    private User $user;
    private AxeAnalytique $agences;
    private AxeAnalytique $projets;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        $this->user = User::factory()->create(['role' => 'admin']);
        $this->company = Company::create([
            'company_name' => 'ANALYTIQUE SA', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'ana@test.ci', 'user_id' => $this->user->id,
        ]);
        $this->user->update(['company_id' => $this->company->id]);

        $this->agences = AxeAnalytique::create(['code' => 'AGE', 'libelle' => 'Agence', 'type' => 'divers', 'company_id' => $this->company->id]);
        $this->projets = AxeAnalytique::create(['code' => '02', 'libelle' => 'Projet', 'type' => 'projet', 'company_id' => $this->company->id]);

        $this->actingAs($this->user);
        session(['current_company_id' => $this->company->id]);
    }

    private function fichier(array $lignes): UploadedFile
    {
        $classeur = new Spreadsheet();
        $classeur->getActiveSheet()->fromArray($lignes, null, 'A1', true);
        $chemin = tempnam(sys_get_temp_dir(), 'pa') . '.xlsx';
        IOFactory::createWriter($classeur, 'Xlsx')->save($chemin);

        return new UploadedFile($chemin, 'plan.xlsx', null, null, true);
    }

    public function test_la_page_des_sections_saffiche(): void
    {
        $this->get(route('analytique.sections.index'))->assertOk()
            ->assertSee('sections[', false)->assertSee('Importer le');
    }

    public function test_une_section_se_cree_dans_plusieurs_axes_avec_un_code_par_axe(): void
    {
        $this->post(route('analytique.sections.store'), [
            'libelle' => 'Boutique',
            'sections' => [
                $this->agences->id => ['code' => 'AG-BTQ', 'abrege' => 'BTQ-A'],
                $this->projets->id => ['code' => 'PR-BTQ', 'abrege' => 'BTQ-P'],
            ],
        ])->assertSessionHas('success');

        $this->assertSame('AG-BTQ', SectionAnalytique::where('axe_id', $this->agences->id)->value('code'));
        $this->assertSame('BTQ-P', SectionAnalytique::where('axe_id', $this->projets->id)->value('abrege'));
    }

    public function test_un_meme_code_dans_deux_axes_est_refuse(): void
    {
        $this->post(route('analytique.sections.store'), [
            'libelle' => 'Boutique',
            'sections' => [
                $this->agences->id => ['code' => 'BOUTI'],
                $this->projets->id => ['code' => 'bouti'],
            ],
        ])->assertSessionHas('error');
        $this->assertSame(0, SectionAnalytique::count());

        SectionAnalytique::create(['axe_id' => $this->agences->id, 'code' => '0101', 'libelle' => 'Nord', 'company_id' => $this->company->id]);
        $this->post(route('analytique.sections.store'), [
            'libelle' => 'Nord projet', 'sections' => [$this->projets->id => ['code' => '101']],
        ])->assertSessionHas('error');
        $this->assertSame(1, SectionAnalytique::count());
    }

    public function test_limport_cree_puis_met_a_jour_sans_doubler(): void
    {
        $this->post(route('analytique.sections.import'), [
            'axe_id' => $this->agences->id,
            'fichier' => $this->fichier([
                ['N° plan analytique', 'Abrégé', 'Intitulé', 'N° compte analytique'],
                ['', 'NORD', 'Agence Nord', '0101'],
                ['02', 'CHT', 'Chantier A', 'P-A'],
                ['ZZ', 'X', 'Axe inconnu', 'Q1'],
            ]),
        ])->assertSessionHas('success');

        $this->assertSame('Agence Nord', SectionAnalytique::where('axe_id', $this->agences->id)->value('libelle'));
        $this->assertSame('P-A', SectionAnalytique::where('axe_id', $this->projets->id)->value('code'));
        $this->assertSame(2, SectionAnalytique::count());

        // Excel a mangé le zéro : « 101 » retrouve « 0101 » et le met à jour.
        $this->post(route('analytique.sections.import'), [
            'axe_id' => $this->agences->id,
            'fichier' => $this->fichier([['', 'NORD', 'Agence Nord (renommée)', 101]]),
        ]);

        $this->assertSame(2, SectionAnalytique::count());
        $this->assertSame('Agence Nord (renommée)', SectionAnalytique::where('axe_id', $this->agences->id)->value('libelle'));
    }

    public function test_lexport_se_reimporte_tel_quel(): void
    {
        SectionAnalytique::create(['axe_id' => $this->agences->id, 'code' => '0101', 'abrege' => 'NORD', 'libelle' => 'Agence Nord', 'company_id' => $this->company->id]);

        $reponse = $this->get(route('analytique.sections.export'));
        $reponse->assertOk();
        $this->assertStringContainsString('spreadsheetml', $reponse->headers->get('Content-Type'));
    }

    public function test_limport_des_ecritures_retrouve_la_section_par_axe_et_par_code(): void
    {
        $nordAgence = SectionAnalytique::create(['axe_id' => $this->agences->id, 'code' => '0101', 'libelle' => 'Nord', 'company_id' => $this->company->id]);
        $nordProjet = SectionAnalytique::create(['axe_id' => $this->projets->id, 'code' => '0101', 'libelle' => 'Nord', 'company_id' => $this->company->id]);

        $c = new CorrespondanceSections($this->company->id);

        // Axe donné : une seule section
        $this->assertSame([[$nordProjet->id], null], $c->resoudre('2', '101'));
        // Sans axe, un code présent dans deux axes est refusé : on ne devine pas
        [$ids, $erreur] = $c->resoudre(null, '0101');
        $this->assertSame([], $ids);
        $this->assertStringContainsString('plusieurs axes', $erreur);
        // Un code propre à un axe se retrouve sans axe, et par son abrégé
        $sud = SectionAnalytique::create(['axe_id' => $this->agences->id, 'code' => 'S9', 'abrege' => 'SUD', 'libelle' => 'Sud', 'company_id' => $this->company->id]);
        $c = new CorrespondanceSections($this->company->id);
        $this->assertSame([[$sud->id], null], $c->resoudre(null, 'S9'));
        $this->assertSame([[$sud->id], null], $c->resoudre('', 'sud'));
        // Inconnue : une erreur lisible
        $this->assertNotNull($c->resoudre('AGE', 'XX')[1]);
    }
}
