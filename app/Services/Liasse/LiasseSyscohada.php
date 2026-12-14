<?php

namespace App\Services\Liasse;

use App\Models\ExerciceComptable;
use App\Services\CompteResultatSyscohada;
use Illuminate\Support\Facades\DB;

/**
 * États de la liasse DGI (SYSCOHADA révisé) calculés directement depuis la
 * balance de clôture, avec les règles de l'outil Excel DGI « Système Normal » :
 *
 *  - la balance est prise compte par compte, en solde débiteur OU créditeur ;
 *  - actif brut = soldes DÉBITEURS (immobilisations, stocks, créances, trésorerie) ;
 *  - amortissements / dépréciations (28, 29, 39, 49, 59) = crédit − débit ;
 *  - capitaux propres et dettes financières (10 à 19) = crédit − débit ;
 *  - passif circulant et trésorerie-passif = soldes CRÉDITEURS ;
 *  - un compte va sur la ligne dont le préfixe est le plus long ;
 *  - un compte qui ne trouve aucune ligne est signalé (l'Excel l'ignore sans le dire).
 */
class LiasseSyscohada
{
    /** Actif : ref => [libellé, note, préfixes du brut (solde débiteur), préfixes des amortissements (C − D)] */
    public const ACTIF = [
        'AD' => ['IMMOBILISATIONS INCORPORELLES', '3', 'T', ['AE', 'AF', 'AG', 'AH']],
        'AE' => ['Frais de développement et de prospection', '', ['211', '2181', '2191'], ['2811', '2911', '2919']],
        'AF' => ['Brevets, licences, logiciels, et droits similaires', '', ['212', '213', '214', '2193'], ['2812', '2813', '2814', '2912', '2913', '2914']],
        'AG' => ['Fonds commercial et droit au bail', '', ['215', '216'], ['2815', '2816', '2915', '2916']],
        'AH' => ['Autres immobilisations incorporelles', '', ['217', '2182', '2183', '2184', '2188', '2198', '21', '20'], ['2817', '2818', '2917', '281', '291', '280', '290']],
        'AI' => ['IMMOBILISATIONS CORPORELLES', '3', 'T', ['AJ', 'AK', 'AL', 'AM', 'AN']],
        'AJ' => ['Terrains (1) dont Placement en Net……/……', '', ['22'], ['282', '292']],
        'AK' => ['Bâtiments (1) dont Placement en Net……/……', '', ['231', '232', '233', '237', '2391', '23'], ['2831', '2832', '2833', '2837', '2931', '2932', '2933', '2937', '2939', '283', '293']],
        'AL' => ['Aménagements, agencements et installations', '', ['234', '235', '238', '2392', '2393', '2394', '2395', '2398'], ['2834', '2835', '2838', '2934', '2935', '2938']],
        'AM' => ['Matériel, mobilier et actifs biologiques', '', ['24'], ['284', '294']],
        'AN' => ['Matériel de transport', '', ['245', '2495'], ['2845', '2945']],
        'AP' => ['AVANCES ET ACOMPTES VERSÉS SUR IMMOBILISATIONS', '3', ['25'], ['295']],
        'AQ' => ['IMMOBILISATIONS FINANCIÈRES', '4', 'T', ['AR', 'AS']],
        'AR' => ['Titres de participation', '', ['26'], ['296']],
        'AS' => ['Autres immobilisations financières', '', ['27'], ['297']],
        'AZ' => ['TOTAL ACTIF IMMOBILISÉ', '', 'T', ['AD', 'AI', 'AP', 'AQ']],
        'BA' => ['ACTIF CIRCULANT H.A.O.', '5', ['485', '488'], ['498']],
        'BB' => ['STOCKS ET ENCOURS', '6', ['31', '32', '33', '34', '35', '36', '37', '38'], ['39']],
        'BG' => ['CRÉANCES ET EMPLOIS ASSIMILÉS', '', 'T', ['BH', 'BI', 'BJ']],
        'BH' => ['Fournisseurs avances versées', '17', ['40'], ['490']],
        'BI' => ['Clients', '7', ['41'], ['491']],
        'BJ' => ['Autres créances', '8', ['185', '186', '187', '188', '42', '43', '44', '45', '46', '47', '481', '482', '484', '4991', '4997', '4998'], ['492', '493', '494', '495', '496', '497']],
        'BK' => ['TOTAL ACTIF CIRCULANT', '', 'T', ['BA', 'BB', 'BG']],
        'BQ' => ['Titres de placement', '9', ['50'], ['590']],
        'BR' => ['Valeurs à encaisser', '10', ['51', '56'], ['591']],
        'BS' => ['Banques, chèques postaux, caisse et assimilés', '11', ['52', '53', '54', '55', '57', '58'], ['592', '593', '594']],
        'BT' => ['TOTAL TRÉSORERIE-ACTIF', '', 'T', ['BQ', 'BR', 'BS']],
        'BU' => ['Écart de conversion-Actif', '12', ['478'], []],
        'BZ' => ['TOTAL GÉNÉRAL', '', 'T', ['AZ', 'BK', 'BT', 'BU']],
    ];

    /**
     * Passif : ref => [libellé, note, mode, préfixes | composantes]
     * mode N = crédit − débit (net), C = solde créditeur seul, T = total, R = résultat.
     */
    public const PASSIF = [
        'CA' => ['Capital', '13', 'N', ['101', '102', '103', '104', '10']],
        'CB' => ['Apporteurs capital non appelé (-)', '13', 'N', ['109']],
        'CD' => ['Primes liées au capital social', '14', 'N', ['105']],
        'CE' => ['Écarts de réévaluation', '3e', 'N', ['106']],
        'CF' => ['Réserves indisponibles', '14', 'N', ['111', '112', '113', '11']],
        'CG' => ['Réserves libres', '14', 'N', ['118']],
        'CH' => ['Report à nouveau (+ ou -)', '14', 'N', ['12']],
        'CJ' => ['Résultat net de l\'exercice (bénéfice + ou perte -)', '', 'R', ['13']],
        'CL' => ['Subventions d\'investissement', '15', 'N', ['14']],
        'CM' => ['Provisions réglementées', '15', 'N', ['15']],
        'CP' => ['TOTAL CAPITAUX PROPRES ET RESSOURCES ASSIMILÉES', '', 'T', ['CA', 'CB', 'CD', 'CE', 'CF', 'CG', 'CH', 'CJ', 'CL', 'CM']],
        'DA' => ['Emprunts et dettes financières diverses', '16', 'N', ['16', '181', '182', '183', '184']],
        'DB' => ['Dettes de location acquisition', '16', 'N', ['17']],
        'DC' => ['Provisions pour risques et charges', '16', 'N', ['19']],
        'DD' => ['TOTAL DETTES FINANCIÈRES ET RESSOURCES ASSIMILÉES', '', 'T', ['DA', 'DB', 'DC']],
        'DF' => ['TOTAL RESSOURCES STABLES', '', 'T', ['CP', 'DD']],
        'DH' => ['Dettes circulantes H.A.O.', '5', 'C', ['481', '482', '484', '485', '488', '4998']],
        'DI' => ['Clients, avances reçues', '7', 'C', ['41']],
        'DJ' => ['Fournisseurs d\'exploitation', '17', 'C', ['40']],
        'DK' => ['Dettes fiscales et sociales', '18', 'C', ['42', '43', '44']],
        'DM' => ['Autres dettes', '19', 'C', ['185', '186', '187', '188', '45', '46', '47', '478']],
        'DN' => ['Provisions pour risques à court terme', '19', 'C', ['4991', '4997', '599']],
        'DP' => ['TOTAL PASSIF CIRCULANT', '', 'T', ['DH', 'DI', 'DJ', 'DK', 'DM', 'DN']],
        'DQ' => ['Banques, crédits d\'escompte', '20', 'C', ['564', '565']],
        'DR' => ['Banques, établissements financiers et crédits de trésorerie', '20', 'C', ['50', '51', '52', '53', '54', '55', '56', '57', '58']],
        'DT' => ['TOTAL TRÉSORERIE-PASSIF', '', 'T', ['DQ', 'DR']],
        'DV' => ['Écart de conversion-Passif', '12', 'C', ['479']],
        'DZ' => ['TOTAL GÉNÉRAL', '', 'T', ['DF', 'DP', 'DT', 'DV']],
    ];

    /** Lignes grisées (sous-totaux et totaux) dans les modèles DGI. */
    public const GRISES = ['AD', 'AI', 'AQ', 'AZ', 'BG', 'BK', 'BT', 'BZ', 'CP', 'DD', 'DF', 'DP', 'DT', 'DZ'];

    /** TFT : ref => [libellé, note, signe affiché] */
    public const TFT = [
        'ZA' => ['Trésorerie nette au 1er janvier (Trésorerie actif N-1 - Trésorerie passif N-1)', 'A'],
        '_1' => ['Flux de trésorerie provenant des activités opérationnelles', ''],
        'FA' => ['Capacité d\'Autofinancement Globale (CAFG)', ''],
        'FB' => ['- Actif circulant HAO (1)', ''],
        'FC' => ['- Variation des stocks', ''],
        'FD' => ['- Variation des créances', ''],
        'FE' => ['+ Variation du passif circulant (1)', ''],
        '_BF' => ['Variation du BF lié aux activités opérationnelles (FB+FC+FD+FE) :', ''],
        'ZB' => ['Flux de trésorerie provenant des activités opérationnelles (Somme FA à FE)', 'B'],
        '_2' => ['Flux de trésorerie provenant des activités d\'investissements', ''],
        'FF' => ['- Décaissements liés aux acquisitions d\'immobilisations incorporelles', ''],
        'FG' => ['- Décaissements liés aux acquisitions d\'immobilisations corporelles', ''],
        'FH' => ['- Décaissements liés aux acquisitions d\'immobilisations financières', ''],
        'FI' => ['+ Encaissements liés aux cessions d\'immobilisations incorporelles et corporelles', ''],
        'FJ' => ['+ Encaissements liés aux cessions d\'immobilisations financières', ''],
        'ZC' => ['Flux de trésorerie provenant des activités d\'investissement (somme FF à FJ)', 'C'],
        '_3' => ['Flux de trésorerie provenant du financement par les capitaux propres', ''],
        'FK' => ['+ Augmentations de capital par apports nouveaux', ''],
        'FL' => ['+ Subventions d\'investissement reçues', ''],
        'FM' => ['- Prélèvements sur le capital', ''],
        'FN' => ['- Dividendes versés', ''],
        'ZD' => ['Flux de trésorerie provenant des capitaux propres (somme FK à FN)', 'D'],
        '_4' => ['Trésorerie provenant du financement par les capitaux étrangers', ''],
        'FO' => ['+ Emprunts (2)', ''],
        'FP' => ['+ Autres dettes financières diverses (3)', ''],
        'FQ' => ['- Remboursements des emprunts et autres dettes financières', ''],
        'ZE' => ['Flux de trésorerie provenant des capitaux étrangers (somme FO à FQ)', 'E'],
        'ZF' => ['Flux de trésorerie provenant des activités de financement (D+E)', 'F'],
        'ZG' => ['VARIATION DE LA TRÉSORERIE NETTE DE LA PÉRIODE (B+C+F)', 'G'],
        'ZH' => ['Trésorerie nette au 31 Décembre (G+A) Contrôle : Trésorerie actif N - Trésorerie passif N =', 'H'],
    ];

    /** Lignes du TFT saisissables (la valeur calculée sert de proposition). */
    public const TFT_SAISIES = ['FF', 'FG', 'FH', 'FI', 'FJ', 'FK', 'FL', 'FM', 'FN', 'FO', 'FP', 'FQ'];

    public function __construct(private CompteResultatSyscohada $cr) {}

    // ─────────────────────────────────────────────────────────────────────
    //  Balance
    // ─────────────────────────────────────────────────────────────────────

    /** Balance de clôture : numero => [intitule, debit, credit, solde]. */
    public function balance(?ExerciceComptable $ex, int $companyId): array
    {
        if (!$ex) {
            return [];
        }

        $out = [];
        $rows = DB::table('ecriture_comptables as e')
            ->join('plan_comptables as p', 'p.id', '=', 'e.plan_comptable_id')
            ->where('e.company_id', $companyId)
            ->where('e.exercices_comptables_id', $ex->id)
            ->groupBy('p.numero_de_compte', 'p.intitule')
            ->selectRaw('p.numero_de_compte as numero, p.intitule, SUM(e.debit) as debit, SUM(e.credit) as credit')
            ->orderBy('p.numero_de_compte')
            ->get();
        foreach ($rows as $r) {
            $num = (string) $r->numero;
            $d = (float) $r->debit;
            $c = (float) $r->credit;
            if (isset($out[$num])) {
                $out[$num]['debit'] += $d;
                $out[$num]['credit'] += $c;
            } else {
                $out[$num] = ['numero' => $num, 'intitule' => $r->intitule, 'debit' => $d, 'credit' => $c];
            }
        }
        foreach ($out as &$a) {
            $a['solde'] = round($a['debit'] - $a['credit'], 2);
        }

        return $out;
    }

    private static function index(array $paires): array
    {
        uksort($paires, fn ($a, $b) => strlen((string) $b) <=> strlen((string) $a) ?: strcmp((string) $a, (string) $b));

        return $paires;
    }

    private static function trouver(string $numero, array $index): ?string
    {
        foreach ($index as $prefixe => $ref) {
            if (str_starts_with($numero, (string) $prefixe)) {
                return $ref;
            }
        }

        return null;
    }

    // ─────────────────────────────────────────────────────────────────────
    //  Bilan
    // ─────────────────────────────────────────────────────────────────────

    /**
     * @return array{actif: array, passif: array, nonRattaches: array, xi: float}
     */
    public function bilan(?ExerciceComptable $ex, int $companyId, ?array $balance = null): array
    {
        $balance ??= $this->balance($ex, $companyId);

        $idxBrut = $idxAmort = $idxNet = $idxCredit = [];
        foreach (self::ACTIF as $ref => $def) {
            if ($def[2] === 'T') {
                continue;
            }
            foreach ($def[2] as $p) {
                $idxBrut[$p] = $ref;
            }
            foreach ($def[3] as $p) {
                $idxAmort[$p] = $ref;
            }
        }
        foreach (self::PASSIF as $ref => [, , $mode, $prefixes]) {
            if ($mode === 'N' || $mode === 'R') {
                foreach ($prefixes as $p) {
                    $idxNet[$p] = $ref;
                }
            } elseif ($mode === 'C') {
                foreach ($prefixes as $p) {
                    $idxCredit[$p] = $ref;
                }
            }
        }
        $idxBrut = self::index($idxBrut);
        $idxAmort = self::index($idxAmort);
        $idxNet = self::index($idxNet);
        $idxCredit = self::index($idxCredit);

        $actif = [];
        foreach (self::ACTIF as $ref => $def) {
            $actif[$ref] = ['ref' => $ref, 'libelle' => $def[0], 'note' => $def[1], 'total' => $def[2] === 'T', 'brut' => 0.0, 'amort' => 0.0, 'net' => 0.0, 'comptes' => []];
        }
        $passif = [];
        foreach (self::PASSIF as $ref => [$lib, $note, $mode]) {
            $passif[$ref] = ['ref' => $ref, 'libelle' => $lib, 'note' => $note, 'total' => $mode === 'T', 'net' => 0.0, 'comptes' => []];
        }

        $nonRattaches = [];
        foreach ($balance as $num => $a) {
            $num = (string) $num;
            $classe = $num[0] ?? '';
            if (in_array($classe, ['6', '7', '8'], true) || abs($a['solde']) < 0.005) {
                continue;
            }
            $place = false;

            // Amortissements et dépréciations : crédit − débit.
            if ($ref = self::trouver($num, $idxAmort)) {
                $actif[$ref]['amort'] += -$a['solde'];
                $actif[$ref]['comptes'][] = ['numero' => $num, 'intitule' => $a['intitule'], 'montant' => $a['solde'], 'colonne' => 'amort'];
                continue;
            }

            // Capitaux propres et dettes financières : crédit − débit (net).
            if (in_array($classe, ['1'], true) && !str_starts_with($num, '185') && !str_starts_with($num, '186') && !str_starts_with($num, '187') && !str_starts_with($num, '188')) {
                if ($ref = self::trouver($num, $idxNet)) {
                    $passif[$ref]['net'] += -$a['solde'];
                    $passif[$ref]['comptes'][] = ['numero' => $num, 'intitule' => $a['intitule'], 'montant' => -$a['solde']];
                    continue;
                }
            }

            if ($a['solde'] > 0 && ($ref = self::trouver($num, $idxBrut))) {
                $actif[$ref]['brut'] += $a['solde'];
                $actif[$ref]['comptes'][] = ['numero' => $num, 'intitule' => $a['intitule'], 'montant' => $a['solde'], 'colonne' => 'brut'];
                $place = true;
            } elseif ($a['solde'] < 0 && ($ref = self::trouver($num, $idxCredit))) {
                $passif[$ref]['net'] += -$a['solde'];
                $passif[$ref]['comptes'][] = ['numero' => $num, 'intitule' => $a['intitule'], 'montant' => -$a['solde']];
                $place = true;
            }

            if (!$place) {
                $nonRattaches[] = ['numero' => $num, 'intitule' => $a['intitule'], 'solde' => $a['solde']];
            }
        }

        // Résultat : XI du compte de résultat + résultat déjà viré en 13.
        $xi = $this->compteResultatDepuisBalance($balance)['XI']['montant'];
        $passif['CJ']['net'] += $xi;

        foreach ($actif as $ref => &$l) {
            if (!$l['total']) {
                $l['net'] = $l['brut'] - $l['amort'];
            }
        }
        unset($l);
        foreach (self::ACTIF as $ref => $def) {
            if ($def[2] === 'T') {
                foreach (['brut', 'amort', 'net'] as $col) {
                    $actif[$ref][$col] = array_sum(array_map(fn ($r) => $actif[$r][$col], $def[3]));
                }
            }
        }
        foreach (self::PASSIF as $ref => [, , $mode, $composantes]) {
            if ($mode === 'T') {
                $passif[$ref]['net'] = array_sum(array_map(fn ($r) => $passif[$r]['net'], $composantes));
            }
        }

        return ['actif' => $actif, 'passif' => $passif, 'nonRattaches' => $nonRattaches, 'xi' => $xi];
    }

    // ─────────────────────────────────────────────────────────────────────
    //  Compte de résultat (lignes TA → XI)
    // ─────────────────────────────────────────────────────────────────────

    public function compteResultatDepuisBalance(array $balance): array
    {
        return $this->cr->depuisSoldes(array_map(fn ($a) => (object) $a, array_values($balance)))['lignes'];
    }

    // ─────────────────────────────────────────────────────────────────────
    //  TFT (méthode DGI : FA…FQ, ZA…ZH)
    // ─────────────────────────────────────────────────────────────────────

    /**
     * @param array $saisies valeurs saisies pour FF…FQ (prioritaires sur le calcul)
     */
    public function tft(ExerciceComptable $ex, int $companyId, array $bilanN, ?array $bilanN1, array $crN, array $saisies = []): array
    {
        $a = $bilanN['actif'];
        $p = $bilanN['passif'];
        $a1 = $bilanN1['actif'] ?? null;
        $p1 = $bilanN1['passif'] ?? null;
        $v = fn ($tab, $ref, $col = 'net') => $tab ? (float) $tab[$ref][$col] : 0.0;
        $m = fn ($ref) => (float) ($crN[$ref]['montant'] ?? 0);

        $l = [];
        $l['ZA'] = $v($a1, 'BT') - $v($p1, 'DT');
        // CAFG = résultat net − (dotations, VNC des cessions : charges négatives) − reprises − produits de cession.
        $l['FA'] = $m('XI') - $m('RL') - $m('TJ') - $m('RO') - $m('TN') - $m('RN') - $m('TL');
        $l['FB'] = -($v($a, 'BA') - $v($a1, 'BA'));
        $l['FC'] = -($v($a, 'BB') - $v($a1, 'BB'));
        $l['FD'] = -($v($a, 'BG') - $v($a1, 'BG'));
        $l['FE'] = $v($p, 'DP') - $v($p1, 'DP');
        $l['_BF'] = $l['FB'] + $l['FC'] + $l['FD'] + $l['FE'];
        $l['ZB'] = $l['FA'] + $l['_BF'];

        // Mouvements de l'exercice hors reports à nouveau, pour proposer FF…FQ.
        $mv = $this->mouvementsHorsAN($ex, $companyId);
        $propose = [
            'FF' => -$mv('21', 'debit'),
            'FG' => -($mv('22', 'debit') + $mv('23', 'debit') + $mv('24', 'debit')),
            'FH' => -($mv('26', 'debit') + $mv('27', 'debit')),
            'FI' => $mv('821', 'credit') + $mv('822', 'credit'),
            'FJ' => $mv('826', 'credit'),
            'FK' => $mv('101', 'credit') + $mv('102', 'credit') + $mv('103', 'credit') + $mv('104', 'credit'),
            'FL' => $mv('14', 'credit'),
            'FM' => -($mv('101', 'debit') + $mv('102', 'debit') + $mv('103', 'debit') + $mv('104', 'debit')),
            'FN' => -$mv('465', 'debit'),
            'FO' => $mv('161', 'credit') + $mv('162', 'credit') + $mv('1661', 'credit') + $mv('1662', 'credit'),
            'FP' => $mv('163', 'credit') + $mv('164', 'credit') + $mv('165', 'credit') + $mv('167', 'credit') + $mv('168', 'credit') + $mv('17', 'credit') + $mv('18', 'credit'),
            'FQ' => -($mv('16', 'debit') + $mv('17', 'debit')),
        ];
        $source = [];
        foreach (self::TFT_SAISIES as $ref) {
            if (isset($saisies[$ref]) && $saisies[$ref] !== '' && $saisies[$ref] !== null && is_numeric(str_replace([' ', ','], ['', '.'], (string) $saisies[$ref]))) {
                $l[$ref] = (float) str_replace([' ', ','], ['', '.'], (string) $saisies[$ref]);
                $source[$ref] = 'saisie';
            } else {
                $l[$ref] = (float) $propose[$ref];
                $source[$ref] = 'calcul';
            }
        }
        $l['ZC'] = $l['FF'] + $l['FG'] + $l['FH'] + $l['FI'] + $l['FJ'];
        $l['ZD'] = $l['FK'] + $l['FL'] + $l['FM'] + $l['FN'];
        $l['ZE'] = $l['FO'] + $l['FP'] + $l['FQ'];
        $l['ZF'] = $l['ZD'] + $l['ZE'];
        $l['ZG'] = $l['ZB'] + $l['ZC'] + $l['ZF'];
        $l['ZH'] = $l['ZA'] + $l['ZG'];
        $controle = $v($a, 'BT') - $v($p, 'DT');

        return ['lignes' => $l, 'source' => $source, 'controle' => $controle, 'ecart' => round($l['ZH'] - $controle, 2)];
    }

    /** Fonction (préfixe, 'debit'|'credit') => total des mouvements de l'exercice hors à-nouveaux. */
    public function mouvementsHorsAN(ExerciceComptable $ex, int $companyId): \Closure
    {
        $rows = DB::table('ecriture_comptables as e')
            ->join('plan_comptables as p', 'p.id', '=', 'e.plan_comptable_id')
            ->where('e.company_id', $companyId)
            ->where('e.exercices_comptables_id', $ex->id)
            ->where(fn ($q) => $q->whereNull('e.is_ran')->orWhere('e.is_ran', 0))
            ->groupBy('p.numero_de_compte')
            ->selectRaw('p.numero_de_compte as numero, SUM(e.debit) as d, SUM(e.credit) as c')
            ->get();

        return function (string $prefixe, string $sens) use ($rows): float {
            $t = 0.0;
            foreach ($rows as $r) {
                if (str_starts_with((string) $r->numero, $prefixe)) {
                    $t += (float) ($sens === 'debit' ? $r->d : $r->c);
                }
            }

            return $t;
        };
    }

    // ─────────────────────────────────────────────────────────────────────
    //  État complémentaire n°1 : détail des charges
    // ─────────────────────────────────────────────────────────────────────

    public function detailCharges(array $crN, ?array $crN1): array
    {
        $groupes = [];
        foreach ($crN as $ref => $l) {
            if ($l['type'] !== 'C') {
                continue;
            }
            $n1 = [];
            foreach ($crN1[$ref]['comptes'] ?? [] as $c) {
                $n1[$c['numero']] = $c;
            }
            $comptes = [];
            foreach ($l['comptes'] as $c) {
                $comptes[$c['numero']] = ['numero' => $c['numero'], 'intitule' => $c['intitule'], 'n' => -$c['montant'], 'n1' => isset($n1[$c['numero']]) ? -$n1[$c['numero']]['montant'] : 0.0];
                unset($n1[$c['numero']]);
            }
            foreach ($n1 as $c) {
                $comptes[$c['numero']] = ['numero' => $c['numero'], 'intitule' => $c['intitule'], 'n' => 0.0, 'n1' => -$c['montant']];
            }
            ksort($comptes, SORT_STRING);
            $groupes[$ref] = [
                'ref' => $ref,
                'libelle' => $l['libelle'],
                'comptes' => array_values($comptes),
                'n' => -$l['montant'],
                'n1' => isset($crN1[$ref]) ? -$crN1[$ref]['montant'] : 0.0,
            ];
        }

        return $groupes;
    }

    // ─────────────────────────────────────────────────────────────────────
    //  Système minimal de trésorerie
    // ─────────────────────────────────────────────────────────────────────

    public const SMT_RESULTAT = [
        'KA' => ['Recettes sur ventes ou prestations de services', '7'],
        'KB' => ['Autres recettes sur activités', '7'],
        'KX' => ['TOTAL DES RECETTES SUR PRODUITS (A) (non compris les recettes non encaissées)', '7'],
        'JA' => ['Dépenses sur achats', '7'],
        'JB' => ['Dépenses sur loyers', '7'],
        'JC' => ['Dépenses sur salaires', '7'],
        'JD' => ['Dépenses sur impôts et taxes', '7'],
        'JE' => ['Charges d\'intérêts', '7'],
        'JF' => ['Autres dépenses sur activités', '7'],
        'JX' => ['TOTAL DÉPENSES SUR CHARGES (B) (non compris les charges non décaissées)', '7'],
        'KZ' => ['SOLDE (C) = (A) - (B)', '7'],
        'VA' => ['+ Variation des stocks sur les achats [N - (N-1)] (D)', '7'],
        'VB' => ['+ Variation des créances (E)', '7'],
        'VC' => ['- Variation des dettes d\'exploitation (F)', '7'],
        'JG' => ['DOTATIONS AUX AMORTISSEMENTS (G)', '7'],
        'KZC' => ['RÉSULTAT DE L\'EXERCICE   H = C + D + E - F - G', '7'],
    ];

    /**
     * Recettes et dépenses : chaque pièce qui touche un compte de trésorerie
     * (52 à 58) est ventilée selon la nature des autres comptes de la pièce.
     * Les virements de compte à compte (pièce 100 % trésorerie) sont neutres.
     */
    public function smtJournal(ExerciceComptable $ex, int $companyId): array
    {
        $pieces = DB::table('ecriture_comptables as e')
            ->join('plan_comptables as p', 'p.id', '=', 'e.plan_comptable_id')
            ->where('e.company_id', $companyId)
            ->where('e.exercices_comptables_id', $ex->id)
            ->where(fn ($q) => $q->whereNull('e.is_ran')->orWhere('e.is_ran', 0))
            ->whereRaw("(p.numero_de_compte LIKE '52%' OR p.numero_de_compte LIKE '53%' OR p.numero_de_compte LIKE '54%' OR p.numero_de_compte LIKE '55%' OR p.numero_de_compte LIKE '57%' OR p.numero_de_compte LIKE '58%')")
            ->distinct()
            ->pluck('e.n_saisie');

        $lignes = $pieces->isEmpty() ? collect() : DB::table('ecriture_comptables as e')
            ->join('plan_comptables as p', 'p.id', '=', 'e.plan_comptable_id')
            ->where('e.company_id', $companyId)
            ->where('e.exercices_comptables_id', $ex->id)
            ->whereIn('e.n_saisie', $pieces->all())
            ->select('e.n_saisie', 'e.date', 'e.description_operation', 'p.numero_de_compte as numero', 'e.debit', 'e.credit')
            ->orderBy('e.date')->orderBy('e.n_saisie')
            ->get();

        $estTreso = fn ($n) => (bool) preg_match('/^5[234578]/', (string) $n);
        $journal = [];
        $totaux = array_fill_keys(['KA', 'KB', 'JA', 'JB', 'JC', 'JD', 'JE', 'JF'], 0.0);
        // Colonnes de ventilation de la note 7 (journal de trésorerie du modèle DGI).
        $ventilation = array_fill_keys(['ventes', 'autres_recettes', 'materiel', 'marchandises', 'matieres', 'loyers', 'salaires', 'impots', 'prelevements', 'autres_depenses'], 0.0);

        foreach ($lignes->groupBy('n_saisie') as $piece => $ls) {
            $first = $ls->first();
            $recette = 0.0;
            $depense = 0.0;
            foreach ($ls as $l) {
                if ($estTreso($l->numero)) {
                    continue;
                }
                $montant = (float) $l->credit - (float) $l->debit;
                $n = (string) $l->numero;
                // Apports, emprunts et leurs remboursements, investissements : flux de trésorerie du journal
                // qui ne sont ni des recettes ni des dépenses du compte de résultat.
                $horsResultat = (bool) preg_match('/^(10|16|17|2)/', $n);
                if ($montant > 0) {
                    $cat = (str_starts_with($n, '70') || str_starts_with($n, '41')) ? 'KA' : 'KB';
                    $ventilation[$cat === 'KA' ? 'ventes' : 'autres_recettes'] += $montant;
                    $recette += $montant;
                    if ($horsResultat) {
                        continue;
                    }
                } elseif ($montant < 0) {
                    $depense += -$montant;
                    // Prélèvements de l'exploitant (compte 108) : sortie de trésorerie qui n'est pas une charge.
                    if (str_starts_with($n, '108')) {
                        $ventilation['prelevements'] += -$montant;

                        continue;
                    }
                    if ($horsResultat) {
                        $ventilation[str_starts_with($n, '2') ? 'materiel' : 'autres_depenses'] += -$montant;

                        continue;
                    }
                    $cat = match (true) {
                        str_starts_with($n, '60') || str_starts_with($n, '40') => 'JA',
                        str_starts_with($n, '622') => 'JB',
                        str_starts_with($n, '66') || str_starts_with($n, '42') || str_starts_with($n, '43') => 'JC',
                        str_starts_with($n, '64') || str_starts_with($n, '44') => 'JD',
                        str_starts_with($n, '67') => 'JE',
                        default => 'JF',
                    };
                    $col = match ($cat) {
                        'JA' => str_starts_with($n, '601') ? 'marchandises' : 'matieres',
                        'JB' => 'loyers', 'JC' => 'salaires', 'JD' => 'impots',
                        default => 'autres_depenses',
                    };
                    $ventilation[$col] += -$montant;
                } else {
                    continue;
                }
                $totaux[$cat] += abs($montant);
            }
            if ($recette || $depense) {
                $journal[] = ['date' => $first->date, 'piece' => $piece, 'libelle' => $first->description_operation, 'recette' => $recette, 'depense' => $depense];
            }
        }

        return ['journal' => $journal, 'totaux' => $totaux, 'ventilation' => $ventilation];
    }

    public function smt(ExerciceComptable $ex, int $companyId, array $bilanN, ?array $bilanN1, ?array $balance = null, ?array $balanceN1 = null): array
    {
        $balance ??= $this->balance($ex, $companyId);
        $j = $this->smtJournal($ex, $companyId);
        $t = $j['totaux'];
        $a = $bilanN['actif'];
        $a1 = $bilanN1['actif'] ?? null;
        $p = $bilanN['passif'];
        $p1 = $bilanN1['passif'] ?? null;
        $v = fn ($tab, $ref, $col = 'net') => $tab ? (float) $tab[$ref][$col] : 0.0;

        $r = [];
        $r['KA'] = $t['KA'];
        $r['KB'] = $t['KB'];
        $r['KX'] = $r['KA'] + $r['KB'];
        foreach (['JA', 'JB', 'JC', 'JD', 'JE', 'JF'] as $k) {
            $r[$k] = $t[$k];
        }
        $r['JX'] = $r['JA'] + $r['JB'] + $r['JC'] + $r['JD'] + $r['JE'] + $r['JF'];
        $r['KZ'] = $r['KX'] - $r['JX'];
        $r['VA'] = $v($a, 'BB') - $v($a1, 'BB');
        $r['VB'] = $v($a, 'BI', 'brut') - $v($a1, 'BI', 'brut');
        $r['VC'] = $v($p, 'DJ') - $v($p1, 'DJ');
        $dot = 0.0;
        foreach ($balance as $num => $acc) {
            $num = (string) $num;
            if (str_starts_with($num, '68') || str_starts_with($num, '69')) {
                $dot += $acc['solde'];
            }
        }
        $r['JG'] = $dot;
        $r['KZC'] = $r['KZ'] + $r['VA'] + $r['VB'] - $r['VC'] - $r['JG'];

        [$actif, $passif] = $this->smtBilan($bilanN, $balance, $r['KZC']);

        return ['resultat' => $r, 'actif' => $actif, 'passif' => $passif, 'journal' => $j['journal'], 'totaux' => $t, 'ventilation' => $j['ventilation']];
    }

    /**
     * Bilan SMT d'un bilan SN et de sa balance ; HB = résultat donné, HA équilibre.
     *
     * @return array{0: array, 1: array} [actif, passif]
     */
    public function smtBilan(array $bilanN, array $balance, float $hb): array
    {
        $a = $bilanN['actif'];
        $p = $bilanN['passif'];
        $v = fn ($tab, $ref, $col = 'net') => $tab ? (float) $tab[$ref][$col] : 0.0;

        $caisse = $banque = 0.0;
        foreach ($balance as $num => $acc) {
            $num = (string) $num;
            if (str_starts_with($num, '57')) {
                $caisse += $acc['solde'];
            } elseif (preg_match('/^5[2-6]/', $num) || str_starts_with($num, '58')) {
                $banque += $acc['solde'];
            }
        }
        $actif = [
            'GA' => ['Immobilisations (2) (3)', '3', $v($a, 'AZ')],
            'GB' => ['Stocks', '4', $v($a, 'BB')],
            'GC' => ['Clients et débiteurs divers', '5 & 8', $v($a, 'BA') + $v($a, 'BG') + $v($a, 'BQ')],
            'GD' => ['Caisse', '', $caisse],
            'GF' => ['Banque (en + ou en -)', '', $banque],
        ];
        $gz = array_sum(array_column($actif, 2));
        $actif['GZ'] = ['TOTAL ACTIF', '', $gz];

        $hc = $v($p, 'DA') + $v($p, 'DB');
        $hd = $v($p, 'DH') + $v($p, 'DI') + $v($p, 'DJ') + $v($p, 'DK') + $v($p, 'DM') + $v($p, 'DN');
        $passif = [
            'HA' => ['Capitaux propres hors résultat', '', $gz - $hb - $hc - $hd],
            'HB' => ['Résultat de l\'exercice (en + ou en -)', '', $hb],
            'HC' => ['Emprunt', '6', $hc],
            'HD' => ['Fournisseurs et créditeurs divers', '5 & 9', $hd],
        ];
        $passif['HZ'] = ['TOTAL PASSIF', '', $gz];

        return [$actif, $passif];
    }

    /**
     * Colonne N-1 du bilan SMT reconstruite depuis les à-nouveaux : pas de compte
     * de résultat (resultat = null) ; HB = résultat encore au compte 13 (CJ).
     */
    public function smtOuverture(array $bilanN1, array $balanceN1): array
    {
        [$actif, $passif] = $this->smtBilan($bilanN1, $balanceN1, (float) $bilanN1['passif']['CJ']['net']);

        return ['resultat' => null, 'actif' => $actif, 'passif' => $passif, 'journal' => [], 'totaux' => [], 'ventilation' => []];
    }
}
