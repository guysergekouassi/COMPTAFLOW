<?php

namespace App\Services\Liasse;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Fichier EDI XML de la liasse à déposer sur e-impots (DGI Côte d'Ivoire),
 * construit comme la macro « GenererXML » du classeur LIASSE-DGI.xlsm :
 *
 *   <EDI>
 *     <informations><type/><ncc/><exercice/></informations>
 *     <champsTableauxFixes>     un <champTableauFixe> (code, valeur) par cellule remplie
 *     <champsTableauxVariables> un <champTableauVariable> (colonne, ligne, valeur) par cellule remplie
 *   </EDI>
 *
 * Les champs sont parcourus dans l'ordre des listes du classeur (Donnees/edi_dgi.php),
 * une cellule n'est exportée que si son texte affiché n'est pas vide, et chaque
 * valeur passe par la règle GetValeur du classeur (dates jj/mm/aaaa, chaînes
 * commençant par 0 gardées telles quelles, nombres arrondis à 4 décimales).
 *
 * Les valeurs viennent de la liasse déjà calculée (DossierLiasse::construire) :
 * ce qui est exporté est ce qui est affiché sur les feuilles.
 */
class XmlDgi
{
    /** Type de liasse (balise <type>, préfixe des codes, début du nom de fichier). */
    public const TYPES = ['sn' => 'NO', 'smt' => 'SMT'];

    /** Schéma XSD du classeur (carte XML « EDI_Mappage », xl/xmlMaps.xml). */
    public const XSD = <<<'XSD'
<?xml version="1.0" encoding="UTF-8"?>
<xs:schema xmlns:xs="http://www.w3.org/2001/XMLSchema" elementFormDefault="qualified" attributeFormDefault="unqualified">
  <xs:element name="EDI">
    <xs:complexType>
      <xs:sequence>
        <xs:element name="informations" maxOccurs="unbounded">
          <xs:complexType>
            <xs:sequence>
              <xs:element name="type" type="xs:string"/>
              <xs:element name="ncc" type="xs:string"/>
              <xs:element name="exercice" type="xs:string"/>
            </xs:sequence>
          </xs:complexType>
        </xs:element>
        <xs:element name="champsTableauxFixes">
          <xs:complexType>
            <xs:sequence>
              <xs:element name="champTableauFixe" minOccurs="0" maxOccurs="unbounded">
                <xs:complexType>
                  <xs:sequence>
                    <xs:element name="code" type="xs:string"/>
                    <xs:element name="valeur" type="xs:string"/>
                  </xs:sequence>
                </xs:complexType>
              </xs:element>
            </xs:sequence>
          </xs:complexType>
        </xs:element>
        <xs:element name="champsTableauxVariables">
          <xs:complexType>
            <xs:sequence>
              <xs:element name="champTableauVariable" minOccurs="0" maxOccurs="unbounded">
                <xs:complexType>
                  <xs:sequence>
                    <xs:element name="colonne" type="xs:string"/>
                    <xs:element name="ligne" type="xs:string"/>
                    <xs:element name="valeur" type="xs:string"/>
                  </xs:sequence>
                </xs:complexType>
              </xs:element>
            </xs:sequence>
          </xs:complexType>
        </xs:element>
      </xs:sequence>
    </xs:complexType>
  </xs:element>
</xs:schema>
XSD;

    /** Limite de caractères des commentaires (feuille COMMENTAIRE du classeur). */
    public const COMMENTAIRE_MAX = 2000;

    /** Commentaires de notes : code du champ du tableau COMMENT => note de la liasse. */
    private const COMMENTAIRES = [
        'NO_NOTE1B' => '1', 'NO_NOTE3A' => '3A', 'NO_NOTE3B' => '3B', 'NO_NOTE3C' => '3C', 'NO_NOTE3CBIS' => '3C bis', 'NO_NOTE3D' => '3D',
        'NO_NOTE4B' => '4', 'NO_NOTE5A' => '5', 'NO_NOTE6' => '6', 'NO_NOTE7' => '7', 'NO_NOTE8' => '8', 'NO_NOTE9' => '9', 'NO_NOTE10' => '10',
        'NO_NOTE11' => '11', 'NO_NOTE12A2' => '12', 'NO_NOTE13C' => '13', 'NO_NOTE14' => '14', 'NO_NOTE15A' => '15A', 'NO_NOTE15B' => '15B',
        'NO_NOTE16A' => '16A', 'NO_NOTE16B1' => '16B', 'NO_NOTE16BBIS1' => '16B bis', 'NO_NOTE16C3' => '16C', 'NO_NOTE17' => '17',
        'NO_NOTE18' => '18', 'NO_NOTE19' => '19', 'NO_NOTE20' => '20', 'NO_NOTE21B' => '21', 'NO_NOTE22' => '22', 'NO_NOTE23' => '23',
        'NO_NOTE24' => '24', 'NO_NOTE25' => '25', 'NO_NOTE26' => '26', 'NO_NOTE27A' => '27A', 'NO_NOTE27B4' => '27B', 'NO_NOTE28' => '28',
        'NO_NOTE29' => '29', 'NO_NOTE30C' => '30',
    ];

    /** Note 31 : n° de ligne du tableau DGI => clé de la colonne calculée. */
    private const NOTE31 = [2 => 'capital', 9 => 'ca', 10 => 'rao', 11 => 'participation', 12 => 'impot', 13 => 'resultat', 15 => 'distribue',
        18 => 'effectif', 20 => 'masse', 21 => 'avantages', 22 => 'exterieur'];

    /** Note 34 : n° de ligne => clé de l'indicateur (les rentabilités sont des pourcentages). */
    private const NOTE34 = [3 => 'ca', 4 => 'mc', 5 => 'va', 6 => 'ebe', 7 => 're', 8 => 'rf', 9 => 'rao', 10 => 'hao', 11 => 'rn', 13 => 'ebe',
        14 => 'vc654', 15 => 'pc754', 16 => 'cafe', 17 => 'revfin', 18 => 'gainch', 19 => 'trfin', 20 => 'phao', 21 => 'trhao', 22 => 'ffin',
        23 => 'perch', 24 => 'chao', 25 => 'part', 26 => 'impot', 27 => 'cafg', 28 => 'dividendes', 29 => 'autofin', 31 => 'rent_eco',
        32 => 'rent_fin', 34 => 'cp', 35 => 'dfin', 36 => 'rs', 37 => 'ai', 38 => 'fr', 39 => 'ace', 40 => 'pce', 41 => 'bfe', 42 => 'achao',
        43 => 'pchao', 44 => 'bfhao', 45 => 'bfg', 46 => 'tn', 47 => 'tn_ctrl', 49 => 'fop', 50 => 'finv', 51 => 'ffi', 52 => 'vtn',
        54 => 'efb', 55 => 'tra', 56 => 'efn'];

    /** Notes 3A / 3C : n° de ligne du tableau DGI => [groupe, n° de ligne dans le groupe | null pour le total du groupe] ; 'total' = total général. */
    private const NOTE3A = [1 => ['inc', null], 2 => ['inc', 0], 3 => ['inc', 1], 4 => ['inc', 2], 5 => ['inc', 3], 6 => ['cor', null], 7 => ['cor', 0],
        8 => ['cor', 1], 9 => ['cor', 2], 10 => ['cor', 3], 11 => ['cor', 4], 12 => ['cor', 5], 13 => ['cor', 6], 14 => ['ava', null], 15 => ['ava', 0],
        16 => ['ava', 1], 17 => ['fin', null], 18 => ['fin', 0], 19 => ['fin', 1], 20 => ['total', null]];
    private const NOTE3C = [1 => ['inc', 0], 2 => ['inc', 1], 3 => ['inc', 2], 4 => ['inc', 3], 5 => ['inc', null], 6 => ['cor', 0], 7 => ['cor', 1],
        8 => ['cor', 2], 9 => ['cor', 3], 10 => ['cor', 4], 11 => ['cor', 5], 12 => ['cor', 6], 13 => ['cor', null], 14 => ['total', null]];
    /** Colonnes 3A (A, B1, B2, B3, C1, C2, D) et 3C (A, B, C1, C2, D, E) => clé ComptaFlow. */
    private const COLS_3A = [1 => 'a', 2 => 'b', 5 => 'c', 7 => 'd'];
    private const COLS_3C = [1 => 'a', 2 => 'b', 3 => 'c', 6 => 'd'];

    /** Lignes SMT (codes du modèle SMT de la liasse). */
    private const SMT_ACTIF = ['GA', 'GB', 'GC', 'GD', 'GF', 'GZ'];
    private const SMT_PASSIF = ['HA', 'HB', 'HC', 'HD', 'HZ'];
    private const SMT_TOTAUX = ['GZ', 'HZ', 'KX', 'JX', 'KZ', 'KZC'];

    private static ?array $mapping = null;

    public static function mapping(): array
    {
        return self::$mapping ??= require __DIR__ . '/Donnees/edi_dgi.php';
    }

    public static function type(string $regime): string
    {
        return self::TYPES[$regime] ?? 'NO';
    }

    // ─────────────────────────────────────────────────────────────────────
    //  Préparation
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Tout ce que la page et le téléchargement utilisent, depuis la liasse construite :
     * champs exportés (dans l'ordre), récapitulatif par tableau, blocages et alertes, XML.
     */
    public function preparer(array $d, ?CarbonInterface $maintenant = null): array
    {
        $regime = $d['regime'];
        $type = self::type($regime);
        $ncc = trim((string) ($d['ident']['ncc'] ?? ''));
        $exercice = $d['ident']['fin']->format('Y');

        [$fixes, $variables, $libelles] = $regime === 'smt' ? $this->champsSmt($d) : $this->champsSn($d);
        $xml = self::serialiser($type, $ncc, $exercice, $fixes, $variables);
        $validation = self::valider($xml);

        // Récapitulatif par tableau (dans l'ordre du classeur).
        $recap = [];
        foreach ($libelles as $code => $titre) {
            $recap[$code] = ['code' => $code, 'titre' => $titre, 'fixes' => 0, 'variables' => 0, 'lignes' => 0];
        }
        foreach ($fixes as $f) {
            $recap[$f['tableau']]['fixes']++;
        }
        foreach ($variables as $v) {
            $recap[$v['tableau']]['variables']++;
            $recap[$v['tableau']]['lignes'] = max($recap[$v['tableau']]['lignes'], (int) $v['ligne']);
        }

        return [
            'regime' => $regime,
            'type' => $type,
            'ncc' => $ncc,
            'exercice' => $exercice,
            'fixes' => $fixes,
            'variables' => $variables,
            'recap' => array_values($recap),
            'blocages' => $this->blocages($d),
            'alertes' => $this->alertes($d, $fixes, $variables, $validation),
            'xml' => $xml,
            'validation' => $validation,
            'nom_fichier' => self::nomFichier($type, $exercice, $ncc, $maintenant ?? now()),
            'empreinte' => hash('sha256', $xml),
            'classeur' => $regime !== 'smt',
        ];
    }

    /**
     * Ce qui empêche la génération : NCC absent (la macro du classeur refuse aussi)
     * et contrôles de cohérence en écart (renseignements obligatoires compris).
     */
    public function blocages(array $d): array
    {
        $out = [];
        if (trim((string) ($d['ident']['ncc'] ?? '')) === '') {
            $out[] = ['code' => 'ncc', 'titre' => 'N° de compte contribuable (NCC) manquant : il identifie la déclaration (balise <ncc> et nom du fichier).',
                'page' => 'GARDE', 'champ' => 'ident.ncc', 'correction' => 'Renseignez le NCC dans l\'identification de l\'entreprise.'];
        }
        foreach ($d['controles'] ?? [] as $c) {
            if ($c['statut'] !== 'ecart' || ($c['code'] ?? '') === 'manque_ncc' && $out && $out[0]['code'] === 'ncc') {
                continue;
            }
            $out[] = ['code' => $c['code'], 'titre' => $c['titre'], 'page' => $c['page'], 'champ' => $c['champ'] ?? null,
                'correction' => $c['correction'] ?: ($c['ou'] ?? ''), 'ecart' => $c['ecart'] ?? null];
        }

        return $out;
    }

    private function alertes(array $d, array $fixes, array $variables, array $validation): array
    {
        $out = [];
        foreach ($d['controles'] ?? [] as $c) {
            if ($c['statut'] === 'alerte') {
                $out[] = ['titre' => $c['titre'], 'page' => $c['page'], 'champ' => $c['champ'] ?? null];
            }
        }
        foreach ($fixes as $f) {
            if (str_contains($f['code'], '_COMMENT_') && mb_strlen($f['valeur']) > self::COMMENTAIRE_MAX) {
                $out[] = ['titre' => 'Commentaire de la ' . $f['libelle'] . ' : ' . mb_strlen($f['valeur']) . ' caractères, e-impots en accepte ' . self::COMMENTAIRE_MAX . '.', 'page' => null, 'champ' => null];
            }
        }
        if (!$validation['ok']) {
            $out[] = ['titre' => 'Le fichier ne respecte pas le schéma du classeur : ' . implode(' ; ', $validation['erreurs']), 'page' => null, 'champ' => null];
        }

        return $out;
    }

    // ─────────────────────────────────────────────────────────────────────
    //  Système normal : valeurs de chaque champ du classeur
    // ─────────────────────────────────────────────────────────────────────

    /** @return array{0: array, 1: array, 2: array} [champs fixes, champs variables, titres des tableaux] */
    private function champsSn(array $d): array
    {
        $map = self::mapping();
        $valeurs = $this->valeursFixesSn($d);
        $classeur = new ClasseurModele(ClasseurModele::tableBalance($d['balance'], $d['balanceN1']), $d['saisies']);

        $fixes = [];
        foreach ($map['fixes'] as [$tableau, $codeLigne, $libLigne, $libCol, $code, , , $formule]) {
            $src = $map['sources'][$code] ?? null;
            if ($src && $src[0] === 'modele') {
                [$v, $formule] = self::valeurModele($classeur, $src[1], $src[2]);
            } else {
                $v = $valeurs[$code] ?? null;
            }
            $texte = self::texte($v, $formule);
            if ($texte !== null) {
                $fixes[] = ['code' => $code, 'valeur' => $texte, 'tableau' => $tableau, 'libelle' => trim($libLigne . ($libCol && $libCol !== 'Valeurs' ? ' — ' . $libCol : ''))];
            }
        }

        $lignes = $this->lignesVariablesSn($d, $classeur);
        $variables = [];
        foreach ($map['variables'] as [$tableau, $libCol, $colonne]) {
            foreach ($lignes[$tableau] ?? [] as $i => $ligne) {
                [$v, $formule] = $ligne[$colonne] ?? [null, false];
                $texte = self::texte($v, $formule);
                if ($texte !== null) {
                    $variables[] = ['colonne' => $colonne, 'ligne' => (string) $i, 'valeur' => $texte, 'tableau' => $tableau, 'libelle' => $libCol];
                }
            }
        }

        return [$fixes, $variables, array_map(fn ($t) => $t[0], $map['tableaux'])];
    }

    /** Valeur d'une cellule du classeur modèle de la liasse : [valeur, cellule calculée]. */
    private static function valeurModele(ClasseurModele $classeur, string $cle, string $cellule): array
    {
        $m = ClasseurModele::modele($cle);
        $brut = $m['cells'][$cellule][0] ?? null;
        $formule = is_string($brut) && str_starts_with($brut, '=');
        $v = $classeur->valeur($m['feuille'], $cellule);
        if (is_float($v) || is_int($v)) {
            $nf = (string) ($m['styles'][$m['cells'][$cellule][1] ?? 0]['nf'] ?? '');
            $v = str_contains($nf, '%') ? round((float) $v, 4) : round((float) $v);
        } elseif (is_bool($v)) {
            $v = null;
        }

        return [$v, $formule];
    }

    /** Valeurs des champs fixes calculés par la liasse : code du champ => valeur brute. */
    private function valeursFixesSn(array $d): array
    {
        $map = self::mapping();
        $v = [];
        $id = $d['ident'];
        $s = $d['saisies'];
        $mt = fn ($x) => $x === null ? null : round((float) $x);
        $pct = fn ($n, $n1, bool $abs = false) => ($n === null || $n1 === null || abs((float) $n1) < 0.5) ? null : round(((float) $n - (float) $n1) / ($abs ? abs((float) $n1) : (float) $n1), 4);

        // Fiche R1.
        $prec = $d['precedent'];
        $v += [
            'NO_FR1_ZA1_1' => $id['debut'], 'NO_FR1_ZA2_1' => $id['fin'],
            'NO_FR1_ZB_1' => self::date($s['date_arrete'] ?? null) ?? $id['fin'],
            'NO_FR1_ZC_1' => $prec ? Carbon::parse($prec->date_fin) : null,
            'NO_FR1_ZD_1' => $prec ? (int) round(Carbon::parse($prec->date_debut)->floatDiffInMonths(Carbon::parse($prec->date_fin)->addDay())) : null,
            'NO_FR1_ZE1_1' => $id['greffe'], 'NO_FR1_ZE2_1' => $id['rccm'], 'NO_FR1_ZF_1' => $id['idu'], 'NO_FR1_ZG_1' => $id['cnps'],
            'NO_FR1_ZH_1' => $id['code_importateur'], 'NO_FR1_ZI_1' => $id['code_activite'], 'NO_FR1_ZK1_1' => $id['email'],
            'NO_FR1_ZK2_1' => $id['bp_code'], 'NO_FR1_ZK3_1' => $id['boite_postale'], 'NO_FR1_ZK4_1' => $id['ville'], 'NO_FR1_ZL_1' => $id['adresse'],
            'NO_FR1_ZN_1' => self::pourcentage($id['capacite'] ?? null) ?? 1.0,
            'NO_FR1_ZO1_1' => $id['contact'], 'NO_FR1_ZP1_1' => $id['etablissement_etats'],
            'NO_FR1_ZS_1' => ($s['approuve'] ?? 'oui') === 'non' ? 'Non' : 'Oui',
            'NO_FR1_ZT_1' => $id['signataire'], 'NO_FR1_ZU_1' => $id['qualite_signataire'], 'NO_FR1_ZV_1' => self::date($s['date_signature'] ?? null),
        ];

        // Fiche R2.
        $totalAct = array_sum(array_map(fn ($a) => self::nombreSaisi($a['montant'] ?? null) ?? 0, $d['activites']));
        $v += [
            'NO_FR2A_ZX_1' => $id['forme_juridique'], 'NO_FR2A_ZY_1' => $id['regime_fiscal'], 'NO_FR2A_ZZ1_1' => $id['pays_siege'],
            'NO_FR2A_ZZ2_1' => $id['nb_etab_pays'], 'NO_FR2A_ZZ3_1' => $id['nb_etab_hors'], 'NO_FR2A_ZZ4_1' => $id['premiere_annee'],
            'NO_FR2A_1_1' => $id['type_controle'],
            'NO_FR2C_1_1' => 'Chiffre d\'affaires HT (CA HT)',
            'NO_FR2D_1_1' => round($totalAct), 'NO_FR2D_1_2' => $totalAct != 0 ? 1.0 : 0.0,
        ];

        // Bilan, compte de résultat, TFT.
        foreach ($map['fixes'] as [$tableau, $ref, , , $code, , $col]) {
            if ($tableau === 'ACTIF' && $ref && isset($d['bilan']['actif'][$ref])) {
                $v[$code] = $mt(match ((int) $col) {
                    1 => $d['bilan']['actif'][$ref]['brut'],
                    2 => $d['bilan']['actif'][$ref]['amort'],
                    3 => $d['bilan']['actif'][$ref]['net'],
                    default => $d['bilanN1']['actif'][$ref]['net'] ?? null,
                });
            } elseif ($tableau === 'PASSIF' && $ref && isset($d['bilan']['passif'][$ref])) {
                $v[$code] = $mt((int) $col === 1 ? $d['bilan']['passif'][$ref]['net'] : ($d['bilanN1']['passif'][$ref]['net'] ?? null));
            } elseif ($tableau === 'RESULTAT' && $ref && isset($d['cr'][$ref])) {
                $v[$code] = $mt((int) $col === 1 ? $d['cr'][$ref]['montant'] : ($d['crN1'][$ref]['montant'] ?? null));
            } elseif ($tableau === 'TFT') {
                $cle = $ref ?: '_BF';
                $v[$code] = $mt((int) $col === 1 ? ($d['tft']['lignes'][$cle] ?? null) : ($d['tftN1']['lignes'][$cle] ?? null));
            }
        }

        // Note 2 : textes obligatoires.
        foreach (['a', 'b', 'c', 'd'] as $i => $k) {
            $v['NO_NOTE2_' . ($i + 1) . '_1'] = $d['notes']['2']['textes'][$k] ?? null;
        }

        // Notes 3A et 3C (immobilisations et amortissements).
        foreach (['3A' => [self::NOTE3A, self::COLS_3A], '3C' => [self::NOTE3C, self::COLS_3C]] as $note => [$lignes, $cols]) {
            $n = $d['notes'][$note] ?? null;
            if (!$n) {
                continue;
            }
            foreach ($lignes as $ligne => [$groupe, $idx]) {
                foreach ($cols as $col => $k) {
                    $src = $groupe === 'total' ? $n['total'] : ($idx === null ? $n['groupes'][$groupe] : ($n['groupes'][$groupe]['lignes'][$idx] ?? null));
                    $v['NO_NOTE' . $note . '_' . $ligne . '_' . $col] = $src === null ? null : $mt($src[$k] ?? null);
                }
            }
        }

        // Notes « tableau », état des charges et état TVA (rapprochés par libellé dans le mapping).
        $flat = array_merge(...array_values($d['charges'] ?: [[]]));
        foreach ($map['sources'] as $code => $src) {
            if ($src[0] === 'note') {
                $l = $d['notes'][$src[1]]['lignes'][$src[2]] ?? null;
                if ($l === null || $l['n'] === null) {
                    continue;
                }
                $v[$code] = match ($src[3]) {
                    'n' => $mt($l['n']), 'n1' => $d['balanceN1'] === null ? null : $mt($l['n1']), 'var' => $mt($l['n'] - $l['n1']),
                    default => $d['balanceN1'] === null ? null : $pct($l['n'], $l['n1'], $src[1] === '4'),
                };
            } elseif ($src[0] === 'charges') {
                $l = $flat[$src[1]] ?? null;
                if ($l) {
                    $v[$code] = match ($src[2]) {
                        'n' => $mt($l['n']), 'n1' => $d['balanceN1'] === null ? null : $mt($l['n1']), 'var' => $mt($l['var']),
                        default => $d['balanceN1'] === null ? null : $pct($l['n'], $l['n1']),
                    };
                }
            } elseif ($src[0] === 'tva') {
                $l = $d['tva'][$src[1]] ?? null;
                $v[$code] = $l ? $mt($l[$src[2]]) : null;
            }
        }

        // Note 13 : valeur nominale et total du capital.
        $n13 = $d['notes']['13'] ?? null;
        if ($n13) {
            $v['NO_NOTE13A_1_1'] = $n13['nominal'] ?: null;
            $v['NO_NOTE13C_1_1'] = $mt($n13['total']);
        }

        // Note 27B : effectifs, masse salariale, frais de personnel.
        $n27 = $d['notes']['27B'] ?? null;
        if ($n27) {
            $e = $n27['saisie'];
            $c6 = ['nm', 'nf', 'rm', 'rf', 'hm', 'hf'];
            $lig = ['a' => 'YA', 'b' => 'YB', 'c' => 'YC', 'd' => 'YD'];
            $ext = ['a' => 'YH', 'b' => 'YI', 'c' => 'YJ', 'd' => 'YK'];
            $num = fn ($x) => self::nombreSaisi($x);
            foreach ($lig as $q => $r) {
                foreach ($c6 as $i => $c) {
                    $v['NO_NOTE27B1_' . $r . '_' . ($i + 1)] = $num($e['eff'][$q][$c] ?? null);
                    $v['NO_NOTE27B2_' . $r . '_' . ($i + 1)] = $num($e['mas'][$q][$c] ?? null);
                    $v['NO_NOTE27B1_' . $ext[$q] . '_' . ($i + 1)] = $num($e['ext'][$q][$c] ?? null);
                }
                $v['NO_NOTE27B1_' . $r . '_7'] = array_sum(array_map(fn ($c) => (float) $num($e['eff'][$q][$c] ?? 0), $c6));
                $v['NO_NOTE27B2_' . $r . '_7'] = $mt(array_sum(array_map(fn ($c) => (float) $num($e['mas'][$q][$c] ?? 0), $c6)));
                $v['NO_NOTE27B1_' . $ext[$q] . '_7'] = array_sum(array_map(fn ($c) => (float) $num($e['ext'][$q][$c] ?? 0), $c6));
            }
            foreach ($c6 as $i => $c) {
                $v['NO_NOTE27B1_YE_' . ($i + 1)] = (float) $n27['totEff'][$c];
                $v['NO_NOTE27B2_YE_' . ($i + 1)] = $mt($n27['totMas'][$c]);
                $v['NO_NOTE27B1_YL_' . ($i + 1)] = (float) $n27['totExt'][$c];
                $v['NO_NOTE27B1_YO_' . ($i + 1)] = (float) $n27['totEff'][$c] + (float) $n27['totExt'][$c];
            }
            $v['NO_NOTE27B1_YE_7'] = array_sum($n27['totEff']);
            $v['NO_NOTE27B2_YE_7'] = $mt(array_sum($n27['totMas']));
            $v['NO_NOTE27B1_YL_7'] = array_sum($n27['totExt']);
            $v['NO_NOTE27B1_YO_7'] = array_sum($n27['totEff']) + array_sum($n27['totExt']);
            $v['NO_NOTE27B1_YF_7'] = $num($e['permanents'] ?? null);
            $v['NO_NOTE27B1_YG_7'] = $num($e['saisonniers'] ?? null);
            $v['NO_NOTE27B4_RK_1'] = $mt($n27['rk']);
        }

        // Note 31 : cinq derniers exercices (N et N-1 calculés).
        foreach ($d['notes']['31']['cols'] ?? [] as $i => $col) {
            foreach (self::NOTE31 as $ligne => $k) {
                $x = $col[$k] ?? null;
                $v['NO_NOTE31_' . $ligne . '_' . ($i + 1)] = $x === null || $x === '' ? null : $mt(self::nombreSaisi($x));
            }
        }

        // Note 34 : indicateurs (rentabilités en fraction, comme les cellules « % » du classeur).
        foreach (['n' => 1, 'n1' => 2] as $k => $col) {
            $ind = $d['notes']['34'][$k] ?? null;
            foreach (self::NOTE34 as $ligne => $cle) {
                $x = $ind[$cle] ?? null;
                $v['NO_NOTE34_' . $ligne . '_' . $col] = $x === null ? null : (str_starts_with($cle, 'rent_') ? round($x / 100, 4) : $mt($x));
            }
        }
        foreach (self::NOTE34 as $ligne => $cle) {
            if (!str_starts_with($cle, 'rent_')) {
                $v['NO_NOTE34_' . $ligne . '_3'] = $pct($d['notes']['34']['n'][$cle] ?? null, $d['notes']['34']['n1'][$cle] ?? null);
            }
        }

        // Note 37 : impôt sur le résultat (totaux ; le détail saisi est libre dans la liasse).
        $n37 = $d['notes']['37'] ?? null;
        if ($n37) {
            $b = $n37['blocs'];
            $v += [
                'NO_NOTE37_1_2' => $mt($n37['rn']), 'NO_NOTE37_15_2' => $mt($b['reintegrer']['total']), 'NO_NOTE37_22_2' => $mt($b['deduire']['total']),
                'NO_NOTE37_23_2' => $mt($n37['avant']), 'NO_NOTE37_24_2' => $mt($b['deficits']['total']) ?: null,
                'NO_NOTE37_25_2' => $mt($b['differes']['total']) ?: null, 'NO_NOTE37_26_2' => $mt($b['a_differer']['total']) ?: null,
                'NO_NOTE37_27_2' => $mt($n37['fiscal']), 'NO_NOTE37_28_1' => round($n37['taux'] / 100, 4),
                'NO_NOTE37_28_2' => $mt(-(float) ($d['cr']['RS']['montant'] ?? 0)),
            ];
        }

        // Commentaires des notes (feuille COMMENTAIRE).
        foreach ($map['fixes'] as [$tableau, , $lib, , $code]) {
            if ($tableau === 'COMMENT' && isset(self::COMMENTAIRES[$lib])) {
                $v[$code] = $d['notes'][self::COMMENTAIRES[$lib]]['commentaire'] ?? null;
            }
        }

        // État supplémentaire 4 : totaux de l'inventaire des immobilisations.
        $immos = array_values(array_filter($d['suppl4'], fn ($l) => empty($l['g'])));
        if ($immos) {
            foreach (['valeur' => 1, 'anterieurs' => 2, 'dotation' => 3, 'cumul' => 4, 'vnc' => 5] as $k => $col) {
                $v['NO_SUPPL4BIS_1_' . $col] = $mt(array_sum(array_column($immos, $k)));
            }
        }

        return $v;
    }

    /**
     * Lignes des tableaux variables : tableau => [n° de ligne => [code colonne => [valeur, calculée]]].
     * Comme dans le classeur, les tableaux qui se terminent par une ligne fixe la gardent en dernier.
     */
    private function lignesVariablesSn(array $d, ClasseurModele $classeur): array
    {
        $map = self::mapping();
        $out = [];
        $id = $d['ident'];
        $txt = fn ($x) => [$x === null || trim((string) $x) === '' ? null : (string) $x, false];

        // Fiche R2 : activités, puis la ligne « Divers ».
        $total = array_sum(array_map(fn ($a) => self::nombreSaisi($a['montant'] ?? null) ?? 0, $d['activites']));
        $i = 0;
        foreach ($d['activites'] as $a) {
            $m = self::nombreSaisi($a['montant'] ?? null);
            $out['FR2B'][++$i] = [
                'NO_FR2B_1' => $txt($a['designation'] ?? null), 'NO_FR2B_2' => $txt($a['code'] ?? null),
                'NO_FR2B_3' => [$m === null ? null : round($m), false],
                'NO_FR2B_4' => [$m !== null && $total != 0 ? round($m / $total, 4) : null, false],
            ];
        }
        $out['FR2B'][max(1, $i) + 1] = ['NO_FR2B_1' => ['Divers', false]];

        // Fiche R3 : dirigeants et membres du conseil d'administration.
        foreach (array_values($id['dirigeants'] ?? []) as $k => $l) {
            $out['FR3A'][$k + 1] = ['NO_FR3A_1' => $txt($l['nom'] ?? null), 'NO_FR3A_2' => $txt($l['nationalite'] ?? null), 'NO_FR3A_3' => $txt($l['autre_nationalite'] ?? null),
                'NO_FR3A_4' => $txt($l['qualite'] ?? null), 'NO_FR3A_5' => $txt($l['nif'] ?? null), 'NO_FR3A_6' => $txt($l['adresse'] ?? null)];
        }
        foreach (array_values($id['conseil'] ?? []) as $k => $l) {
            $out['FR3B'][$k + 1] = ['NO_FR3B_1' => $txt($l['nom'] ?? null), 'NO_FR3B_2' => $txt($l['structure'] ?? null),
                'NO_FR3B_3' => $txt($l['qualite'] ?? null), 'NO_FR3B_4' => $txt($l['adresse'] ?? null)];
        }

        // Note 13 : associés (le montant est calculé), puis « Apporteurs, capital non appelé ».
        $n13 = $d['notes']['13'] ?? null;
        $assoc = array_values($n13['associes'] ?? []);
        foreach ($assoc as $k => $a) {
            $out['NOTE13B'][$k + 1] = [
                'NO_NOTE13B_1' => $txt($a['nom'] ?? null), 'NO_NOTE13B_2' => $txt($a['ncc'] ?? null), 'NO_NOTE13B_3' => $txt($a['nationalite'] ?? null),
                'NO_NOTE13B_4' => $txt($a['autre_nationalite'] ?? null), 'NO_NOTE13B_5' => $txt($a['pays'] ?? null), 'NO_NOTE13B_6' => $txt($a['nature'] ?? null),
                'NO_NOTE13B_7' => [self::nombreSaisi($a['nombre'] ?? null), false], 'NO_NOTE13B_8' => [round((float) ($a['montant'] ?? 0)), true],
            ];
        }
        if (!$assoc) {
            $out['NOTE13B'][1] = ['NO_NOTE13B_8' => [0.0, true]];
        }
        $cb = (float) ($d['bilan']['passif']['CB']['net'] ?? 0);
        $out['NOTE13B'][max(1, count($assoc)) + 1] = ['NO_NOTE13B_1' => ['Apporteurs, capital non appelé', false], 'NO_NOTE13B_8' => [$cb != 0 ? round($cb) : null, false]];

        // État supplémentaire 4 : inventaire des immobilisations (une ligne par immobilisation).
        $k = 0;
        foreach ($d['suppl4'] as $l) {
            if (!empty($l['g'])) {
                continue;
            }
            $out['SUPPL4'][++$k] = [
                'NO_SUPPL4_1' => $txt($l['compte'] ?? null), 'NO_SUPPL4_2' => $txt(trim(($l['numero'] ? $l['numero'] . ' ' : '') . ($l['libelle'] ?? ''))),
                'NO_SUPPL4_3' => [round((float) $l['taux'] / 100, 4) ?: null, false], 'NO_SUPPL4_4' => [$l['service'] ?? null, false],
                'NO_SUPPL4_5' => [round((float) $l['valeur']), false], 'NO_SUPPL4_6' => [round((float) $l['anterieurs']), false],
                'NO_SUPPL4_7' => [round((float) $l['dotation']), false], 'NO_SUPPL4_8' => [round((float) $l['cumul']), true],
                'NO_SUPPL4_9' => [round((float) $l['vnc']), false],
            ];
        }
        if (!$k) {
            $out['SUPPL4'][1] = ['NO_SUPPL4_8' => [0.0, true]];
        }

        // Tableaux variables des feuilles du classeur modèle (lignes recalées dans le modèle).
        $colonnes = [];
        foreach ($map['variables'] as [$tableau, , $code, $pos]) {
            $colonnes[$tableau][$code] = $pos;
        }
        foreach ($map['plages'] as $tableau => [$cle, $debut, $fin]) {
            [$col0] = self::decouper($map['tableaux'][$tableau][3]);
            for ($r = $debut; $r <= $fin; $r++) {
                $ligne = [];
                foreach ($colonnes[$tableau] ?? [] as $code => $pos) {
                    $ligne[$code] = self::valeurModele($classeur, $cle, self::lettre($col0 + $pos - 1) . $r);
                }
                $out[$tableau][$r - $debut + 1] = $ligne;
            }
        }

        return $out;
    }

    // ─────────────────────────────────────────────────────────────────────
    //  Système minimal de trésorerie
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Le classeur ne prévoit que la liasse normale (type NO). Pour le SMT, le fichier
     * suit la même enveloppe et la même construction des codes ({type}_{tableau}_{ligne}_{colonne})
     * avec le type SMT et les codes de lignes du modèle SMT : à confirmer auprès de la DGI.
     */
    private function champsSmt(array $d): array
    {
        $map = self::mapping();
        $fixes = [];
        $titres = ['FR1' => 'Fiche R1', 'FR2A' => 'Fiche R2 - Divers', 'FR2B' => 'Fiche R2 - Détail de l\'activité de l\'entité',
            'FR2C' => 'Fiche R2 - Unité de mesure de l\'activité', 'FR2D' => 'Fiche R2 - Total de l\'activité de l\'entité',
            'FR3A' => 'Fiche R3 - Dirigeants', 'FR3B' => 'Fiche R3 - Membres du conseil d\'administration',
            'ACTIF' => 'Bilan SMT - Actif', 'PASSIF' => 'Bilan SMT - Passif', 'RESULTAT' => 'Compte de résultat SMT', 'NOTE2' => 'Informations obligatoires'];
        $sn = $this->valeursFixesSn($d);
        $ajout = function (string $tableau, string $code, $v, bool $formule, string $lib) use (&$fixes) {
            $t = self::texte($v, $formule);
            if ($t !== null) {
                $fixes[] = ['code' => $code, 'valeur' => $t, 'tableau' => $tableau, 'libelle' => $lib];
            }
        };
        // Fiches R1, R2 et note 2 : mêmes champs que la liasse normale, préfixe SMT.
        foreach ($map['fixes'] as [$tableau, , $lib, , $code, , , $formule]) {
            if (in_array($tableau, ['FR1', 'FR2A', 'FR2C', 'FR2D'], true)) {
                $ajout($tableau, 'SMT' . substr($code, 2), $sn[$code] ?? null, $formule, $lib);
            }
        }
        $smt = $d['smt'];
        $smt1 = $d['smtN1'];
        foreach (['ACTIF' => [self::SMT_ACTIF, 'actif'], 'PASSIF' => [self::SMT_PASSIF, 'passif']] as $tableau => [$refs, $k]) {
            foreach ($refs as $ref) {
                $lib = $smt[$k][$ref][0];
                $ajout($tableau, 'SMT_' . $tableau . '_' . $ref . '_1', round((float) $smt[$k][$ref][2]), in_array($ref, self::SMT_TOTAUX, true), $lib);
                $ajout($tableau, 'SMT_' . $tableau . '_' . $ref . '_2', $smt1 ? round((float) $smt1[$k][$ref][2]) : null, in_array($ref, self::SMT_TOTAUX, true), $lib . ' (N-1)');
            }
        }
        foreach (LiasseSyscohada::SMT_RESULTAT as $ref => [$lib]) {
            $ajout('RESULTAT', 'SMT_RESULTAT_' . $ref . '_1', round((float) ($smt['resultat'][$ref] ?? 0)), in_array($ref, self::SMT_TOTAUX, true), $lib);
            $n1 = $smt1['resultat'][$ref] ?? null;
            $ajout('RESULTAT', 'SMT_RESULTAT_' . $ref . '_2', $n1 === null ? null : round((float) $n1), in_array($ref, self::SMT_TOTAUX, true), $lib . ' (N-1)');
        }
        foreach (['a', 'b', 'c', 'd'] as $i => $k) {
            $ajout('NOTE2', 'SMT_NOTE2_' . ($i + 1) . '_1', $d['notes']['2']['textes'][$k] ?? null, false, 'Note 2 — ' . strtoupper($k));
        }

        $lignes = $this->lignesVariablesSn($d, new ClasseurModele([], []));
        $variables = [];
        foreach ($map['variables'] as [$tableau, $libCol, $colonne]) {
            if (!in_array($tableau, ['FR2B', 'FR3A', 'FR3B'], true)) {
                continue;
            }
            foreach ($lignes[$tableau] ?? [] as $i => $ligne) {
                [$v, $formule] = $ligne[$colonne] ?? [null, false];
                $t = self::texte($v, $formule);
                if ($t !== null) {
                    $variables[] = ['colonne' => 'SMT' . substr($colonne, 2), 'ligne' => (string) $i, 'valeur' => $t, 'tableau' => $tableau, 'libelle' => $libCol];
                }
            }
        }

        return [$fixes, $variables, $titres];
    }

    // ─────────────────────────────────────────────────────────────────────
    //  Règles du classeur
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Texte exporté d'une cellule, ou null si elle n'est pas exportée.
     * Une cellule vide n'est pas exportée ; un zéro ne l'est que si la cellule est
     * calculée dans le classeur (une formule y affiche 0), pas une case à saisir laissée vide.
     */
    public static function texte($v, bool $formule = false): ?string
    {
        if ($v === null || $v === false || (is_string($v) && trim($v) === '')) {
            return null;
        }
        if ((is_int($v) || is_float($v)) && round((float) $v, 4) == 0.0 && !$formule) {
            return null;
        }

        return self::getValeur($v);
    }

    /** Règle GetValeur du classeur : date jj/mm/aaaa, chaîne « 0… » telle quelle, nombre arrondi à 4 décimales, texte nettoyé. */
    public static function getValeur($v): string
    {
        if ($v instanceof \DateTimeInterface) {
            return $v->format('d/m/Y');
        }
        if (is_int($v) || is_float($v)) {
            return self::nombre((float) $v);
        }
        $s = trim((string) $v);
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $s, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%02d/%02d/%04d', $m[1], $m[2], $m[3]);
        }
        $n = str_replace(',', '.', $s);
        if (is_numeric($n)) {
            // Un zéro suivi d'au moins un chiffre : c'est une chaîne (code, numéro…).
            return preg_match('/^0\d/', $s) ? $s : self::nombre((float) $n);
        }

        return $s;
    }

    /** Nombre au format de l'export Excel : point décimal, sans séparateur, au plus 4 décimales. */
    public static function nombre(float $x): string
    {
        $x = round($x, 4);
        if ($x == 0.0) {
            return '0';
        }
        if (floor($x) == $x && abs($x) < 1e15) {
            return number_format($x, 0, '.', '');
        }

        return rtrim(rtrim(number_format($x, 4, '.', ''), '0'), '.');
    }

    /** Nom du fichier du classeur : NO-{exercice}-{NCC}-{jjmmaaaa-hhmmss}.xml (espaces retirés). */
    public static function nomFichier(string $type, string $exercice, string $ncc, CarbonInterface $quand): string
    {
        return $type . '-' . str_replace(' ', '', $exercice) . '-' . str_replace(' ', '', $ncc) . '-' . $quand->format('dmY-His') . '.xml';
    }

    /**
     * XML tel que l'exporte Excel avec la carte « EDI_Mappage » (SaveAsXMLData) :
     * déclaration UTF-8 « standalone », indentation par tabulations, fins de ligne CRLF.
     */
    public static function serialiser(string $type, string $ncc, string $exercice, array $fixes, array $variables): string
    {
        $e = fn ($s) => htmlspecialchars((string) $s, ENT_XML1 | ENT_NOQUOTES, 'UTF-8');
        $n = "\r\n";
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . $n;
        $x .= '<EDI xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">' . $n;
        $x .= "\t<informations>" . $n . "\t\t<type>" . $e($type) . '</type>' . $n . "\t\t<ncc>" . $e($ncc) . '</ncc>' . $n
            . "\t\t<exercice>" . $e($exercice) . '</exercice>' . $n . "\t</informations>" . $n;
        if ($fixes) {
            $x .= "\t<champsTableauxFixes>" . $n;
            foreach ($fixes as $f) {
                $x .= "\t\t<champTableauFixe>" . $n . "\t\t\t<code>" . $e($f['code']) . '</code>' . $n
                    . "\t\t\t<valeur>" . $e($f['valeur']) . '</valeur>' . $n . "\t\t</champTableauFixe>" . $n;
            }
            $x .= "\t</champsTableauxFixes>" . $n;
        } else {
            $x .= "\t<champsTableauxFixes/>" . $n;
        }
        if ($variables) {
            $x .= "\t<champsTableauxVariables>" . $n;
            foreach ($variables as $v) {
                $x .= "\t\t<champTableauVariable>" . $n . "\t\t\t<colonne>" . $e($v['colonne']) . '</colonne>' . $n
                    . "\t\t\t<ligne>" . $e($v['ligne']) . '</ligne>' . $n . "\t\t\t<valeur>" . $e($v['valeur']) . '</valeur>' . $n
                    . "\t\t</champTableauVariable>" . $n;
            }
            $x .= "\t</champsTableauxVariables>" . $n;
        } else {
            $x .= "\t<champsTableauxVariables/>" . $n;
        }

        return $x . '</EDI>' . $n;
    }

    /** XML bien formé et conforme au schéma du classeur : ['ok' => bool, 'bien_forme' => bool, 'erreurs' => [...]]. */
    public static function valider(string $xml): array
    {
        $precedent = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $dom = new \DOMDocument();
        $bienForme = $dom->loadXML($xml, LIBXML_NONET);
        $erreurs = [];
        $conforme = false;
        if ($bienForme) {
            $conforme = $dom->schemaValidateSource(self::XSD);
        }
        foreach (libxml_get_errors() as $err) {
            $erreurs[] = trim($err->message) . ' (ligne ' . $err->line . ')';
        }
        libxml_clear_errors();
        libxml_use_internal_errors($precedent);

        return ['ok' => $bienForme && $conforme, 'bien_forme' => (bool) $bienForme, 'conforme' => $conforme, 'erreurs' => array_slice($erreurs, 0, 5)];
    }

    // ─────────────────────────────────────────────────────────────────────

    private static function date($v): ?Carbon
    {
        if ($v instanceof Carbon) {
            return $v;
        }
        $s = trim((string) $v);
        if ($s === '') {
            return null;
        }
        foreach (['d/m/Y', 'Y-m-d'] as $f) {
            try {
                $c = Carbon::createFromFormat('!' . $f, $s);
                if ($c && $c->format($f) === $s) {
                    return $c;
                }
            } catch (\Throwable $e) {
            }
        }

        return null;
    }

    /** « 100,00% », « 85 » ou « 0,85 » => fraction (0,85). */
    private static function pourcentage($v): ?float
    {
        $s = trim(str_replace(['%', ' ', "\u{00a0}", ','], ['', '', '', '.'], (string) $v));
        if ($s === '' || !is_numeric($s)) {
            return null;
        }
        $x = (float) $s;

        return round(str_contains((string) $v, '%') || $x > 1 ? $x / 100 : $x, 4);
    }

    private static function nombreSaisi($v): ?float
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        $s = str_replace([' ', "\u{00a0}", ','], ['', '', '.'], (string) $v);

        return is_numeric($s) ? (float) $s : null;
    }

    private static function decouper(string $cellule): array
    {
        preg_match('/^([A-Z]+)(\d+)$/', $cellule, $m);
        $n = 0;
        foreach (str_split($m[1]) as $c) {
            $n = $n * 26 + (ord($c) - 64);
        }

        return [$n, (int) $m[2]];
    }

    private static function lettre(int $n): string
    {
        $s = '';
        while ($n > 0) {
            $r = ($n - 1) % 26;
            $s = chr(65 + $r) . $s;
            $n = intdiv($n - 1, 26);
        }

        return $s;
    }
}
