<?php

namespace Tests\Feature;

use App\Models\AxeAnalytique;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\ImportStaging;
use App\Models\PlanComptable;
use App\Models\SectionAnalytique;
use App\Models\User;
use App\Models\VentilationAnalytique;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Chaque format proposé dans « Importation de données » fonctionne de bout
 * en bout : chargement du fichier, mapping proposé, aperçu, création des
 * écritures (et de leur ventilation analytique).
 */
class ImportFormatsTest extends TestCase
{
    use DatabaseTransactions;

    private const EN_TETES = ['Date', 'N° pièce', 'Journal', 'Référence', 'Compte', 'Libellé', 'Débit', 'Crédit', 'Tiers', 'N° plan analytique', 'N° section'];

    private User $user;
    private Company $company;
    private ExerciceComptable $exercice;

    /** Une pièce d'achat ventilée sur une section, une pièce de vente. */
    private function lignes(): array
    {
        return [
            ['2026-01-02', '110', 'ACH', 'FN01', '601000', 'Achat marchandises', '185609', '0', '', '0', ''],
            ['2026-01-02', '110', 'ACH', 'FN01', '601000', 'Achat marchandises', '185609', '0', '', '1', 'MAG01'],
            ['2026-01-02', '110', 'ACH', 'FN01', '445200', 'TVA récupérable', '33410', '0', '', '0', ''],
            ['2026-01-02', '110', 'ACH', 'FN01', '401000', 'Achat marchandises', '0', '219019', '', '0', ''],
            ['2026-01-03', '111', 'VTE', 'FV01', '411000', 'Vente comptoir', '118000', '0', '', '0', ''],
            ['2026-01-03', '111', 'VTE', 'FV01', '701000', 'Vente comptoir', '0', '100000', '', '0', ''],
            ['2026-01-03', '111', 'VTE', 'FV01', '443100', 'TVA facturée', '0', '18000', '', '0', ''],
        ];
    }

    private function preparer(): void
    {
        $this->artisan('migrate');
        $this->user = User::factory()->create(['role' => 'admin']);
        $this->company = Company::create([
            'company_name' => 'FORMATS SARL', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'formats@test.ci', 'user_id' => $this->user->id, 'account_digits' => 6,
        ]);
        $this->user->update(['company_id' => $this->company->id]);
        $this->exercice = ExerciceComptable::create([
            'company_id' => $this->company->id, 'user_id' => $this->user->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        foreach (['ACH' => 'Achats', 'VTE' => 'Ventes'] as $code => $intitule) {
            CodeJournal::create(['company_id' => $this->company->id, 'user_id' => $this->user->id, 'code_journal' => $code, 'intitule' => $intitule, 'traitement_analytique' => 1]);
        }
        foreach (['601000' => 'Achats', '445200' => 'TVA récupérable', '401000' => 'Fournisseurs', '411000' => 'Clients', '701000' => 'Ventes', '443100' => 'TVA facturée'] as $numero => $intitule) {
            PlanComptable::create(['company_id' => $this->company->id, 'user_id' => $this->user->id, 'numero_de_compte' => $numero, 'intitule' => $intitule]);
        }
        $axe = AxeAnalytique::create(['code' => '1', 'libelle' => 'Magasins', 'type' => 'divers', 'company_id' => $this->company->id]);
        SectionAnalytique::create(['axe_id' => $axe->id, 'code' => 'MAG01', 'libelle' => 'Magasin 1', 'company_id' => $this->company->id]);
    }

    private function fichier(string $format): UploadedFile
    {
        $dossier = storage_path('framework/testing/import_formats');
        @mkdir($dossier, 0777, true);
        $lignes = $this->lignes();

        switch ($format) {
            case 'txt':
                // Export texte d'un logiciel comptable : tabulations, sans en-tête, dates JJMMAA, ANSI.
                $texte = implode("\r\n", array_map(function ($l) {
                    $l[0] = date('dmy', strtotime($l[0]));

                    return implode("\t", $l);
                }, $lignes));
                $chemin = "$dossier/ecritures.txt";
                file_put_contents($chemin, mb_convert_encoding($texte, 'ISO-8859-1', 'UTF-8'));

                return new UploadedFile($chemin, 'ecritures.txt', 'text/plain', null, true);

            case 'csv':
                $texte = implode(';', self::EN_TETES) . "\r\n" . implode("\r\n", array_map(function ($l) {
                    $l[0] = date('d/m/Y', strtotime($l[0]));

                    return implode(';', $l);
                }, $lignes));
                $chemin = "$dossier/ecritures.csv";
                file_put_contents($chemin, "\xEF\xBB\xBF" . $texte);

                return new UploadedFile($chemin, 'ecritures.csv', 'text/csv', null, true);

            case 'xlsx':
                $classeur = new Spreadsheet();
                $feuille = $classeur->getActiveSheet();
                $feuille->fromArray(self::EN_TETES, null, 'A1');
                foreach ($lignes as $i => $l) {
                    $r = $i + 2;
                    $feuille->setCellValue("A$r", ExcelDate::PHPToExcel(new \DateTime($l[0])));
                    $feuille->getStyle("A$r")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
                    foreach (array_slice($l, 1) as $j => $v) {
                        $feuille->setCellValue([$j + 2, $r], is_numeric($v) && $j >= 5 && $j <= 6 ? (float) $v : $v);
                    }
                }
                $chemin = "$dossier/ecritures.xlsx";
                (new Xlsx($classeur))->save($chemin);

                return new UploadedFile($chemin, 'ecritures.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

            case 'xml':
                $balises = ['Date', 'NumeroPiece', 'Journal', 'Reference', 'Compte', 'Libelle', 'Debit', 'Credit', 'Tiers', 'PlanAnalytique', 'Section'];
                $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n<Ecritures>\n";
                foreach ($lignes as $l) {
                    $l[0] = date('d/m/Y', strtotime($l[0]));
                    $xml .= '  <Ecriture>';
                    foreach ($balises as $j => $b) {
                        $xml .= "<$b>" . htmlspecialchars($l[$j], ENT_XML1) . "</$b>";
                    }
                    $xml .= "</Ecriture>\n";
                }
                $xml .= "</Ecritures>\n";
                $chemin = "$dossier/ecritures.xml";
                file_put_contents($chemin, $xml);

                return new UploadedFile($chemin, 'ecritures.xml', 'application/xml', null, true);

            case 'html':
                $html = '<html><head><meta charset="UTF-8"><title>Ecritures</title></head><body><h1>Journal</h1><table><thead><tr>';
                foreach (self::EN_TETES as $h) {
                    $html .= '<th>' . htmlspecialchars($h) . '</th>';
                }
                $html .= '</tr></thead><tbody>';
                foreach ($lignes as $l) {
                    $l[0] = date('d/m/Y', strtotime($l[0]));
                    $html .= '<tr><td>' . implode('</td><td>', array_map('htmlspecialchars', $l)) . '</td></tr>';
                }
                $html .= '</tbody></table></body></html>';
                $chemin = "$dossier/ecritures.html";
                file_put_contents($chemin, $html);

                return new UploadedFile($chemin, 'ecritures.html', 'text/html', null, true);
        }

        throw new \InvalidArgumentException($format);
    }

    /** Le mapping tel que l'écran le propose (options sélectionnées). */
    private function mappingPropose(string $html): array
    {
        $mapping = [];
        preg_match_all('/<select name="mapping\[([a-z_0-9]+)\]"[^>]*>(.*?)<\/select>/s', $html, $selects, PREG_SET_ORDER);
        foreach ($selects as [, $champ, $options]) {
            $mapping[$champ] = preg_match('/<option value="([^"]*)"\s+selected/', $options, $m) ? $m[1] : '';
        }

        return $mapping;
    }

    public static function formats(): array
    {
        return [
            'Texte (.txt)' => ['txt', 'txt'],
            'Excel/CSV : csv' => ['excel', 'csv'],
            'Excel/CSV : xlsx' => ['excel', 'xlsx'],
            'XML' => ['xml', 'xml'],
            'HTML' => ['html', 'html'],
        ];
    }

    /** @dataProvider formats */
    public function test_chaque_format_importe_les_ecritures_de_bout_en_bout(string $source, string $extension): void
    {
        $this->preparer();
        $session = ['current_company_id' => $this->company->id, 'current_exercice_id' => $this->exercice->id];

        $reponse = $this->actingAs($this->user)->withSession($session)->post(route('admin.import.upload'), [
            'type' => 'courant', 'source' => $source, 'exercice' => $this->exercice->id, 'file' => $this->fichier($extension),
        ]);
        $import = ImportStaging::where('company_id', $this->company->id)->latest('id')->first();
        $this->assertNotNull($import, 'Aucun import créé : ' . json_encode(session('error')));
        $reponse->assertRedirect(route('admin.import.mapping', $import->id));

        $ecran = $this->get(route('admin.import.mapping', $import->id))->assertOk()->getContent();
        $mapping = $this->mappingPropose($ecran);
        foreach (['jour' => 0, 'journal' => 2, 'compte' => 4, 'libelle' => 5, 'debit' => 6, 'credit' => 7, 'axe_analytique' => 9, 'section_analytique' => 10] as $champ => $colonne) {
            $this->assertSame((string) $colonne, $mapping[$champ] ?? null, "Mapping proposé pour « $champ » ($extension)");
        }

        $this->post(route('admin.import.process_mapping', $import->id), ['mapping' => $mapping])
            ->assertRedirect(route('admin.import.staging', $import->id));
        $this->get(route('admin.import.staging', $import->id))->assertOk();

        $this->post(route('admin.import.commit', $import->id))->assertOk();
        $import->refresh();
        $this->assertSame('committed', $import->status, (string) $import->error_log);

        $ecritures = EcritureComptable::withoutGlobalScopes()->where('company_id', $this->company->id)->orderBy('id')->get();
        $this->assertCount(6, $ecritures, 'La ligne analytique ne doit pas devenir une écriture.');
        $this->assertEquals(337019, $ecritures->sum('debit'));
        $this->assertEquals(337019, $ecritures->sum('credit'));
        $this->assertSame(['2026-01-02', '2026-01-03'], $ecritures->map(fn ($e) => substr((string) $e->date, 0, 10))->unique()->values()->all());
        $this->assertSame($this->exercice->id, (int) $ecritures->first()->exercices_comptables_id);

        $achat = $ecritures->first(fn ($e) => (float) $e->debit === 185609.0);
        $this->assertSame(1, VentilationAnalytique::where('ecriture_id', $achat->id)->count(), 'Ventilation sur MAG01');
    }

    /** Un fichier de référentiel (en-tête + lignes) écrit dans le format demandé. */
    private function fichierTableau(string $extension, array $entetes, array $lignes, string $nom): UploadedFile
    {
        $dossier = storage_path('framework/testing/import_formats');
        @mkdir($dossier, 0777, true);
        $chemin = "$dossier/$nom.$extension";
        switch ($extension) {
            case 'txt':
                file_put_contents($chemin, mb_convert_encoding(implode("\r\n", array_map(fn ($l) => implode("\t", $l), array_merge([$entetes], $lignes))), 'ISO-8859-1', 'UTF-8'));
                break;
            case 'csv':
                file_put_contents($chemin, "\xEF\xBB\xBF" . implode("\r\n", array_map(fn ($l) => implode(';', $l), array_merge([$entetes], $lignes))));
                break;
            case 'xlsx':
                $classeur = new Spreadsheet();
                $classeur->getActiveSheet()->fromArray(array_merge([$entetes], $lignes), null, 'A1', true);
                (new Xlsx($classeur))->save($chemin);
                break;
            case 'xml':
                $xml = '<?xml version="1.0" encoding="UTF-8"?><Liste>';
                foreach ($lignes as $l) {
                    $xml .= '<Ligne>';
                    foreach ($entetes as $j => $h) {
                        $b = preg_replace('/[^A-Za-z_]/', '_', iconv('UTF-8', 'ASCII//TRANSLIT', $h));
                        $xml .= "<$b>" . htmlspecialchars($l[$j], ENT_XML1) . "</$b>";
                    }
                    $xml .= '</Ligne>';
                }
                file_put_contents($chemin, $xml . '</Liste>');
                break;
            case 'html':
                $html = '<html><head><meta charset="UTF-8"></head><body><table><tr><th>' . implode('</th><th>', $entetes) . '</th></tr>';
                foreach ($lignes as $l) {
                    $html .= '<tr><td>' . implode('</td><td>', array_map('htmlspecialchars', $l)) . '</td></tr>';
                }
                file_put_contents($chemin, $html . '</table></body></html>');
                break;
        }

        return new UploadedFile($chemin, "$nom.$extension", null, null, true);
    }

    /** Charge, mappe (mapping proposé), prévisualise et valide un import de référentiel. */
    private function importerReferentiel(string $type, string $source, UploadedFile $fichier): ImportStaging
    {
        $session = ['current_company_id' => $this->company->id, 'current_exercice_id' => $this->exercice->id];
        $this->actingAs($this->user)->withSession($session)->post(route('admin.import.upload'), ['type' => $type, 'source' => $source, 'file' => $fichier]);
        $import = ImportStaging::where('company_id', $this->company->id)->where('type', $type)->latest('id')->first();
        $this->assertNotNull($import, "Aucun import $type créé : " . json_encode(session('error')));
        $mapping = $this->mappingPropose($this->get(route('admin.import.mapping', $import->id))->assertOk()->getContent());
        $this->post(route('admin.import.process_mapping', $import->id), ['mapping' => $mapping])->assertRedirect(route('admin.import.staging', $import->id));
        $this->get(route('admin.import.staging', $import->id))->assertOk();
        $this->post(route('admin.import.commit', $import->id));
        $import->refresh();
        $this->assertSame('committed', $import->status, "$type ($source) : " . $import->error_log . ' ' . json_encode($mapping));

        return $import;
    }

    /** @dataProvider formats */
    public function test_chaque_format_importe_plan_et_journaux(string $source, string $extension): void
    {
        $this->preparer();

        $this->importerReferentiel('initial', $source, $this->fichierTableau($extension, ['Numéro de compte', 'Intitulé du compte'], [
            ['605100', 'Fournitures non stockables eau'],
            ['622200', 'Locations de bâtiments'],
        ], 'plan'));
        $this->assertTrue(PlanComptable::where('company_id', $this->company->id)->where('intitule', 'like', 'Locations de b%')->exists(), "Plan ($extension)");

        $this->importerReferentiel('journals', $source, $this->fichierTableau($extension, ['Code journal', 'Intitulé', 'Type'], [
            ['ACHI', 'Achats importés', 'Achats'],
            ['OD', 'Opérations diverses', 'Opérations Diverses'],
        ], 'journaux'));
        $intitules = CodeJournal::where('company_id', $this->company->id)->pluck('intitule')->all();
        $this->assertContains('ACHATS IMPORTÉS', $intitules, "Journaux ($extension) : accents conservés en majuscules");
        $this->assertContains('OPÉRATIONS DIVERSES', $intitules, "Journaux ($extension)");
    }

    public function test_un_fichier_qui_ne_correspond_pas_au_format_choisi_est_refuse(): void
    {
        $this->preparer();
        $this->actingAs($this->user)->withSession(['current_company_id' => $this->company->id])
            ->from(route('admin.config.external_import'))
            ->post(route('admin.import.upload'), ['type' => 'courant', 'source' => 'xml', 'exercice' => $this->exercice->id, 'file' => $this->fichier('csv')])
            ->assertRedirect(route('admin.config.external_import'))
            ->assertSessionHas('error');
        $this->assertSame(0, ImportStaging::where('company_id', $this->company->id)->count());
    }

    public function test_un_import_dune_autre_entreprise_est_introuvable(): void
    {
        $this->preparer();
        $autre = Company::create([
            'company_name' => 'AUTRE', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'autre@test.ci', 'user_id' => $this->user->id,
        ]);
        $import = ImportStaging::create([
            'company_id' => $autre->id, 'user_id' => $this->user->id, 'source' => 'txt', 'type' => 'courant',
            'file_name' => 'x.txt', 'raw_data' => [['a']], 'status' => 'upload',
        ]);

        $this->actingAs($this->user)->withSession(['current_company_id' => $this->company->id])
            ->get(route('admin.import.mapping', $import->id))->assertNotFound();
        $this->post(route('admin.import.commit', $import->id))->assertNotFound();
    }
}
