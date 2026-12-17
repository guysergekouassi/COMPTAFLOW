<?php

namespace Tests\Feature;

use App\Jobs\ImportCommitJob;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\ImportStaging;
use App\Models\PlanComptable;
use App\Models\User;
use App\Services\Import\MappingEcritures;
use App\Services\Import\PiecesAReunir;
use App\Services\Import\ResumeErreursImport;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Un import d'écritures sur lequel on peut compter sans nous :
 *
 *   - une faute de frappe sur la référence d'une ligne ne bloque plus le
 *     fichier : ses pièces, déséquilibrées seules, sont réunies (La Fabrique,
 *     BHOME, 08/12/2026) ;
 *   - le mapping est proposé d'office (dernier import, ou format standard
 *     dans l'ordre A, B, C…) ;
 *   - un mapping qui ne correspond pas au fichier est expliqué en clair ;
 *   - les erreurs de l'aperçu sont regroupées par cause, avec quoi faire.
 */
class ImportFiableTest extends TestCase
{
    use DatabaseTransactions;

    /** BQE 675 : la ligne de banque porte CHN°4428085 au lieu de CHN°4428086. */
    private function lignes(): array
    {
        return [
            ['240326', '675', 'BQE', 'CHN°4428086', '401000', 'Hallal center', '188800', '0', '', '0', ''],
            ['240326', '675', 'BQE', 'CHN°4428085', '521001', 'Hallal center', '0', '188800', '', '0', ''],
            // ailleurs, c'est le n° de pièce qui est mal saisi : la référence fait foi
            ['250326', '682', 'BQE', 'CHN°4428739', '401000', 'Appro', '7000', '0', '', '0', ''],
            ['250326', '683', 'BQE', 'CHN°4428739', '521001', 'Appro', '0', '7000', '', '0', ''],
            ['260326', '690', 'BQE', 'CHN°4428740', '401000', 'Appro', '9000', '0', '', '0', ''],
            ['260326', '691', 'BQE', 'CHN°4428740', '521001', 'Appro', '0', '9000', '', '0', ''],
        ];
    }

    public function test_deux_pieces_separees_par_une_faute_de_frappe_sont_reunies(): void
    {
        $pieces = [];
        PiecesAReunir::ajouter($pieces, 'BQE|REF_a|2026-03', 'BQE|2026-03', 188800, 0, '675', 'chn4428086');
        PiecesAReunir::ajouter($pieces, 'BQE|REF_b|2026-03', 'BQE|2026-03', 0, 188800, '675', 'chn4428085');
        PiecesAReunir::ajouter($pieces, 'BQE|REF_c|2026-03', 'BQE|2026-03', 500, 0, '700', 'chn1');

        $this->assertSame(['BQE|REF_b|2026-03' => 'BQE|REF_a|2026-03'], PiecesAReunir::reunir($pieces),
            'REF_c, que rien ne compense, reste seule et en erreur.');
    }

    public function test_limport_passe_malgre_la_faute_de_frappe(): void
    {
        $this->artisan('migrate');
        $user = User::factory()->create(['role' => 'admin']);
        $company = Company::create([
            'company_name' => 'LA FABRIQUE', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'fab@test.ci', 'user_id' => $user->id, 'account_digits' => 6,
        ]);
        $user->update(['company_id' => $company->id]);
        $exercice = ExerciceComptable::create([
            'company_id' => $company->id, 'user_id' => $user->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        CodeJournal::create(['company_id' => $company->id, 'user_id' => $user->id, 'code_journal' => 'BQE', 'intitule' => 'Banque', 'traitement_analytique' => 0]);
        foreach (['401000' => 'Fournisseurs', '521001' => 'Banque'] as $numero => $intitule) {
            PlanComptable::create(['company_id' => $company->id, 'user_id' => $user->id, 'numero_de_compte' => $numero, 'intitule' => $intitule]);
        }
        $import = ImportStaging::create([
            'batch_id' => 'F1', 'company_id' => $company->id, 'user_id' => $user->id, 'exercice_id' => $exercice->id,
            'source' => 'txt', 'type' => 'courant', 'file_name' => 'fabrique.txt', 'raw_data' => $this->lignes(),
            'mapping' => ['_header_index' => -1] + MappingEcritures::STANDARD, 'status' => 'pending',
        ]);

        // L'aperçu les montre réunies, sans erreur.
        $this->actingAs($user)->withSession(['current_company_id' => $company->id, 'current_exercice_id' => $exercice->id])
            ->get(route('admin.import.staging', $import->id))
            ->assertOk()
            ->assertSee('pièce(s) réunie(s)', false)
            ->assertSee('n° 675 (CHN°4428086) du 24/03/2026 + n° 675 (CHN°4428085) du 24/03/2026', false)
            ->assertDontSee('DÉSÉQUILIBRE PIÈCE');
        // Deuxième affichage, servi depuis le cache : la même information.
        $this->get(route('admin.import.staging', $import->id))->assertOk()->assertSee('pièce(s) réunie(s)', false);

        (new ImportCommitJob($import->id, $user->id))->handle();

        $import->refresh();
        $this->assertSame('committed', $import->status, (string) $import->error_log);
        $this->assertSame(1, data_get($import->metadata, 'commit_report.pieces_reunies'));
        $ecritures = EcritureComptable::withoutGlobalScopes()->where('company_id', $company->id)->orderBy('id')->get();
        $this->assertCount(6, $ecritures);
        $this->assertSame($ecritures[0]->n_saisie, $ecritures[1]->n_saisie, 'Les deux lignes de la pièce 675 forment une seule pièce.');
        $this->assertNotSame($ecritures[0]->n_saisie, $ecritures[2]->n_saisie);
    }

    public function test_le_format_standard_est_associe_dans_lordre(): void
    {
        $this->artisan('migrate');
        $import = ImportStaging::create([
            'batch_id' => 'F2', 'company_id' => 999001, 'user_id' => 1, 'source' => 'txt', 'type' => 'courant',
            'file_name' => 'f.txt', 'raw_data' => $this->lignes(), 'status' => 'pending',
        ]);

        $propose = MappingEcritures::proposer($import, -1);

        $this->assertSame(MappingEcritures::STANDARD, $propose['mapping']);
        $this->assertStringContainsString('format standard', $propose['origine']);

        // Le suivant reprend le mapping de celui-ci, même s'il a été modifié.
        $import->update(['mapping' => ['_header_index' => -1, 'compte' => '4', 'debit' => '6', 'credit' => '7', 'jour' => '0', 'journal' => '2', 'libelle' => '5', 'reference' => '']]);
        $suivant = ImportStaging::create([
            'batch_id' => 'F3', 'company_id' => 999001, 'user_id' => 1, 'source' => 'txt', 'type' => 'courant',
            'file_name' => 'g.txt', 'raw_data' => $this->lignes(), 'status' => 'pending',
        ]);
        $import->update(['status' => 'committed']);

        $repris = MappingEcritures::proposer($suivant, -1);
        $this->assertSame('', $repris['mapping']['reference']);
        $this->assertStringContainsString("import n° {$import->id}", $repris['origine']);
    }

    public function test_un_mapping_qui_ne_correspond_pas_au_fichier_est_explique(): void
    {
        $mauvais = ['jour' => '1', 'journal' => '2', 'compte' => '4', 'libelle' => '5', 'debit' => '3', 'credit' => '7'];

        $messages = MappingEcritures::controler($mauvais, $this->lignes(), -1);

        $this->assertContains('« Débit » est associé à la colonne D, qui contient « CHN°4428086 », « CHN°4428085 », « CHN°4428739 » : ce ne sont pas des montants. Choisissez la colonne des montants au débit.', $messages);
        $this->assertTrue(collect($messages)->contains(fn ($m) => str_starts_with($m, '« Date » est associé à la colonne B')));
        $this->assertSame([], MappingEcritures::controler(MappingEcritures::STANDARD, $this->lignes(), -1));
    }

    public function test_les_erreurs_sont_regroupees_par_cause_avec_quoi_faire(): void
    {
        $resume = ResumeErreursImport::construire([
            ['index' => 4, 'status' => 'error', 'errors' => ['Compte inconnu : 601999']],
            ['index' => 7, 'status' => 'error', 'errors' => ['Compte inconnu : 601998']],
            ['index' => 9, 'status' => 'error', 'errors' => ['Journal inconnu : XYZ']],
            ['index' => 11, 'status' => 'error', 'errors' => ["Analytique : Axe analytique inconnu : 1, et Section analytique inconnue : 944 (créez-la d'abord dans Analytique > Sections)"]],
            ['index' => 12, 'status' => 'error', 'errors' => ["Analytique : Axe analytique inconnu : 1, et Section analytique inconnue : 928 (créez-la d'abord dans Analytique > Sections)"]],
            ['index' => 10, 'status' => 'valid', 'errors' => []],
        ], MappingEcritures::STANDARD);

        $this->assertSame('Compte inconnu', $resume[0]['cause']);
        $this->assertSame(2, $resume[0]['nombre']);
        $this->assertSame(['601999', '601998'], $resume[0]['valeurs']);
        $this->assertSame([5, 8], $resume[0]['lignes']);
        $this->assertStringContainsString('colonne E', $resume[0]['conseil']);
        $this->assertSame('Section analytique introuvable', $resume[1]['cause'], 'Une seule cause pour toutes les sections manquantes.');
        $this->assertSame(['944', '928'], $resume[1]['valeurs']);
        $this->assertSame('Journal inconnu', $resume[2]['cause']);
    }
}
