<?php

namespace App\Services\Hub;

/**
 * Les états financiers SYSCOHADA révisé (système normal) : lignes, références
 * et rattachement des comptes.
 *
 * Le rattachement se fait par préfixe de numéro de compte, sur le SOLDE de
 * chaque compte (jamais ligne d'écriture par ligne d'écriture). La table
 * `liasse_mappings` n'est pas utilisée : elle n'est remplie que par un seeder
 * (LiasseMappingSeeder), qu'aucune migration ne lance, et décrit les cellules de
 * la liasse DGI plutôt que les comptes.
 *
 * Règle de lecture : le préfixe le plus long l'emporte (`6031` avant `603`).
 */
final class PlanSyscohada
{
    // =====================================================================
    // Compte de résultat
    // =====================================================================

    /**
     * Lignes du compte de résultat, dans l'ordre du modèle officiel.
     * [réf, libellé, signe, type] — type : 'produit', 'charge' ou 'solde'.
     */
    public const RESULTAT = [
        ['TA', 'Ventes de marchandises', '+', 'produit'],
        ['RA', 'Achats de marchandises', '−', 'charge'],
        ['RB', 'Variation de stocks de marchandises', '−/+', 'charge'],
        ['XA', 'MARGE COMMERCIALE', '', 'solde'],
        ['TB', 'Ventes de produits fabriqués', '+', 'produit'],
        ['TC', 'Travaux, services vendus', '+', 'produit'],
        ['TD', 'Produits accessoires', '+', 'produit'],
        ['XB', "CHIFFRE D'AFFAIRES", '', 'solde'],
        ['TE', 'Production stockée (ou déstockage)', '−/+', 'produit'],
        ['TF', 'Production immobilisée', '+', 'produit'],
        ['TG', "Subventions d'exploitation", '+', 'produit'],
        ['TH', 'Autres produits', '+', 'produit'],
        ['TI', "Transferts de charges d'exploitation", '+', 'produit'],
        ['RC', 'Achats de matières premières et fournitures liées', '−', 'charge'],
        ['RD', 'Variation de stocks de matières premières et fournitures liées', '−/+', 'charge'],
        ['RE', 'Autres achats', '−', 'charge'],
        ['RF', "Variation de stocks d'autres approvisionnements", '−/+', 'charge'],
        ['RG', 'Transports', '−', 'charge'],
        ['RH', 'Services extérieurs', '−', 'charge'],
        ['RI', 'Impôts et taxes', '−', 'charge'],
        ['RJ', 'Autres charges', '−', 'charge'],
        ['XC', 'VALEUR AJOUTÉE', '', 'solde'],
        ['RK', 'Charges de personnel', '−', 'charge'],
        ['XD', "EXCÉDENT BRUT D'EXPLOITATION", '', 'solde'],
        ['TJ', "Reprises d'amortissements, provisions et dépréciations", '+', 'produit'],
        ['RL', 'Dotations aux amortissements, aux provisions et dépréciations', '−', 'charge'],
        ['XE', "RÉSULTAT D'EXPLOITATION", '', 'solde'],
        ['TK', 'Revenus financiers et assimilés', '+', 'produit'],
        ['TL', 'Reprises de provisions et dépréciations financières', '+', 'produit'],
        ['TM', 'Transferts de charges financières', '+', 'produit'],
        ['RM', 'Frais financiers et charges assimilées', '−', 'charge'],
        ['RN', 'Dotations aux provisions et aux dépréciations financières', '−', 'charge'],
        ['XF', 'RÉSULTAT FINANCIER', '', 'solde'],
        ['XG', 'RÉSULTAT DES ACTIVITÉS ORDINAIRES', '', 'solde'],
        ['TN', "Produits des cessions d'immobilisations", '+', 'produit'],
        ['TO', 'Autres produits HAO', '+', 'produit'],
        ['RO', "Valeurs comptables des cessions d'immobilisations", '−', 'charge'],
        ['RP', 'Autres charges HAO', '−', 'charge'],
        ['XH', 'RÉSULTAT HORS ACTIVITÉS ORDINAIRES', '', 'solde'],
        ['RQ', 'Participation des travailleurs', '−', 'charge'],
        ['RS', 'Impôts sur le résultat', '−', 'charge'],
        ['XI', 'RÉSULTAT NET', '', 'solde'],
    ];

    /** Comptes de gestion → ligne du compte de résultat (préfixe le plus long). */
    private const COMPTES_RESULTAT = [
        // Classe 6
        '601' => 'RA', '6031' => 'RB', '602' => 'RC', '6032' => 'RD', '603' => 'RF',
        '604' => 'RE', '605' => 'RE', '608' => 'RE', '60' => 'RE',
        '61' => 'RG', '62' => 'RH', '63' => 'RH', '64' => 'RI', '65' => 'RJ', '66' => 'RK',
        '67' => 'RM', '687' => 'RN', '68' => 'RL', '697' => 'RN', '69' => 'RL',
        '6' => 'RJ',
        // Classe 7
        '701' => 'TA', '702' => 'TB', '703' => 'TB', '704' => 'TB', '705' => 'TC', '706' => 'TC',
        '707' => 'TD', '7091' => 'TA', '7092' => 'TB', '7093' => 'TB', '7094' => 'TB',
        '7095' => 'TC', '7096' => 'TC', '70' => 'TD',
        '71' => 'TG', '72' => 'TF', '73' => 'TE', '75' => 'TH', '77' => 'TK',
        '781' => 'TI', '787' => 'TM', '78' => 'TI',
        '797' => 'TL', '79' => 'TJ',
        '7' => 'TH',
        // Classe 8 (80 n'existe pas : un tel compte reste hors du résultat, comme dans les KPI)
        '81' => 'RO', '82' => 'TN', '83' => 'RP', '84' => 'TO', '85' => 'RP', '86' => 'TO',
        '87' => 'RQ', '88' => 'TO', '89' => 'RS',
    ];

    /** Ligne du compte de résultat d'un compte de gestion, ou null. */
    public static function ligneResultat(string $numero): ?string
    {
        return self::parPrefixe($numero, self::COMPTES_RESULTAT);
    }

    /**
     * Montants des lignes du compte de résultat et de ses soldes (XA…XI).
     *
     * @param  array<string, float>  $soldes  numéro de compte → solde débit − crédit
     * @return array{0: array<string, float>, 1: array<int, string>}  [réf → montant, comptes non rattachés]
     */
    public static function compteDeResultat(array $soldes): array
    {
        $m = array_fill_keys(array_column(self::RESULTAT, 0), 0.0);
        $types = array_column(self::RESULTAT, 3, 0);
        $hors = [];

        foreach ($soldes as $numero => $solde) {
            $ref = self::ligneResultat((string) $numero);
            if ($ref === null) {
                $hors[] = (string) $numero;
                continue;
            }
            // Produits : crédit − débit ; charges : débit − crédit.
            $m[$ref] += $types[$ref] === 'produit' ? -$solde : $solde;
        }

        $m['XA'] = $m['TA'] - $m['RA'] - $m['RB'];
        $m['XB'] = $m['TA'] + $m['TB'] + $m['TC'] + $m['TD'];
        $m['XC'] = $m['XB'] + $m['TE'] + $m['TF'] + $m['TG'] + $m['TH'] + $m['TI']
            - $m['RA'] - $m['RB'] - $m['RC'] - $m['RD'] - $m['RE'] - $m['RF']
            - $m['RG'] - $m['RH'] - $m['RI'] - $m['RJ'];
        $m['XD'] = $m['XC'] - $m['RK'];
        $m['XE'] = $m['XD'] + $m['TJ'] - $m['RL'];
        $m['XF'] = $m['TK'] + $m['TL'] + $m['TM'] - $m['RM'] - $m['RN'];
        $m['XG'] = $m['XE'] + $m['XF'];
        $m['XH'] = $m['TN'] + $m['TO'] - $m['RO'] - $m['RP'];
        $m['XI'] = $m['XG'] + $m['XH'] - $m['RQ'] - $m['RS'];

        return [$m, $hors];
    }

    // =====================================================================
    // Bilan
    // =====================================================================

    /**
     * [réf, libellé, type, niveau, composantes] — type : 'ligne', 'groupe'
     * (ligne portant la somme de ses composantes), 'sous_total', 'total', 'titre'.
     */
    public const ACTIF = [
        [null, 'ACTIF IMMOBILISÉ', 'titre', 0, []],
        ['AD', 'Immobilisations incorporelles', 'groupe', 0, ['AE', 'AF', 'AG', 'AH']],
        ['AE', 'Frais de développement et de prospection', 'ligne', 1, []],
        ['AF', 'Brevets, licences, logiciels et droits similaires', 'ligne', 1, []],
        ['AG', 'Fonds commercial et droit au bail', 'ligne', 1, []],
        ['AH', 'Autres immobilisations incorporelles', 'ligne', 1, []],
        ['AI', 'Immobilisations corporelles', 'groupe', 0, ['AJ', 'AK', 'AL', 'AM', 'AN']],
        ['AJ', 'Terrains', 'ligne', 1, []],
        ['AK', 'Bâtiments', 'ligne', 1, []],
        ['AL', 'Aménagements, agencements et installations', 'ligne', 1, []],
        ['AM', 'Matériel, mobilier et actifs biologiques', 'ligne', 1, []],
        ['AN', 'Matériel de transport', 'ligne', 1, []],
        ['AP', 'Avances et acomptes versés sur immobilisations', 'ligne', 0, []],
        ['AQ', 'Immobilisations financières', 'groupe', 0, ['AR', 'AS']],
        ['AR', 'Titres de participation', 'ligne', 1, []],
        ['AS', 'Autres immobilisations financières', 'ligne', 1, []],
        ['AZ', 'TOTAL ACTIF IMMOBILISÉ', 'sous_total', 0, ['AD', 'AI', 'AP', 'AQ']],
        [null, 'ACTIF CIRCULANT', 'titre', 0, []],
        ['BA', 'Actif circulant HAO', 'ligne', 0, []],
        ['BB', 'Stocks et encours', 'ligne', 0, []],
        ['BG', 'Créances et emplois assimilés', 'groupe', 0, ['BH', 'BI', 'BJ']],
        ['BH', 'Fournisseurs, avances versées', 'ligne', 1, []],
        ['BI', 'Clients', 'ligne', 1, []],
        ['BJ', 'Autres créances', 'ligne', 1, []],
        ['BK', 'TOTAL ACTIF CIRCULANT', 'sous_total', 0, ['BA', 'BB', 'BG']],
        [null, 'TRÉSORERIE-ACTIF', 'titre', 0, []],
        ['BQ', 'Titres de placement', 'ligne', 0, []],
        ['BR', 'Valeurs à encaisser', 'ligne', 0, []],
        ['BS', 'Banques, chèques postaux, caisse et assimilés', 'ligne', 0, []],
        ['BT', 'TOTAL TRÉSORERIE-ACTIF', 'sous_total', 0, ['BQ', 'BR', 'BS']],
        ['BU', 'Écart de conversion-Actif', 'ligne', 0, []],
        ['BZ', 'TOTAL GÉNÉRAL', 'total', 0, ['AZ', 'BK', 'BT', 'BU']],
    ];

    public const PASSIF = [
        [null, 'CAPITAUX PROPRES ET RESSOURCES ASSIMILÉES', 'titre', 0, []],
        ['CA', 'Capital', 'ligne', 1, []],
        ['CB', 'Apporteurs capital non appelé (−)', 'ligne', 1, []],
        ['CD', 'Primes liées au capital social', 'ligne', 1, []],
        ['CE', 'Écarts de réévaluation', 'ligne', 1, []],
        ['CF', 'Réserves indisponibles', 'ligne', 1, []],
        ['CG', 'Réserves libres', 'ligne', 1, []],
        ['CH', 'Report à nouveau (+ ou −)', 'ligne', 1, []],
        ['CJ', "Résultat net de l'exercice (bénéfice + ou perte −)", 'ligne', 1, []],
        ['CL', "Subventions d'investissement", 'ligne', 1, []],
        ['CM', 'Provisions réglementées', 'ligne', 1, []],
        ['CP', 'TOTAL CAPITAUX PROPRES ET RESSOURCES ASSIMILÉES', 'sous_total', 0, ['CA', 'CB', 'CD', 'CE', 'CF', 'CG', 'CH', 'CJ', 'CL', 'CM']],
        [null, 'DETTES FINANCIÈRES ET RESSOURCES ASSIMILÉES', 'titre', 0, []],
        ['DA', 'Emprunts et dettes financières diverses', 'ligne', 1, []],
        ['DB', 'Dettes de location-acquisition', 'ligne', 1, []],
        ['DC', 'Provisions pour risques et charges', 'ligne', 1, []],
        ['DD', 'TOTAL DETTES FINANCIÈRES ET RESSOURCES ASSIMILÉES', 'sous_total', 0, ['DA', 'DB', 'DC']],
        ['DF', 'TOTAL RESSOURCES STABLES', 'sous_total', 0, ['CP', 'DD']],
        [null, 'PASSIF CIRCULANT', 'titre', 0, []],
        ['DH', 'Dettes circulantes HAO', 'ligne', 1, []],
        ['DI', 'Clients, avances reçues', 'ligne', 1, []],
        ['DJ', "Fournisseurs d'exploitation", 'ligne', 1, []],
        ['DK', 'Dettes fiscales et sociales', 'ligne', 1, []],
        ['DM', 'Autres dettes', 'ligne', 1, []],
        ['DN', 'Provisions pour risques à court terme', 'ligne', 1, []],
        ['DP', 'TOTAL PASSIF CIRCULANT', 'sous_total', 0, ['DH', 'DI', 'DJ', 'DK', 'DM', 'DN']],
        [null, 'TRÉSORERIE-PASSIF', 'titre', 0, []],
        ['DQ', "Banques, crédits d'escompte", 'ligne', 1, []],
        ['DR', 'Banques, établissements financiers et crédits de trésorerie', 'ligne', 1, []],
        ['DT', 'TOTAL TRÉSORERIE-PASSIF', 'sous_total', 0, ['DQ', 'DR']],
        ['DV', 'Écart de conversion-Passif', 'ligne', 0, []],
        ['DZ', 'TOTAL GÉNÉRAL', 'total', 0, ['DF', 'DP', 'DT', 'DV']],
    ];

    /** Immobilisations (montant brut) : numéro de compte brut → ligne. */
    private const IMMOBILISATIONS = [
        '211' => 'AE', '2181' => 'AE', '2191' => 'AE',
        '212' => 'AF', '213' => 'AF', '214' => 'AF', '2193' => 'AF',
        '215' => 'AG', '216' => 'AG',
        '21' => 'AH', '20' => 'AH',
        '22' => 'AJ',
        '231' => 'AK', '232' => 'AK', '233' => 'AK', '237' => 'AK', '2391' => 'AK',
        '234' => 'AL', '235' => 'AL', '238' => 'AL', '2392' => 'AL', '2393' => 'AL',
        '23' => 'AK',
        '245' => 'AN', '2495' => 'AN', '24' => 'AM',
        '25' => 'AP',
        '26' => 'AR',
        '27' => 'AS',
    ];

    /** Capitaux et dettes financières (classe 1) → ligne du passif. */
    private const CLASSE_1 = [
        '109' => 'CB', '105' => 'CD', '106' => 'CE', '10' => 'CA',
        '111' => 'CF', '112' => 'CF', '113' => 'CF', '11' => 'CG',
        '12' => 'CH', '13' => 'CH',
        '14' => 'CL', '15' => 'CM', '16' => 'DA', '17' => 'DB', '18' => 'DA', '19' => 'DC',
    ];

    /**
     * La place d'un compte de bilan (classes 1 à 5), selon son solde.
     *
     * @return array{0: string, 1: string, 2: string}|null  [côté actif|passif, réf, colonne brut|amort|net]
     */
    public static function ligneBilan(string $n, float $solde): ?array
    {
        $classe = $n[0] ?? '';

        switch ($classe) {
            case '1':
                // Comptes de liaison débiteurs : une créance.
                if (str_starts_with($n, '18') && $solde > 0) {
                    return ['actif', 'BJ', 'brut'];
                }
                return ['passif', self::parPrefixe($n, self::CLASSE_1) ?? 'CA', 'net'];

            case '2':
                // 28x amortissements, 29x dépréciations : ils suivent le compte brut 2x.
                if (str_starts_with($n, '28') || str_starts_with($n, '29')) {
                    $brut = '2' . substr($n, 2);
                    return ['actif', self::parPrefixe($brut, self::IMMOBILISATIONS) ?? 'AH', 'amort'];
                }
                return ['actif', self::parPrefixe($n, self::IMMOBILISATIONS) ?? 'AH', 'brut'];

            case '3':
                return ['actif', 'BB', str_starts_with($n, '39') ? 'amort' : 'brut'];

            case '4':
                if (str_starts_with($n, '499')) {
                    return str_starts_with($n, '4998') ? ['passif', 'DH', 'net'] : ['passif', 'DN', 'net'];
                }
                if (str_starts_with($n, '49')) {
                    $ref = match (true) {
                        str_starts_with($n, '490') => 'BH',
                        str_starts_with($n, '491') => 'BI',
                        str_starts_with($n, '498') => 'BA',
                        default                    => 'BJ',
                    };
                    return ['actif', $ref, 'amort'];
                }
                if (str_starts_with($n, '478')) {
                    return ['actif', 'BU', 'brut'];
                }
                if (str_starts_with($n, '479')) {
                    return ['passif', 'DV', 'net'];
                }
                $hao = self::commence($n, ['481', '482', '484', '485', '488']);
                if ($solde >= 0) {
                    $ref = match (true) {
                        $hao                          => 'BA',
                        str_starts_with($n, '40')     => 'BH',
                        str_starts_with($n, '41')     => 'BI',
                        default                       => 'BJ',
                    };
                    return ['actif', $ref, 'brut'];
                }
                $ref = match (true) {
                    $hao                                     => 'DH',
                    str_starts_with($n, '41')                => 'DI',
                    str_starts_with($n, '40')                => 'DJ',
                    self::commence($n, ['42', '43', '44'])   => 'DK',
                    default                                  => 'DM',
                };
                return ['passif', $ref, 'net'];

            case '5':
                if (str_starts_with($n, '59')) {
                    $ref = match (true) {
                        str_starts_with($n, '590') => 'BQ',
                        str_starts_with($n, '591') => 'BR',
                        default                    => 'BS',
                    };
                    return ['actif', $ref, 'amort'];
                }
                if ($solde >= 0) {
                    $ref = match (true) {
                        str_starts_with($n, '50') => 'BQ',
                        str_starts_with($n, '51') => 'BR',
                        default                   => 'BS',
                    };
                    return ['actif', $ref, 'brut'];
                }
                return ['passif', str_starts_with($n, '565') ? 'DQ' : 'DR', 'net'];
        }

        return null;
    }

    // =====================================================================
    // Tableau des flux de trésorerie
    // =====================================================================

    /** [réf, libellé, type, niveau] */
    public const FLUX = [
        ['ZA', 'Trésorerie nette au début de la période (trésorerie actif − trésorerie passif)', 'ligne', 0],
        [null, 'Flux de trésorerie provenant des activités opérationnelles', 'titre', 0],
        ['FA', "Capacité d'autofinancement globale (CAFG)", 'ligne', 1],
        ['FB', '− Variation de l\'actif circulant HAO', 'ligne', 1],
        ['FC', '− Variation des stocks', 'ligne', 1],
        ['FD', '− Variation des créances', 'ligne', 1],
        ['FE', '+ Variation du passif circulant', 'ligne', 1],
        ['ZB', 'Flux de trésorerie provenant des activités opérationnelles (B)', 'sous_total', 0],
        [null, "Flux de trésorerie provenant des activités d'investissement", 'titre', 0],
        ['FF', "− Décaissements liés aux acquisitions d'immobilisations incorporelles", 'ligne', 1],
        ['FG', "− Décaissements liés aux acquisitions d'immobilisations corporelles", 'ligne', 1],
        ['FH', "− Décaissements liés aux acquisitions d'immobilisations financières", 'ligne', 1],
        ['FI', "+ Encaissements liés aux cessions d'immobilisations incorporelles et corporelles", 'ligne', 1],
        ['FJ', "+ Encaissements liés aux cessions d'immobilisations financières", 'ligne', 1],
        ['ZC', "Flux de trésorerie provenant des activités d'investissement (C)", 'sous_total', 0],
        [null, 'Flux de trésorerie provenant du financement par les capitaux propres', 'titre', 0],
        ['FK', '+ Augmentations de capital par apports nouveaux', 'ligne', 1],
        ['FL', "+ Subventions d'investissement reçues", 'ligne', 1],
        ['FM', '− Prélèvements sur le capital', 'ligne', 1],
        ['FN', '− Dividendes versés', 'ligne', 1],
        ['ZD', 'Flux de trésorerie provenant des capitaux propres (D)', 'sous_total', 0],
        [null, 'Trésorerie provenant du financement par les capitaux étrangers', 'titre', 0],
        ['FO', '+ Emprunts', 'ligne', 1],
        ['FP', '+ Autres dettes financières', 'ligne', 1],
        ['FQ', '− Remboursements des emprunts et autres dettes financières', 'ligne', 1],
        ['ZE', 'Flux de trésorerie provenant des capitaux étrangers (E)', 'sous_total', 0],
        ['ZF', 'Flux de trésorerie provenant des activités de financement (D + E)', 'sous_total', 0],
        ['ZX', 'Mouvements non ventilés (écart de construction)', 'ligne', 0],
        ['ZG', 'VARIATION DE LA TRÉSORERIE NETTE DE LA PÉRIODE (B + C + F)', 'sous_total', 0],
        ['ZH', 'Trésorerie nette à la fin de la période (G + A)', 'total', 0],
    ];

    // =====================================================================
    // Outils
    // =====================================================================

    /** La valeur du préfixe le plus long qui commence le numéro. */
    public static function parPrefixe(string $numero, array $table): ?string
    {
        for ($l = min(strlen($numero), 6); $l >= 1; $l--) {
            $prefixe = substr($numero, 0, $l);
            if (isset($table[$prefixe])) {
                return $table[$prefixe];
            }
        }

        return null;
    }

    public static function commence(string $numero, array $prefixes): bool
    {
        foreach ($prefixes as $p) {
            if (str_starts_with($numero, $p)) {
                return true;
            }
        }

        return false;
    }
}
