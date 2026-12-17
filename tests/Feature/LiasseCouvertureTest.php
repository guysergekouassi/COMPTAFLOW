<?php

namespace Tests\Feature;

use App\Http\Controllers\Reporting\LiasseFiscaleController;
use App\Models\Company;
use App\Models\ExerciceComptable;
use App\Models\User;
use App\Services\Liasse\DossierLiasse;
use App\Services\Liasse\IdentificationEntreprise;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Couverture de la liasse (SN et SMT) : cadre de l'expéditeur repris de la
 * couverture déposée, rempli depuis l'identification fiscale partagée et
 * modifiable sur la feuille.
 */
class LiasseCouvertureTest extends TestCase
{
    use DatabaseTransactions;

    private const LIBELLES = ['EXERCICE :', 'EXPÉDITEUR', 'RAISON SOCIALE :', 'SIGLE USUEL :', 'COMPTE CONTRIBUABLE N° :', 'ADRESSE :', 'COMMUNE :', 'TÉLÉPHONE :', 'CENTRE D&#039;IMPÔTS DE RATTACHEMENT :'];
    private const CHAMPS = ['ident.denomination', 'ident.sigle', 'ident.ncc', 'ident.adresse', 'ident.commune', 'ident.telephone', 'ident.centre_depot'];

    private User $admin;
    private Company $entreprise;
    private ExerciceComptable $exercice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->entreprise = Company::create([
            'company_name' => "EL'MA", 'activity' => 'Commerce', 'juridique_form' => 'SARL',
            'email_adresse' => 'elma@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 8,
        ]);
        $this->admin->update(['company_id' => $this->entreprise->id]);
        $this->exercice = ExerciceComptable::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2025',
            'date_debut' => '2025-01-01', 'date_fin' => '2025-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        app(IdentificationEntreprise::class)->enregistrer($this->entreprise, [
            'sigle' => 'ELM', 'ncc' => '2403416B', 'adresse' => 'Rue des jardins, II Plateaux',
            'commune' => 'COCODY', 'telephone' => '05 66 28 28 28', 'centre_depot' => 'II PLATEAUX DJIBI',
        ]);
    }

    private function couverture(string $regime, bool $pdf): string
    {
        $d = app(DossierLiasse::class)->construire($this->entreprise->fresh(), $this->exercice, $regime);
        $page = collect($d['pages'])->firstWhere('code', 'COUVERTURE');
        $this->assertNotNull($page);
        if ($pdf) {
            return view('reporting.liasse.pdf', ['d' => $d, 'nf' => LiasseFiscaleController::formateur(), 'feuilles' => [$page], 'mono' => false, 'pdf' => true])->render();
        }

        return view('reporting.liasse.feuille', ['p' => $page, 'd' => $d, 'nf' => LiasseFiscaleController::formateur()])->render();
    }

    public function test_couverture_sn_et_smt_reprend_tous_les_champs_de_l_expediteur(): void
    {
        foreach (['sn' => 'LIASSE SYSTEME NORMAL', 'smt' => 'LIASSE SYSTÈME MINIMAL DE TRÉSORERIE'] as $regime => $titre) {
            $html = $this->couverture($regime, false);
            $this->assertStringContainsString($titre, $html);
            foreach (self::LIBELLES as $libelle) {
                $this->assertStringContainsString($libelle, $html, "$regime : $libelle");
            }
            // Chaque zone se saisit sur la feuille.
            foreach (self::CHAMPS as $champ) {
                $this->assertStringContainsString('data-champ="' . $champ . '"', $html, "$regime : $champ");
            }
            foreach (['2025', 'EL&#039;MA', 'ELM', '2403416B', 'COCODY', '05 66 28 28 28', 'II PLATEAUX DJIBI'] as $valeur) {
                $this->assertStringContainsString($valeur, $html, "$regime : $valeur");
            }
        }
    }

    public function test_couverture_pdf_sans_zone_de_saisie(): void
    {
        $html = $this->couverture('smt', true);
        $this->assertStringContainsString('CENTRE D&#039;IMPÔTS DE RATTACHEMENT :', $html);
        $this->assertStringContainsString('II PLATEAUX DJIBI', $html);
        $this->assertStringContainsString('COCODY', $html);
        $this->assertStringNotContainsString('contenteditable', $html);
        $this->assertStringNotContainsString('lf-ed', $html);
    }

    public function test_saisie_sur_la_couverture_synchronise_identification_et_parametres(): void
    {
        $champ = fn ($c, $v) => $this->actingAs($this->admin)
            ->withSession(['current_company_id' => $this->entreprise->id, 'current_exercice_id' => $this->exercice->id])
            ->postJson('/reporting/liasse/sn/champ', ['champ' => $c, 'valeur' => $v]);

        $champ('ident.commune', 'YOPOUGON')->assertOk()->assertJson(['ok' => true, 'valeur' => 'YOPOUGON']);
        $champ('ident.centre_depot', 'CME ABIDJAN NORD')->assertOk();
        $champ('ident.sigle', 'EM')->assertOk();
        $champ('ident.telephone', '07 00 00 00 00')->assertOk();

        $e = $this->entreprise->fresh();
        $this->assertSame('YOPOUGON', $e->commune);
        $this->assertSame('CME ABIDJAN NORD', $e->rattachement_dgi);
        $this->assertSame('07 00 00 00 00', $e->phone_number);
        $ident = app(IdentificationEntreprise::class)->lire($e);
        $this->assertSame('EM', $ident['sigle']);
        $this->assertSame('YOPOUGON', $ident['commune']);

        // Même valeur sur la page de garde et dans le formulaire des Paramètres.
        $d = app(DossierLiasse::class)->construire($e, $this->exercice, 'sn');
        $garde = view('reporting.liasse.feuille', ['p' => collect($d['pages'])->firstWhere('code', 'GARDE'), 'd' => $d, 'nf' => LiasseFiscaleController::formateur()])->render();
        $this->assertStringContainsString('CME ABIDJAN NORD', $garde);
        $this->assertStringContainsString('>EM<', $garde);
        $form = view('parametres.partials.identification_fiscale', ['company' => $e])->render();
        $this->assertStringContainsString('name="commune"', $form);
        $this->assertStringContainsString('value="YOPOUGON"', $form);
        $this->assertStringContainsString('Centre des impôts de rattachement', $form);
    }

    public function test_formulaire_des_parametres_enregistre_la_commune(): void
    {
        $this->actingAs($this->admin)
            ->withSession(['current_company_id' => $this->entreprise->id, 'current_exercice_id' => $this->exercice->id])
            ->post(route('parametres.identification_fiscale.enregistrer'), ['commune' => 'ABOBO', 'retour' => url('/')])
            ->assertRedirect();
        $this->assertSame('ABOBO', $this->entreprise->fresh()->commune);
        $this->assertSame('ABOBO', app(IdentificationEntreprise::class)->lire($this->entreprise->fresh())['commune']);
    }
}
