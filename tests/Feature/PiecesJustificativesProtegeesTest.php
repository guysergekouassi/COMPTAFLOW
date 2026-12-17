<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\User;
use App\Support\PieceJustificative;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Pièces justificatives des écritures.
 *
 * Avant : n'importe quel fichier (un .php compris) était accepté et déposé
 * tel quel dans public/justificatifs, sous un nom devinable, donc exécutable
 * et lisible par n'importe qui sur Internet.
 *
 * Maintenant : PDF et images seulement (contenu ET extension), 10 Mo au plus,
 * rangés hors du dossier public, dans le dossier de la société, sous un nom
 * aléatoire, et servis par une route qui vérifie l'accès à la société.
 */
class PiecesJustificativesProtegeesTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $societe;
    private Company $autre;
    private ExerciceComptable $exercice;
    private CodeJournal $journal;
    private PlanComptable $c601;
    private PlanComptable $c401;

    /** @var string[] fichiers créés par le test, supprimés à la fin */
    private array $aNettoyer = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->societe = Company::create(['company_name' => 'SOC A', 'activity' => 'Test', 'juridique_form' => 'SA', 'email_adresse' => 'a@test.ci', 'user_id' => $this->admin->id]);
        $this->admin->update(['company_id' => $this->societe->id]);

        $proprietaireB = User::factory()->create(['role' => 'admin']);
        $this->autre = Company::create(['company_name' => 'SOC B', 'activity' => 'Test', 'juridique_form' => 'SA', 'email_adresse' => 'b@test.ci', 'user_id' => $proprietaireB->id]);

        $this->exercice = ExerciceComptable::create([
            'company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        $this->journal = CodeJournal::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'code_journal' => 'ACH', 'intitule' => 'Achats', 'type' => 'Achats', 'traitement_analytique' => 0]);
        $this->c601 = PlanComptable::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'numero_de_compte' => '601100', 'intitule' => 'Achats']);
        $this->c401 = PlanComptable::create(['company_id' => $this->societe->id, 'user_id' => $this->admin->id, 'numero_de_compte' => '401100', 'intitule' => 'Fournisseurs']);
    }

    protected function tearDown(): void
    {
        foreach ($this->aNettoyer as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
        foreach (glob(storage_path('app/private/justificatifs/' . $this->societe->id . '/*')) ?: [] as $f) {
            @unlink($f);
        }
        @rmdir(storage_path('app/private/justificatifs/' . $this->societe->id));

        parent::tearDown();
    }

    /** Un vrai fichier temporaire : le type est lu dans le contenu. */
    private function fichier(string $nomEnvoye, string $contenu): UploadedFile
    {
        $chemin = tempnam(sys_get_temp_dir(), 'pj');
        file_put_contents($chemin, $contenu);
        $this->aNettoyer[] = $chemin;

        return new UploadedFile($chemin, $nomEnvoye, null, null, true);
    }

    private function pdf(string $nom = 'facture.pdf'): UploadedFile
    {
        return $this->fichier($nom, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
    }

    private function lignes(string $n = 'P1'): array
    {
        $base = ['date' => '2026-03-01', 'n_saisie' => $n, 'description_operation' => 'Achat', 'reference_piece' => 'F-1',
            'code_journal_id' => $this->journal->id, 'exercices_comptables_id' => $this->exercice->id, 'plan_analytique' => 0];

        return [
            $base + ['plan_comptable_id' => $this->c601->id, 'debit' => 1000.50, 'credit' => 0],
            $base + ['plan_comptable_id' => $this->c401->id, 'debit' => 0, 'credit' => 1000.50],
        ];
    }

    private function sessionSociete(): array
    {
        return ['current_company_id' => $this->societe->id, 'current_exercice_id' => $this->exercice->id];
    }

    private function fichiersPublics(): array
    {
        return glob(public_path('justificatifs/*')) ?: [];
    }

    public function test_un_script_php_est_refuse_et_rien_n_arrive_dans_public(): void
    {
        $avant = $this->fichiersPublics();

        foreach ([
            $this->fichier('shell.php', '<?php echo "pirate"; ?>'),
            $this->fichier('facture.pdf', '<?php system($_GET["c"]); ?>'),   // script déguisé en PDF
            $this->fichier('photo.php.jpg', '<?php phpinfo(); ?>'),
            $this->pdf('facture.phtml'),                                      // vrai PDF, extension de script
            $this->fichier('page.html', '<html><script>alert(1)</script></html>'),
        ] as $fichier) {
            $reponse = $this->actingAs($this->admin)->withSession($this->sessionSociete())
                ->post('/accounting_entry_real', ['ecritures' => json_encode($this->lignes()), 'piece_justificatif' => $fichier]);

            $reponse->assertStatus(422);
            $this->assertStringContainsString('PDF ou une image', (string) $reponse->json('error'));
        }

        $this->assertSame($avant, $this->fichiersPublics(), 'Aucun fichier ne doit arriver dans public/justificatifs.');
        $this->assertSame(0, EcritureComptable::withoutGlobalScopes()->where('company_id', $this->societe->id)->count());
    }

    public function test_une_piece_trop_lourde_est_refusee(): void
    {
        $lourde = UploadedFile::fake()->create('gros.pdf', PieceJustificative::TAILLE_MAX_KO + 1, 'application/pdf');

        $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->post('/accounting_entry_real', ['ecritures' => json_encode($this->lignes()), 'piece_justificatif' => $lourde])
            ->assertStatus(422)
            ->assertJsonPath('error', 'La pièce justificative ne doit pas dépasser 10 Mo.');
    }

    public function test_un_pdf_est_range_hors_de_public_et_servi_par_la_route_authentifiee(): void
    {
        $avant = $this->fichiersPublics();

        $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->post('/accounting_entry_real', ['ecritures' => json_encode($this->lignes()), 'piece_justificatif' => $this->pdf('Facture client.pdf')])
            ->assertOk()->assertJsonPath('success', true);

        $this->assertSame($avant, $this->fichiersPublics());

        $ecriture = EcritureComptable::withoutGlobalScopes()->where('company_id', $this->societe->id)->firstOrFail();
        $chemin = $ecriture->piece_justificatif;
        $this->assertMatchesRegularExpression('#^private/justificatifs/' . $this->societe->id . '/[A-Za-z0-9]{40}\.pdf$#', $chemin,
            'Nom aléatoire, dossier de la société, extension tirée du contenu.');
        $this->assertFileExists(storage_path('app/' . $chemin));
        $this->assertStringNotContainsString('Facture', $chemin);

        // L'écran pointe sur la route authentifiée…
        $this->assertSame(route('ecriture.justificatif', $ecriture->id), PieceJustificative::url($ecriture));

        // … qui sert le fichier à l'utilisateur de la société.
        $reponse = $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->get(route('ecriture.justificatif', $ecriture->id));
        $reponse->assertOk();
        $this->assertSame('application/pdf', $reponse->headers->get('Content-Type'));
        $this->assertSame('nosniff', $reponse->headers->get('X-Content-Type-Options'));
    }

    public function test_une_image_png_est_acceptee_et_servie_comme_image(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->post('/accounting_entry_real', ['ecritures' => json_encode($this->lignes()), 'piece_justificatif' => $this->fichier('scan.png', $png)])
            ->assertOk();

        $ecriture = EcritureComptable::withoutGlobalScopes()->where('company_id', $this->societe->id)->firstOrFail();
        $this->assertStringEndsWith('.png', $ecriture->piece_justificatif);

        $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->get(route('ecriture.justificatif', $ecriture->id))
            ->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_sans_connexion_ou_sans_acces_a_la_societe_la_piece_est_refusee(): void
    {
        $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->post('/accounting_entry_real', ['ecritures' => json_encode($this->lignes()), 'piece_justificatif' => $this->pdf()])
            ->assertOk();
        $ecriture = EcritureComptable::withoutGlobalScopes()->where('company_id', $this->societe->id)->firstOrFail();

        // Déconnecté : renvoyé à la connexion.
        auth()->logout();
        $this->flushSession();
        $this->get(route('ecriture.justificatif', $ecriture->id))->assertRedirect(route('login'));

        // Connecté, mais sans aucun lien avec la société A, en forçant la
        // société dans la session : refusé (la session est ramenée à sa propre
        // société, où l'écriture n'existe pas).
        $etranger = User::factory()->create(['role' => 'admin', 'company_id' => $this->autre->id]);
        $this->assertContains($this->actingAs($etranger)->withSession($this->sessionSociete())
            ->get(route('ecriture.justificatif', $ecriture->id))->status(), [403, 404]);

        // Depuis sa propre société : l'écriture de A n'existe pas pour lui.
        $this->actingAs($etranger)->withSession(['current_company_id' => $this->autre->id])
            ->get(route('ecriture.justificatif', $ecriture->id))
            ->assertNotFound();
    }

    public function test_une_ecriture_ne_peut_pas_pointer_sur_la_piece_d_une_autre_societe(): void
    {
        // La pièce rangée dans le dossier de A…
        $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->post('/accounting_entry_real', ['ecritures' => json_encode($this->lignes()), 'piece_justificatif' => $this->pdf()])
            ->assertOk();
        $cheminA = EcritureComptable::withoutGlobalScopes()->where('company_id', $this->societe->id)->value('piece_justificatif');

        // … recopiée (par un brouillon trafiqué, par exemple) sur une écriture de B.
        $proprietaireB = User::find($this->autre->user_id);
        $exerciceB = ExerciceComptable::create([
            'company_id' => $this->autre->id, 'user_id' => $proprietaireB->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        $journalB = CodeJournal::create(['company_id' => $this->autre->id, 'user_id' => $proprietaireB->id, 'code_journal' => 'OD', 'intitule' => 'OD', 'traitement_analytique' => 0]);
        $compteB = PlanComptable::create(['company_id' => $this->autre->id, 'user_id' => $proprietaireB->id, 'numero_de_compte' => '601100', 'intitule' => 'Achats']);
        $ecritureB = EcritureComptable::withoutGlobalScopes()->create([
            'company_id' => $this->autre->id, 'user_id' => $proprietaireB->id, 'n_saisie' => 'B1', 'date' => '2026-03-01',
            'description_operation' => 'Piège', 'code_journal_id' => $journalB->id, 'exercices_comptables_id' => $exerciceB->id,
            'plan_comptable_id' => $compteB->id, 'debit' => 1, 'credit' => 0, 'statut' => 'approved',
            'piece_justificatif' => $cheminA,
        ]);

        $this->actingAs($proprietaireB)->withSession(['current_company_id' => $this->autre->id])
            ->get(route('ecriture.justificatif', $ecritureB->id))
            ->assertForbidden();
    }

    public function test_les_anciennes_pieces_publiques_restent_accessibles(): void
    {
        $ancienne = new EcritureComptable(['piece_justificatif' => '1768302748_facture1.jpg']);
        $ancienne->id = 99;
        $this->assertSame(asset('justificatifs/1768302748_facture1.jpg'), PieceJustificative::url($ancienne));

        $avecDossier = new EcritureComptable(['piece_justificatif' => 'justificatifs/1700000000_x.pdf']);
        $this->assertSame(asset('justificatifs/1700000000_x.pdf'), PieceJustificative::url($avecDossier));

        // Le dossier public garde son .htaccess qui empêche toute exécution.
        $htaccess = file_get_contents(public_path('justificatifs/.htaccess'));
        $this->assertStringContainsString('php_flag engine off', $htaccess);
        $this->assertStringContainsString('RemoveHandler .php', $htaccess);
        $this->assertStringContainsString('pdf|jpe?g|png|webp|gif', $htaccess);
    }

    public function test_brouillon_avec_script_refuse(): void
    {
        $avant = $this->fichiersPublics();

        $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->post('/api/brouillons', ['ecritures' => json_encode($this->lignes()), 'piece_justificatif' => $this->fichier('x.php', '<?php echo 1;')])
            ->assertStatus(422);

        $this->assertSame($avant, $this->fichiersPublics());
        $this->assertSame(0, \App\Models\Brouillon::withoutGlobalScopes()->where('company_id', $this->societe->id)->count());
    }

    public function test_brouillon_avec_pdf_range_hors_de_public(): void
    {
        $this->actingAs($this->admin)->withSession($this->sessionSociete())
            ->post('/api/brouillons', ['ecritures' => json_encode($this->lignes()), 'piece_justificatif' => $this->pdf()])
            ->assertOk()->assertJsonPath('success', true);

        $chemin = \App\Models\Brouillon::withoutGlobalScopes()->where('company_id', $this->societe->id)->value('piece_justificatif');
        $this->assertStringStartsWith('private/justificatifs/' . $this->societe->id . '/', $chemin);
        $this->assertFileExists(storage_path('app/' . $chemin));
    }
}
