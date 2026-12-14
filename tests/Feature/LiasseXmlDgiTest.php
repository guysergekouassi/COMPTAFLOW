<?php

namespace Tests\Feature;

use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\User;
use App\Services\Liasse\DossierLiasse;
use App\Services\Liasse\XmlDgi;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Fichier XML de télédéclaration (EDI e-impots) : enveloppe et règles du classeur
 * LIASSE-DGI.xlsm, valeurs identiques à la liasse, blocages, historique et cloisonnement.
 */
class LiasseXmlDgiTest extends TestCase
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
        Storage::fake(DossierLiasse::DISQUE);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->entreprise = Company::create([
            'company_name' => 'TEST XML', 'activity' => 'Négoce', 'juridique_form' => 'SARL',
            'email_adresse' => 'xml@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 8,
        ]);
        $this->admin->update(['company_id' => $this->entreprise->id]);
        $this->exercice = ExerciceComptable::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        $this->journal = CodeJournal::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'code_journal' => 'OD', 'intitule' => 'OD', 'traitement_analytique' => 0])->id;

        $this->piece(['52110000' => [10000000, 0], '10130000' => [0, 10000000]]);   // capital
        $this->piece(['52110000' => [30000000, 0], '16210000' => [0, 30000000]]);   // emprunt
        $this->piece(['24410000' => [15000000, 0], '52110000' => [0, 15000000]]);   // matériel
        $this->piece(['68130000' => [3000000, 0], '28440000' => [0, 3000000]]);     // dotation
        $this->piece(['41110000' => [50000000, 0], '70110000' => [0, 50000000]]);   // ventes
        $this->piece(['60110000' => [20000000, 0], '40110000' => [0, 20000000]]);   // achats
        $this->piece(['31110000' => [5000000, 0], '60310000' => [0, 5000000]]);     // stock final
        $this->piece(['57110000' => [1000000, 0], '41110000' => [0, 1000000]]);     // encaissement caisse
    }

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

    private function sess(): array
    {
        return ['current_company_id' => $this->entreprise->id, 'current_exercice_id' => $this->exercice->id];
    }

    private function champ(string $champ, ?string $valeur, string $regime = 'sn'): void
    {
        $this->actingAs($this->admin)->withSession($this->sess())
            ->postJson('/reporting/liasse/' . $regime . '/champ', ['champ' => $champ, 'valeur' => $valeur])->assertOk();
    }

    /** Identification et saisies obligatoires renseignées : plus rien ne bloque. */
    private function completer(string $regimeFiscal = '1'): void
    {
        foreach ([
            'ident.ncc' => '1216629H', 'ident.ntd' => 'TD12345', 'ident.adresse' => 'Cocody, Abidjan', 'ident.centre_depot' => 'CME Abidjan',
            'ident.code_activite' => '4690', 'ident.activite' => 'Négoce', 'ident.forme_juridique' => '03', 'ident.regime_fiscal' => $regimeFiscal,
            'ident.signataire' => 'KOUASSI Aya', 'ident.qualite_signataire' => 'Gérante', 'saisie.date_signature' => '15/03/2027',
            'ident.expert_visa' => 'Cabinet X', 'saisie.nb_exemplaires' => '2', 'ident.dirigeants.0.nom' => 'KOUASSI Aya', 'ident.dirigeants.0.qualite' => 'Gérante',
        ] as $c => $v) {
            $this->champ($c, $v);
        }
    }

    private function preparer(string $regime): array
    {
        $d = app(DossierLiasse::class)->construire($this->entreprise->fresh(), $this->exercice, $regime);

        return [$d, (new XmlDgi())->preparer($d, Carbon::create(2027, 3, 20, 9, 5, 7))];
    }

    /** Champs fixes du fichier : code => valeur (lus dans le XML lui-même). */
    private static function champs(string $xml): array
    {
        $out = [];
        foreach ((new \SimpleXMLElement($xml))->champsTableauxFixes->champTableauFixe as $c) {
            $out[(string) $c->code] = (string) $c->valeur;
        }

        return $out;
    }

    // ── Règles du classeur ──────────────────────────────────────────────

    public function test_regle_getvaleur_et_cellules_exportees(): void
    {
        $this->assertSame('31/12/2026', XmlDgi::getValeur(Carbon::create(2026, 12, 31)));
        $this->assertSame('05/03/2027', XmlDgi::getValeur('5/3/2027'));
        $this->assertSame('03', XmlDgi::getValeur('03'));          // code avec zéro de tête : gardé tel quel
        $this->assertSame('1234567', XmlDgi::getValeur(1234567.0)); // entier sans décimale ni séparateur
        $this->assertSame('-9386000', XmlDgi::getValeur(-9386000));
        $this->assertSame('0.5301', XmlDgi::getValeur(0.530123));   // arrondi à 4 décimales
        $this->assertSame('0.25', XmlDgi::getValeur('0,25'));
        $this->assertSame('Texte', XmlDgi::getValeur('  Texte '));

        // Case vide : jamais exportée ; zéro : exporté seulement si la cellule est calculée.
        $this->assertNull(XmlDgi::texte(null, true));
        $this->assertNull(XmlDgi::texte('  '));
        $this->assertNull(XmlDgi::texte(0.0));
        $this->assertSame('0', XmlDgi::texte(0.0, true));

        $this->assertSame('NO-2026-1216629H-20032027-090507.xml', XmlDgi::nomFichier('NO', '2026', '1216 629H', Carbon::create(2027, 3, 20, 9, 5, 7)));
    }

    public function test_generation_sn_conforme_au_schema_et_valeurs_de_la_liasse(): void
    {
        $this->completer();
        [$d, $p] = $this->preparer('sn');

        $this->assertSame([], $p['blocages'], json_encode($p['blocages']));
        $this->assertTrue($p['validation']['ok'], json_encode($p['validation']));
        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\r\n<EDI", $p['xml']);
        $this->assertSame('NO-2026-1216629H-20032027-090507.xml', $p['nom_fichier']);

        $x = new \SimpleXMLElement($p['xml']);
        $this->assertSame(['NO', '1216629H', '2026'], [(string) $x->informations->type, (string) $x->informations->ncc, (string) $x->informations->exercice]);

        $c = self::champs($p['xml']);
        // Bilan : brut, amortissements, net ; passif ; compte de résultat ; TFT.
        $this->assertSame((string) round($d['bilan']['actif']['AZ']['brut']), $c['NO_ACTIF_AZ_1']);
        $this->assertSame('15000000', $c['NO_ACTIF_AZ_1']);
        $this->assertSame('3000000', $c['NO_ACTIF_AZ_2']);
        $this->assertSame('12000000', $c['NO_ACTIF_AZ_3']);
        $this->assertSame((string) round($d['bilan']['actif']['BZ']['net']), $c['NO_ACTIF_BZ_3']);
        $this->assertSame((string) round($d['bilan']['passif']['CJ']['net']), $c['NO_PASSIF_CJ_1']);
        $this->assertSame('32000000', $c['NO_RESULTAT_XI_1']);
        $this->assertSame((string) round($d['cr']['XB']['montant']), $c['NO_RESULTAT_XB_1']);
        $this->assertSame((string) round($d['tft']['lignes']['ZH']), $c['NO_TFT_ZH_1']);
        // Identification.
        $this->assertSame('01/01/2026', $c['NO_FR1_ZA1_1']);
        $this->assertSame('31/12/2026', $c['NO_FR1_ZA2_1']);
        $this->assertSame('15/03/2027', $c['NO_FR1_ZV_1']);
        $this->assertSame('KOUASSI Aya', $c['NO_FR1_ZT_1']);
        $this->assertSame('03', $c['NO_FR2A_ZX_1']);
        $this->assertSame('1', $c['NO_FR1_ZN_1']); // capacité 100 % en fraction
        $this->assertSame('0.25', $c['NO_NOTE37_28_1']);

        // Ordre du classeur : les codes suivent la liste « champs fixes ».
        $ordre = array_flip(array_column(XmlDgi::mapping()['fixes'], 4));
        $rangs = array_map(fn ($k) => $ordre[$k], array_keys($c));
        $trie = $rangs;
        sort($trie);
        $this->assertSame($trie, $rangs);

        // Tableaux variables : activité de la fiche R2 puis la ligne fixe « Divers ».
        $vars = [];
        foreach ($x->champsTableauxVariables->champTableauVariable as $v) {
            $vars[(string) $v->colonne . '#' . (string) $v->ligne] = (string) $v->valeur;
        }
        $this->assertSame('Divers', $vars['NO_FR2B_1#2']);
        $this->assertSame('KOUASSI Aya', $vars['NO_FR3A_1#1']);
    }

    public function test_generation_smt(): void
    {
        $this->completer('4');
        [$d, $p] = $this->preparer('smt');

        $this->assertSame('SMT', $p['type']);
        $this->assertTrue($p['validation']['ok'], json_encode($p['validation']));
        $this->assertStringStartsWith('SMT-2026-1216629H-', $p['nom_fichier']);
        $c = self::champs($p['xml']);
        $this->assertSame('32000000', $c['SMT_RESULTAT_KZC_1']);
        $this->assertSame((string) round($d['smt']['actif']['GZ'][2]), $c['SMT_ACTIF_GZ_1']);
        $this->assertSame((string) round($d['smt']['passif']['HZ'][2]), $c['SMT_PASSIF_HZ_1']);
        $this->assertSame('KOUASSI Aya', $c['SMT_FR1_ZT_1']);
        $this->assertEmpty(array_filter(array_keys($c), fn ($k) => !str_starts_with($k, 'SMT_')));

        // Téléchargement par la page, historisé.
        $r = $this->actingAs($this->admin)->withSession($this->sess())->post('/reporting/liasse/smt/xml');
        $r->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $this->assertStringContainsString('<type>SMT</type>', $r->getContent());
    }

    public function test_telechargement_historique_et_page(): void
    {
        $this->completer();
        $r = $this->actingAs($this->admin)->withSession($this->sess())->post('/reporting/liasse/sn/xml');
        $r->assertOk();
        $this->assertStringContainsString('attachment; filename="NO-2026-1216629H-', $r->headers->get('Content-Disposition'));
        $xml = $r->getContent();

        $h = DB::table('liasse_xml_exports')->where('company_id', $this->entreprise->id)->first();
        $this->assertNotNull($h);
        $this->assertSame(hash('sha256', $xml), $h->empreinte);
        $this->assertSame($this->admin->id, (int) $h->user_id);
        $this->assertSame($this->exercice->id, (int) $h->exercice_id);
        Storage::disk(DossierLiasse::DISQUE)->assertExists($h->chemin);

        $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/xml/historique/' . $h->id)
            ->assertOk()->assertSee('<ncc>1216629H</ncc>', false);
        $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/sn/xml')
            ->assertOk()->assertSee('Le fichier est prêt à être généré.')->assertSee(substr($h->empreinte, 0, 12))
            ->assertSee('NO_ACTIF_AZ_1');
    }

    public function test_blocage_quand_l_identification_manque(): void
    {
        [, $p] = $this->preparer('sn');
        $codes = array_column($p['blocages'], 'code');
        $this->assertContains('ncc', $codes);
        $this->assertContains('manque_signataire', $codes);
        $this->assertNotContains('manque_ncc', $codes); // pas de doublon

        $this->actingAs($this->admin)->withSession($this->sess())->get('/reporting/liasse/sn/xml')
            ->assertOk()->assertSee('Génération bloquée')
            ->assertSee(route('reporting.liasse.regime', ['regime' => 'sn', 'champ' => 'ident.ncc']) . '#feuille-GARDE', false);
        $this->actingAs($this->admin)->withSession($this->sess())->post('/reporting/liasse/sn/xml')
            ->assertRedirect('/reporting/liasse/sn/xml')->assertSessionHas('error');
        $this->assertSame(0, DB::table('liasse_xml_exports')->where('company_id', $this->entreprise->id)->count());

        // Seul le NCC manque encore : toujours bloqué (la macro du classeur refuse aussi).
        $this->completer();
        $this->champ('ident.ncc', '');
        [, $p] = $this->preparer('sn');
        $this->assertSame(['ncc'], array_values(array_unique(array_column($p['blocages'], 'code'))));
    }

    public function test_cloisonnement_entre_entreprises(): void
    {
        $this->completer();
        $this->actingAs($this->admin)->withSession($this->sess())->post('/reporting/liasse/sn/xml')->assertOk();
        $id = DB::table('liasse_xml_exports')->where('company_id', $this->entreprise->id)->value('id');

        // Autre entreprise du même utilisateur : ni l'historique, ni le fichier.
        $autre = Company::create(['company_name' => 'AUTRE', 'activity' => 'X', 'juridique_form' => 'SA', 'email_adresse' => 'autre@test.ci', 'user_id' => $this->admin->id]);
        $exAutre = ExerciceComptable::create([
            'company_id' => $autre->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        $sessAutre = ['current_company_id' => $autre->id, 'current_exercice_id' => $exAutre->id];
        $this->actingAs($this->admin)->withSession($sessAutre)->get('/reporting/liasse/xml/historique/' . $id)->assertNotFound();
        $page = $this->actingAs($this->admin)->withSession($sessAutre)->get('/reporting/liasse/sn/xml')->assertOk();
        $page->assertSee('Aucun fichier généré pour cet exercice.')->assertDontSee('1216629H');

        // L'exercice d'une autre entreprise mis en session n'est jamais lu.
        $this->actingAs($this->admin)->withSession(['current_company_id' => $autre->id, 'current_exercice_id' => $this->exercice->id])
            ->get('/reporting/liasse/sn/xml')->assertOk()->assertDontSee('TEST XML');
    }
    // ── Comparaison avec le classeur LIASSE-DGI.xlsm du dépôt ───────────

    /** Colonne (par son en-tête) d'un tableau Excel nommé du classeur : valeurs des lignes de données, dans l'ordre. */
    private static function colonneTableau(\ZipArchive $zip, string $nom, string $entete): array
    {
        $partages = [];
        $sst = simplexml_load_string($zip->getFromName('xl/sharedStrings.xml'));
        foreach ($sst->si as $si) {
            $partages[] = isset($si->t) ? (string) $si->t : implode('', array_map('strval', $si->xpath('.//*[local-name()="t"]')));
        }
        for ($i = 1; ($t = $zip->getFromName("xl/tables/table$i.xml")) !== false; $i++) {
            $tab = simplexml_load_string($t);
            if ((string) $tab['name'] !== $nom) {
                continue;
            }
            [$debut, $fin] = explode(':', (string) $tab['ref']);
            $rang = 0;
            foreach ($tab->tableColumns->tableColumn as $k => $tc) {
                if (trim((string) $tc['name']) === $entete) {
                    break;
                }
                $rang++;
            }
            $col0 = 0;
            foreach (str_split(preg_replace('/\d/', '', $debut)) as $ch) {
                $col0 = $col0 * 26 + ord($ch) - 64;
            }
            $colonne = chr(64 + $col0 + $rang);
            $l0 = (int) preg_replace('/\D/', '', $debut) + 1;
            $l1 = (int) preg_replace('/\D/', '', $fin);
            for ($f = 1; ($rels = $zip->getFromName("xl/worksheets/_rels/sheet$f.xml.rels")) !== false || $f < 200; $f++) {
                if ($rels && str_contains($rels, "table$i.xml")) {
                    $feuille = simplexml_load_string($zip->getFromName("xl/worksheets/sheet$f.xml"));
                    $out = [];
                    foreach ($feuille->sheetData->row as $row) {
                        $r = (int) $row['r'];
                        if ($r < $l0 || $r > $l1) {
                            continue;
                        }
                        foreach ($row->c as $c) {
                            if ((string) $c['r'] === $colonne . $r) {
                                $out[] = (string) $c['t'] === 's' ? $partages[(int) $c->v] : (string) ($c->is->t ?? $c->v);
                            }
                        }
                    }

                    return $out;
                }
            }
        }
        self::fail("Tableau $nom introuvable dans le classeur.");
    }

    public function test_conforme_au_classeur_dgi(): void
    {
        $chemin = base_path('LIASSE-DGI.xlsm');
        if (!is_file($chemin)) {
            $this->markTestSkipped('Classeur LIASSE-DGI.xlsm absent.');
        }
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($chemin) === true);
        $map = XmlDgi::mapping();

        // Mêmes champs, dans le même ordre que les listes parcourues par la macro GenererXML.
        $this->assertSame(self::colonneTableau($zip, 'ListeChampsTableauxFixes', 'Code champ'), array_column($map['fixes'], 4));
        $this->assertSame(self::colonneTableau($zip, 'ListeColonnesTableauxVariables', 'Code colonne'), array_column($map['variables'], 2));
        $this->assertSame(self::colonneTableau($zip, 'ListeTableaux', 'Code tableau'), array_keys($map['tableaux']));

        // Le fichier produit est valide pour le schéma de la carte XML du classeur (xl/xmlMaps.xml).
        $maps = new \DOMDocument();
        $maps->loadXML($zip->getFromName('xl/xmlMaps.xml'));
        $schema = $maps->getElementsByTagNameNS('http://www.w3.org/2001/XMLSchema', 'schema')->item(0);
        $xsd = new \DOMDocument();
        $xsd->appendChild($xsd->importNode($schema, true));
        $this->completer();
        foreach (['sn', 'smt'] as $regime) {
            [, $p] = $this->preparer($regime);
            $doc = new \DOMDocument();
            $doc->loadXML($p['xml']);
            $this->assertTrue($doc->schemaValidateSource($xsd->saveXML()), $regime);
        }
    }
}
