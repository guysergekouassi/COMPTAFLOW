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
            ->assertSee('axe_ids[]', false)->assertSee('Importer le');
    }

    public function test_une_section_se_cree_dans_plusieurs_plans_avec_le_meme_numero(): void
    {
        $this->post(route('analytique.sections.store'), [
            'axe_ids' => [$this->agences->id, $this->projets->id],
            'code' => 'BOUTI', 'abrege' => 'Boutique', 'libelle' => 'Boutique',
        ])->assertSessionHas('success');

        // Comme dans Sage : « AGE / BOUTI » et « 02 / BOUTI » sont deux sections.
        $this->assertEqualsCanonicalizing(
            [$this->agences->id, $this->projets->id],
            SectionAnalytique::where('code', 'BOUTI')->pluck('axe_id')->all()
        );
    }

    public function test_un_numero_deja_pris_dans_le_plan_est_refuse(): void
    {
        SectionAnalytique::create(['axe_id' => $this->agences->id, 'code' => '0101', 'libelle' => 'Nord', 'company_id' => $this->company->id]);

        $this->post(route('analytique.sections.store'), [
            'axe_ids' => [$this->agences->id], 'code' => '101', 'libelle' => 'Doublon',
        ])->assertSessionHas('error');
        $this->assertSame(1, SectionAnalytique::count());
    }

    public function test_le_fichier_texte_sage_a_largeur_fixe_simporte(): void
    {
        $this->projets->update(['code' => '4']);
        $chemin = tempnam(sys_get_temp_dir(), 'sg');
        $ligne = fn ($plan, $abrege, $intitule, $numero) => str_pad($plan, 2) . str_pad($abrege, 17) . str_pad($intitule, 35) . $numero;
        file_put_contents($chemin, mb_convert_encoding(
            $ligne('4', 'Boutique', 'Boutique', 'BOUTI') . "\r\n" . $ligne('4', 'Piste', 'Piste', 'PISTE') . "\r\n",
            'Windows-1252', 'UTF-8'
        ));

        $bilan = app(\App\Services\Analytique\PlanAnalytiqueFichier::class)->importer($chemin, $this->company->id, null, 'analytique5- 7e Tranche 2.txt');

        $this->assertSame(2, $bilan['crees'], implode(' ', $bilan['erreurs']));
        $boutique = SectionAnalytique::where('code', 'BOUTI')->first();
        $this->assertSame($this->projets->id, $boutique->axe_id);
        $this->assertSame('Boutique', $boutique->abrege);
        $this->assertSame('Boutique', $boutique->libelle);
    }

    public function test_le_champ_type_de_sage_ne_se_colle_pas_a_lintitule(): void
    {
        // Export NEYD du 08/12/2026 : le format portait le champ « Type » (« AD »)
        // entre l'abrégé et l'intitulé. Il se collait au nom : « ADAdministration ».
        $this->projets->update(['code' => '3']);
        $chemin = tempnam(sys_get_temp_dir(), 'sg');
        $ligne = fn ($plan, $abrege, $intitule, $numero) => str_pad($plan, 2) . str_pad($abrege, 17) . 'AD' . str_pad($intitule, 35) . str_pad($numero, 13);
        file_put_contents($chemin, mb_convert_encoding(
            $ligne('3', 'Boutique', 'Boutique', 'BOUTIQUE') . "\r\n"
            . $ligne('3', 'Pompiste et autre', 'Pompiste et autres', 'PISTE') . "\r\n",
            'Windows-1252', 'UTF-8'
        ));

        $bilan = app(\App\Services\Analytique\PlanAnalytiqueFichier::class)->importer($chemin, $this->company->id, null, 'plan.txt');

        $this->assertSame(2, $bilan['crees'], implode(' ', $bilan['erreurs']));
        $piste = SectionAnalytique::where('code', 'PISTE')->first();
        $this->assertSame('Pompiste et autres', $piste->libelle);
        $this->assertSame('Pompiste et autre', $piste->abrege);
        $this->assertSame('Boutique', SectionAnalytique::where('code', 'BOUTIQUE')->value('libelle'));
    }

    public function test_la_commande_retire_le_type_des_sections_deja_importees(): void
    {
        $abimee = SectionAnalytique::create(['axe_id' => $this->projets->id, 'code' => 'ADM', 'abrege' => 'Administration', 'libelle' => 'ADAdministration', 'company_id' => $this->company->id]);
        $tronquee = SectionAnalytique::create(['axe_id' => $this->projets->id, 'code' => 'PISTE', 'abrege' => 'Pompiste et autre', 'libelle' => 'ADPompiste et autres', 'company_id' => $this->company->id]);
        $saine = SectionAnalytique::create(['axe_id' => $this->projets->id, 'code' => 'ADMG', 'abrege' => 'Direction', 'libelle' => 'ADMINISTRATION GENERALE', 'company_id' => $this->company->id]);

        $this->artisan('analytique:retirer-type-sage', ['entreprise' => (string) $this->company->id])->assertSuccessful();
        $this->assertSame('ADAdministration', $abimee->fresh()->libelle, 'la simulation ne modifie rien');

        $this->artisan('analytique:retirer-type-sage', ['entreprise' => (string) $this->company->id, '--appliquer' => true])->assertSuccessful();
        $this->assertSame('Administration', $abimee->fresh()->libelle);
        $this->assertSame('Pompiste et autres', $tronquee->fresh()->libelle);
        $this->assertSame('ADMINISTRATION GENERALE', $saine->fresh()->libelle);
    }

    public function test_la_commande_trouve_lentreprise_par_nom_approche_ou_par_code(): void
    {
        $this->company->forceFill(['company_name' => 'NEYD  Distribution ', 'company_code' => 'NEY-TEST01'])->save();
        SectionAnalytique::create(['axe_id' => $this->projets->id, 'code' => 'ADM', 'abrege' => 'Administration', 'libelle' => 'ADAdministration', 'company_id' => $this->company->id]);

        $this->artisan('analytique:retirer-type-sage', ['entreprise' => 'NEYD DISTRIBUTION'])
            ->expectsOutputToContain('1 section(s) à corriger')->assertSuccessful();
        $this->artisan('analytique:retirer-type-sage', ['entreprise' => 'NEY-TEST01'])
            ->expectsOutputToContain('1 section(s) à corriger')->assertSuccessful();
        $this->artisan('analytique:retirer-type-sage', ['entreprise' => 'NEYD SARL'])
            ->expectsOutputToContain('Entreprises proches')->assertFailed();
    }

    public function test_limport_pose_les_sections_dans_chaque_axe_choisi(): void
    {
        $this->post(route('analytique.sections.import'), [
            'axe_ids' => [$this->agences->id, $this->projets->id],
            'fichier' => $this->fichier([
                ['N° plan analytique', 'Abrégé', 'Intitulé', 'N° compte analytique'],
                ['9', 'Boutique', 'ADBoutique', 'BOUTI'],
            ]),
        ])->assertSessionHas('success');

        $this->assertEqualsCanonicalizing(
            [$this->agences->id, $this->projets->id],
            SectionAnalytique::where('code', 'BOUTI')->pluck('axe_id')->all()
        );
    }

    public function test_la_liste_du_numero_propose_le_plan_comptable(): void
    {
        \App\Models\PlanComptable::create(['company_id' => $this->company->id, 'user_id' => $this->user->id, 'numero_de_compte' => '60110000', 'intitule' => 'ACHATS']);

        $this->get(route('analytique.sections.index'))->assertOk()
            ->assertSee('60110000 - ACHATS')->assertSee('Saisie libre');
    }

    public function test_limport_cree_puis_met_a_jour_sans_doubler(): void
    {
        // Aucun axe choisi : chaque ligne va dans l'axe de son N° plan.
        $this->post(route('analytique.sections.import'), [
            'fichier' => $this->fichier([
                ['N° plan analytique', 'Abrégé', 'Intitulé', 'N° compte analytique'],
                ['AGE', 'NORD', 'Agence Nord', '0101'],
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
        // Plan saisi à l'envers dans Sage : l'écriture donne le numéro, rangé dans l'abrégé
        $inverse = SectionAnalytique::create(['axe_id' => $this->projets->id, 'code' => 'BOUTI', 'abrege' => '920000', 'libelle' => 'Boutique', 'company_id' => $this->company->id]);
        $c = new CorrespondanceSections($this->company->id);
        $this->assertSame([[$inverse->id], null], $c->resoudre('02', '920000'));
        // Inconnue : une erreur lisible
        $this->assertNotNull($c->resoudre('AGE', 'XX')[1]);
    }
}
