<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\User;
use App\Services\Liasse\DossierLiasse;
use App\Services\Liasse\LiasseSyscohada;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Liasse fiscale SN / SMT : bilan calculé depuis la balance (comptes numériques
 * compris), équilibre actif / passif, pages, PDF et dépôt des états 301 / 302.
 */
class LiasseSyscohadaTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $entreprise;
    private ExerciceComptable $exercice;
    private int $journal;
    private int $piece = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->entreprise = Company::create([
            'company_name' => 'TEST LIASSE', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'liasse@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 8,
        ]);
        $this->admin->update(['company_id' => $this->entreprise->id]);
        $this->exercice = ExerciceComptable::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        $this->journal = CodeJournal::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'code_journal' => 'OD', 'intitule' => 'OD', 'traitement_analytique' => 0])->id;
    }

    /** Une pièce équilibrée : [numéro => [débit, crédit]]. */
    private function piece(array $lignes): void
    {
        $this->piece++;
        foreach ($lignes as $numero => [$debit, $credit]) {
            $compte = PlanComptable::firstOrCreate(
                ['company_id' => $this->entreprise->id, 'numero_de_compte' => (string) $numero],
                ['intitule' => 'Compte ' . $numero, 'user_id' => $this->admin->id]
            );
            EcritureComptable::create([
                'date' => '2026-03-01', 'n_saisie' => 'P' . $this->piece, 'description_operation' => 'Test', 'reference_piece' => 'R' . $this->piece,
                'plan_comptable_id' => $compte->id, 'code_journal_id' => $this->journal, 'debit' => $debit, 'credit' => $credit,
                'plan_analytique' => 0, 'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id,
                'exercices_comptables_id' => $this->exercice->id, 'statut' => 'approved',
            ]);
        }
    }

    private function jeuDeDonnees(): void
    {
        $this->piece(['52110000' => [10000000, 0], '10130000' => [0, 10000000]]);   // capital
        $this->piece(['52110000' => [30000000, 0], '16210000' => [0, 30000000]]);   // emprunt
        $this->piece(['24410000' => [15000000, 0], '52110000' => [0, 15000000]]);   // matériel
        $this->piece(['68130000' => [3000000, 0], '28440000' => [0, 3000000]]);     // dotation
        $this->piece(['41110000' => [50000000, 0], '70110000' => [0, 50000000]]);   // ventes
        $this->piece(['60110000' => [20000000, 0], '40110000' => [0, 20000000]]);   // achats
        $this->piece(['31110000' => [5000000, 0], '60310000' => [0, 5000000]]);     // stock final
        $this->piece(['57110000' => [1000000, 0], '41110000' => [0, 1000000]]);     // encaissement caisse
    }

    private function sess(): array
    {
        return ['current_company_id' => $this->entreprise->id, 'current_exercice_id' => $this->exercice->id];
    }

    public function test_bilan_depuis_la_balance_est_equilibre(): void
    {
        $this->jeuDeDonnees();
        $s = app(LiasseSyscohada::class);
        $b = $s->bilan($this->exercice, $this->entreprise->id);

        // Des numéros de compte entièrement numériques deviennent des clés entières en PHP :
        // ils doivent quand même être rattachés (capital, emprunt, charges hors bilan).
        $this->assertSame([], $b['nonRattaches']);
        $this->assertEquals(10000000, $b['passif']['CA']['net']);
        $this->assertEquals(30000000, $b['passif']['DA']['net']);
        $this->assertEquals(15000000, $b['actif']['AM']['brut']);
        $this->assertEquals(3000000, $b['actif']['AM']['amort']);
        $this->assertEquals(12000000, $b['actif']['AM']['net']);
        $this->assertEquals(5000000, $b['actif']['BB']['net']);
        $this->assertEquals(49000000, $b['actif']['BI']['net']);
        $this->assertEquals(20000000, $b['passif']['DJ']['net']);
        // Résultat : 50 − 20 + 5 − 3 = 32 M.
        $this->assertEquals(32000000, $b['passif']['CJ']['net']);
        $this->assertEquals($b['actif']['BZ']['net'], $b['passif']['DZ']['net']);
        $this->assertEquals(92000000, $b['actif']['BZ']['net']);
    }

    public function test_pages_pdf_et_etat_301_depose(): void
    {
        Storage::fake('local');
        $this->jeuDeDonnees();

        foreach (['sn' => 'Actif = Passif', 'smt' => 'Système minimal de trésorerie'] as $regime => $texte) {
            $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/' . $regime)
                ->assertOk()->assertSee($texte, false)->assertSee('Pages téléchargées', false);
        }

        // Sans 301 / 302 : intercalaires et fichiers sautés.
        $d = app(DossierLiasse::class)->construire($this->entreprise, $this->exercice, 'sn');
        $sautes = collect($d['pages'])->reject(fn ($p) => $p['inclus'])->pluck('code')->all();
        $this->assertEqualsCanonicalizing(['GARDE_301', 'ETAT_301', 'GARDE_302', 'ETAT_302'], $sautes);

        $pdf = $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/sn/pdf?couleur=nb');
        $pdf->assertOk();
        $this->assertStringContainsString('pdf', $pdf->headers->get('content-type'));
        $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/sn/pdf?page=BILAN_ACTIF')->assertOk();

        // Dépôt d'un état 301 : l'intercalaire 301 et le fichier entrent dans la liasse, 302 reste sauté.
        $fichier = UploadedFile::fake()->createWithContent('etat301.pdf', $this->pdfMinimal());
        $this->actingAs($this->admin)->withSession($this->sess())
            ->post('/reporting/liasse/sn/annexe/301', ['fichier' => $fichier])
            ->assertRedirect();
        $d = app(DossierLiasse::class)->construire($this->entreprise, $this->exercice, 'sn');
        $pages = collect($d['pages'])->keyBy('code');
        $this->assertTrue($pages['GARDE_301']['inclus']);
        $this->assertTrue($pages['ETAT_301']['inclus']);
        $this->assertFalse($pages['GARDE_302']['inclus']);
        $this->assertNull($pages['GARDE_302']['numero_imprime'] ?? null);

        // Retrait.
        $this->actingAs($this->admin)->withSession($this->sess())
            ->delete('/reporting/liasse/sn/annexe/301')->assertRedirect();
        $d = app(DossierLiasse::class)->construire($this->entreprise, $this->exercice, 'sn');
        $this->assertFalse(collect($d['pages'])->keyBy('code')['ETAT_301']['inclus']);
    }

    public function test_autre_entreprise_refusee_pour_un_exercice_etranger(): void
    {
        $autre = User::factory()->create(['role' => 'admin']);
        $societe = Company::create([
            'company_name' => 'AUTRE', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'autre@test.ci', 'user_id' => $autre->id, 'account_digits' => 8,
        ]);
        $autre->update(['company_id' => $societe->id]);
        // L'exercice de TEST LIASSE en session ne doit pas être utilisé pour AUTRE.
        $r = $this->actingAs($autre)->withSession(['current_company_id' => $societe->id, 'current_exercice_id' => $this->exercice->id])
            ->get('/reporting/liasse/sn');
        $this->assertNotEquals(500, $r->status());
        $r->assertDontSee('TEST LIASSE', false);
    }

    private function pdfMinimal(): string
    {
        $m = new \Mpdf\Mpdf(['tempDir' => storage_path('app/mpdf')]);
        $m->WriteHTML('<p>Etat 301</p>');
        $m->AddPage();
        $m->WriteHTML('<p>suite</p>');

        return $m->Output('', 'S');
    }
}
