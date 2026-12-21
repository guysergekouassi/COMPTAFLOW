<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminConfigController;
use App\Jobs\ImportCommitJob;
use App\Models\Company;
use App\Models\ImportStaging;
use App\Models\PlanComptable;
use App\Models\PlanTiers;
use App\Models\User;
use App\Services\Import\MessagesImport;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

/**
 * Import : le fichier commence directement par les données (pas de ligne de
 * titres), et chaque erreur dit quelle ligne, quelle colonne et quoi faire,
 * au lieu d'un message technique.
 */
class ImportMessagesClairsTest extends TestCase
{
    use DatabaseTransactions;

    private Company $dossier;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        Cache::flush();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->dossier = Company::create([
            'company_name' => 'HOTEL TEST', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'hotel' . uniqid() . '@test.ci',
            'user_id' => $this->admin->id, 'tier_digits' => 8, 'account_digits' => 6,
        ]);
        $this->admin->update(['company_id' => $this->dossier->id]);
    }

    private function importer(array $lignes): ImportStaging
    {
        return ImportStaging::create([
            'company_id' => $this->dossier->id, 'user_id' => $this->admin->id,
            'type' => 'tiers', 'status' => 'pending', 'source' => 'test',
            'raw_data' => $lignes,
            // Pas de ligne de titres : -1, comme le détermine l'écran de correspondance.
            'mapping' => ['_header_index' => -1, 'numero_de_tiers' => 0, 'intitule' => 1, 'compte_general' => 2],
        ]);
    }

    private function apercu(ImportStaging $import): array
    {
        Auth::setUser($this->admin);
        Session::put('current_company_id', $this->dossier->id);
        return app(AdminConfigController::class)->importStaging($import->id, true)['rowsWithStatus'];
    }

    private function fournisseurs(): void
    {
        PlanComptable::create([
            'company_id' => $this->dossier->id, 'user_id' => $this->admin->id,
            'numero_de_compte' => '401000', 'intitule' => 'FOURNISSEURS',
        ]);
    }

    public function test_un_fichier_sans_titres_est_importe_des_la_premiere_ligne(): void
    {
        $this->fournisseurs();
        $import = $this->importer([
            ['401001', 'FOURNISSEUR ALPHA', '401000'],
            ['401002', 'FOURNISSEUR BETA', '401000'],
        ]);

        $rows = $this->apercu($import);
        $this->assertCount(2, $rows);
        $this->assertSame(['valid', 'valid'], array_column($rows, 'status'));

        (new ImportCommitJob($import->id, $this->admin->id))->handle();
        $this->assertSame(2, PlanTiers::withoutGlobalScopes()->where('company_id', $this->dossier->id)->count());
    }

    public function test_une_ligne_de_titres_est_signalee_avec_quoi_faire(): void
    {
        $this->fournisseurs();
        $rows = $this->apercu($this->importer([
            ['N° tiers', 'Intitulé', 'Compte collectif'],
            ['401001', 'FOURNISSEUR ALPHA', '401000'],
        ]));

        $this->assertSame('error', $rows[0]['status']);
        $this->assertSame(
            ["Cette ligne contient des titres de colonnes (« N° tiers », « Intitulé », « Compte collectif »), pas des données. "
            . "Le fichier doit commencer directement par les tiers : supprimez cette ligne."],
            $rows[0]['errors']
        );
        $this->assertSame('valid', $rows[1]['status']);
    }

    public function test_un_intitule_vide_nomme_la_colonne(): void
    {
        $this->fournisseurs();
        $rows = $this->apercu($this->importer([['401001', '', '401000']]));

        $this->assertStringContainsString(
            'La colonne B (Intitulé) est vide : complétez le nom du tiers ou supprimez la ligne.',
            implode(' ', $rows[0]['errors'])
        );
    }

    public function test_un_numero_sans_categorie_dit_quoi_mettre(): void
    {
        $this->fournisseurs();
        $rows = $this->apercu($this->importer([['ALPHA', 'MAISON ALPHA', '']]));

        $this->assertStringContainsString(
            "La colonne A (N° tiers) contient « ALPHA », qui ne dit pas s'il s'agit d'un fournisseur ou d'un client : "
            . 'mettez un numéro qui commence par 40 (fournisseur) ou 41 (client), ou remplissez le compte collectif.',
            implode(' ', $rows[0]['errors'])
        );
    }

    public function test_l_enregistrement_numerote_les_lignes_comme_le_fichier(): void
    {
        // Aperçu valide, puis le compte collectif disparaît avant
        // l'enregistrement : chaque ligne échoue.
        $this->fournisseurs();
        $import = $this->importer([
            ['401001', 'FOURNISSEUR ALPHA', '401000'],
            ['401002', 'FOURNISSEUR BETA', '401000'],
        ]);
        $this->assertSame(['valid', 'valid'], array_column($this->apercu($import), 'status'));
        PlanComptable::withoutGlobalScopes()->where('company_id', $this->dossier->id)->delete();

        (new ImportCommitJob($import->id, $this->admin->id))->handle();

        $log = $import->fresh()->error_log;
        $this->assertStringStartsWith('Ligne 1 : ', $log);
        $this->assertStringContainsString("\nLigne 2 : ", $log);
        $this->assertStringNotContainsString('Ligne 0', $log);
    }

    public function test_les_erreurs_techniques_sont_traduites(): void
    {
        $doublon = new \PDOException("SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '40100001-12' for key 'plan_tiers_numero_de_tiers_company_id_unique'");
        $this->assertSame(
            'Ligne 4 : le numéro « 40100001 » existe déjà dans ce dossier. Changez ce numéro ou supprimez la ligne du fichier.',
            MessagesImport::depuisException($doublon, 4)
        );

        $long = new \PDOException("SQLSTATE[22001]: String data, right truncated: 1406 Data too long for column 'intitule' at row 1");
        $this->assertSame(
            'Ligne 7 : le texte de la colonne Intitulé est trop long. Raccourcissez-le (255 caractères au plus).',
            MessagesImport::depuisException($long, 7)
        );

        $inconnue = new \TypeError('Argument #1 ($x) must be of type string, null given');
        $this->assertStringNotContainsString('must be of type', MessagesImport::depuisException($inconnue, 2));

        $this->assertStringNotContainsString('SQLSTATE', MessagesImport::erreurGenerale(1113));
    }

    public function test_un_intitule_qui_contient_un_mot_de_titre_n_est_pas_une_ligne_de_titres(): void
    {
        $this->assertFalse(MessagesImport::estUneLigneDeTitres(['FRSGENERALE', 'SOCIETE GENERALE', 'NOMADE']));
        $this->assertTrue(MessagesImport::estUneLigneDeTitres(['Numéro', 'Intitulé', 'Type']));
        $this->assertSame('AA', MessagesImport::lettre(26));
    }
}
