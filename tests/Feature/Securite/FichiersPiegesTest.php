<?php

namespace Tests\Feature\Securite;

use App\Models\EcritureComptable;
use App\Support\ExcelSansFormule;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * Fichiers piégés : PHP, HTML, SVG, double extension, nom en « ../ », fichier
 * trop lourd, et texte « =formule » qui ressort dans un export Excel ou CSV.
 */
class FichiersPiegesTest extends TestCase
{
    use DatabaseTransactions;
    use DeuxSocietes;

    private const PHP = "<?php system(\$_GET['c']); ?>";
    private const HTML = '<html><body><script>alert(document.cookie)</script></body></html>';
    private const SVG = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDeuxSocietes();
        Storage::fake('public');
    }

    /** [nom envoyé, contenu, type annoncé] */
    private function piegees(): array
    {
        return [
            'php' => ['shell.php', self::PHP, 'application/x-php'],
            'php_deguise_en_pdf' => ['facture.pdf', self::PHP, 'application/pdf'],
            'double_extension' => ['facture.pdf.php', self::PHP, 'application/pdf'],
            'double_extension_inverse' => ['shell.php.pdf', self::PHP, 'application/pdf'],
            'html' => ['page.html', self::HTML, 'text/html'],
            'html_deguise_en_png' => ['image.png', self::HTML, 'image/png'],
            'svg' => ['logo.svg', self::SVG, 'image/svg+xml'],
            'remontee' => ['../../public/index.php', self::PHP, 'application/pdf'],
        ];
    }

    public function test_piece_justificative_piegee_refusee_et_rien_ne_s_ecrit(): void
    {
        $avant = EcritureComptable::withoutGlobalScopes()->count();
        $piece = fn () => ['ecritures' => [
            ['n_saisie' => 'F1', 'date' => '2026-03-01', 'code_journal_id' => self::A, 'plan_comptable_id' => self::A,
                'description_operation' => 'X', 'exercices_comptables_id' => self::A, 'debit' => 5, 'credit' => 0],
            ['n_saisie' => 'F1', 'date' => '2026-03-01', 'code_journal_id' => self::A, 'plan_comptable_id' => self::A + 1,
                'description_operation' => 'X', 'exercices_comptables_id' => self::A, 'debit' => 0, 'credit' => 5],
        ]];

        $cas = $this->piegees() + ['trop_lourd' => ['scan.pdf', null, 'application/pdf']];
        foreach ($cas as $nom => [$fichier, $contenu, $type]) {
            $upload = $contenu === null
                ? UploadedFile::fake()->create($fichier, 10241, $type)
                : $this->envoi($fichier, $contenu);
            $r = $this->enSociete($this->adminA, self::A)->post('/api/ecritures/multiple', $piece() + ['piece_justificatif' => $upload],
                ['Accept' => 'application/json']);
            $this->assertSame(422, $r->status(), "$nom : " . substr((string) $r->getContent(), 0, 200));
            $this->assertSame($avant, EcritureComptable::withoutGlobalScopes()->count(), $nom);
        }
        $this->assertFileDoesNotExist(public_path('index.php.bak'));
        $this->assertSame([], glob(public_path('justificatifs/*.php')) ?: []);
    }

    public function test_piece_jointe_de_tache_piegee_refusee(): void
    {
        foreach ($this->piegees() as $nom => [$fichier, $contenu]) {
            $r = $this->enSociete($this->adminA, self::A)->post('/admin/tasks/store', [
                'title' => 'Tâche ' . $nom, 'assigned_to' => [self::A], 'priority' => 'medium',
                'file' => $this->envoi($fichier, $contenu),
            ], ['Accept' => 'application/json']);
            $this->assertSame(422, $r->status(), "$nom : " . substr((string) $r->getContent(), 0, 200));
        }
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame(0, DB::table('admin_tasks')->where('title', 'like', 'Tâche %')->count());

        // Un PDF ordinaire passe toujours.
        $pdf = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF";
        $this->enSociete($this->adminA, self::A)->post('/admin/tasks/store', [
            'title' => 'Tâche normale', 'assigned_to' => [self::A], 'priority' => 'medium',
            'file' => $this->envoi('devis.pdf', $pdf),
        ])->assertSessionHasNoErrors();
        $chemin = DB::table('admin_tasks')->where('title', 'Tâche normale')->value('file_path');
        $this->assertStringEndsWith('.pdf', (string) $chemin);
    }

    public function test_logo_svg_ou_php_refuse(): void
    {
        foreach (['svg' => ['logo.svg', self::SVG], 'php' => ['logo.png', self::PHP], 'html' => ['logo.jpg', self::HTML]] as $nom => [$fichier, $contenu]) {
            $this->enSociete($this->adminA, self::A)->put('/compagny_information/' . self::A, [
                'company_name' => 'SOCA SOCIETE', 'logo' => $this->envoi($fichier, $contenu),
            ])->assertSessionHasErrors('logo');
        }
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_export_excel_et_csv_ne_rendent_aucune_formule_executable(): void
    {
        $export = new class implements FromArray {
            public function array(): array
            {
                return [
                    ['=HYPERLINK("http://attaquant.invalid","Cliquez")', '1000.25', -1000.25],
                    ['@SUM(1+1)*cmd|\' /C calc\'!A0', '-1000.25', '- Achat divers'],
                    ['+cmd|\' /C calc\'!A0', '-Achat', 'Libellé normal'],
                ];
            }
        };

        $feuille = IOFactory::load($this->fichier(Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX), 'xlsx'))->getActiveSheet();
        foreach (['A1', 'A2', 'A3', 'B3'] as $cellule) {
            $this->assertSame(DataType::TYPE_STRING, $feuille->getCell($cellule)->getDataType(), $cellule);
            $this->assertStringStartsWith("'", (string) $feuille->getCell($cellule)->getValue(), $cellule);
        }
        // Montants et libellés ordinaires : intacts, au centime.
        $this->assertSame('1000.25', (string) $feuille->getCell('B1')->getValue());
        $this->assertSame('-1000.25', (string) $feuille->getCell('C1')->getValue());
        $this->assertSame('-1000.25', (string) $feuille->getCell('B2')->getValue());
        $this->assertSame('- Achat divers', $feuille->getCell('C2')->getValue());
        $this->assertSame('Libellé normal', $feuille->getCell('C3')->getValue());

        $csv = Excel::raw($export, \Maatwebsite\Excel\Excel::CSV);
        $this->assertStringContainsString("\"'=HYPERLINK(", $csv);
        $this->assertStringNotContainsString('",=', $csv);
        $this->assertStringContainsString('"-1000.25"', $csv);

        $this->assertFalse(ExcelSansFormule::ressembleAUneFormule('-12,50'));
        $this->assertFalse(ExcelSansFormule::ressembleAUneFormule('401100'));
        $this->assertTrue(ExcelSansFormule::ressembleAUneFormule('=1+1'));
    }

    /** Un vrai fichier envoyé : son type se lit dans son contenu, comme en production. */
    private function envoi(string $nom, string $contenu): UploadedFile
    {
        $chemin = tempnam(sys_get_temp_dir(), 'cfu');
        file_put_contents($chemin, $contenu);

        return new UploadedFile($chemin, $nom, null, null, true);
    }

    private function fichier(string $contenu, string $extension): string
    {
        $chemin = tempnam(sys_get_temp_dir(), 'cfx') . '.' . $extension;
        file_put_contents($chemin, $contenu);

        return $chemin;
    }
}
