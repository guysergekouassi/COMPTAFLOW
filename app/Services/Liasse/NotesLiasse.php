<?php

namespace App\Services\Liasse;

/**
 * Notes annexes de la liasse (système normal), calculées depuis la balance
 * N et N-1 avec le rattachement des comptes du modèle DGI.
 *
 * Chaque note renvoie : code, titre, type (vue), lignes et « donnees »
 * (vrai quand au moins un montant est porté : la note est alors imprimée
 * et cochée A dans la fiche R4, sinon N/A).
 */
class NotesLiasse
{
    /** Lignes de la note 3A : libellé, préfixes bruts, groupe. */
    public const IMMO = [
        'inc' => ['IMMOBILISATIONS INCORPORELLES', [
            ['Frais de développement et de prospection', ['211', '2181', '2191']],
            ['Brevets, licences, logiciels, et droits similaires', ['212', '213', '214', '2193']],
            ['Fonds commercial et droit au bail', ['215', '216']],
            ['Autres immobilisations incorporelles', ['217', '2182', '2183', '2184', '2185', '2186', '2187', '2188', '2198']],
        ]],
        'cor' => ['IMMOBILISATIONS CORPORELLES', [
            ['Terrains hors immeuble de placement', []],
            ['Terrains - immeuble de placement', ['22']],
            ['Bâtiments hors immeuble de placement', []],
            ['Bâtiments - immeuble de placement', ['231', '232', '233', '237', '2391']],
            ['Aménagements, agencements et installations', ['234', '235', '238', '2392', '2393']],
            ['Matériel, mobilier et actifs biologiques', ['241', '242', '243', '244', '246', '247', '248', '2494', '2497', '2498']],
            ['Matériel de transport', ['245', '2495']],
        ]],
        'ava' => ['AVANCES ET ACOMPTES VERSES SUR IMMOBILISATIONS', [
            ['Avances et acomptes sur immobilisations incorporelles', ['251']],
            ['Avances et acomptes sur immobilisations corporelles', ['252']],
        ]],
        'fin' => ['IMMOBILISATIONS FINANCIERES', [
            ['Titres de participation', ['26']],
            ['Autres immobilisations financières', ['27']],
        ]],
    ];

    /** Note 3C : amortissements (comptes 28). */
    public const AMORT = [
        'inc' => ['IMMOBILISATIONS INCORPORELLES', [
            ['Frais de développement et de prospection', ['2811']],
            ['Brevets, licences, logiciels et droits similaires', ['2812', '2813', '2814']],
            ['Fonds commercial et droit au bail', ['2815', '2816']],
            ['Autres immobilisations incorporelles', ['2817', '2818']],
        ]],
        'cor' => ['IMMOBILISATIONS CORPORELLES', [
            ['Terrains hors immeuble de placement', []],
            ['Terrains - immeuble de placement', ['2821', '2822']],
            ['Bâtiments hors immeuble de placement', []],
            ['Bâtiments - immeuble de placement', ['2831', '2832', '2833', '2837']],
            ['Aménagements, agencements et installations', ['2834', '2835', '2838']],
            ['Matériel, mobilier et actifs biologiques', ['2841', '2842', '2843', '2844', '2846', '2847', '2848']],
            ['Matériel de transport', ['2845']],
        ]],
    ];

    /** Effectifs (note 27B) : lignes YA à YD (personnel propre) et YH à YK (extérieur). */
    public const QUALIFICATIONS = [
        'a' => ['1. Cadres supérieurs'],
        'b' => ['2. Techniciens supérieurs et cadres moyens'],
        'c' => ['3. Techniciens, agents de maîtrise et ouvriers qualifiés'],
        'd' => ['4. Employés, manœuvres, ouvriers, et apprentis'],
    ];

    // ─────────────────────────────────────────────────────────────────────

    /** Montant d'une famille de comptes dans une balance selon le mode du modèle. */
    public static function montant(?array $balance, array $prefixes, string $mode): float
    {
        if (!$balance || !$prefixes) {
            return 0.0;
        }
        $t = 0.0;
        foreach ($balance as $num => $a) {
            $ok = false;
            foreach ($prefixes as $p) {
                if (str_starts_with((string) $num, (string) $p)) {
                    $ok = true;
                    break;
                }
            }
            if (!$ok) {
                continue;
            }
            $s = (float) $a['solde'];
            $t += match ($mode) {
                'D' => max($s, 0),
                'C' => max(-$s, 0),
                'CD' => -$s,
                'DC' => $s,
                default => 0,
            };
        }

        return round($t, 2);
    }

    public static function pct(float $n, float $n1): ?float
    {
        return abs($n1) < 0.5 ? null : ($n - $n1) / abs($n1) * 100;
    }

    /** Notes « tableau » du fichier Donnees/notes.php. */
    public function tableaux(array $balance, ?array $balanceN1): array
    {
        $defs = require __DIR__ . '/Donnees/notes.php';
        $out = [];
        foreach ($defs as $code => $def) {
            [$titre, $cols, $lignesDef] = $def;
            $lignes = [];
            $cles = [];
            $cumulN = $cumulN1 = 0.0;
            $donnees = false;
            foreach ($lignesDef as $l) {
                [$lib, $mode, $pref] = $l;
                $o = $l[3] ?? [];
                $ligne = ['lib' => $lib, 'mode' => $mode, 'g' => $o['g'] ?? null, 'hach' => !empty($o['hach']), 'n' => null, 'n1' => null];
                if (in_array($mode, ['D', 'C', 'CD', 'DC'], true)) {
                    $ligne['n'] = self::montant($balance, $pref, $mode);
                    $ligne['n1'] = self::montant($balanceN1, $pref, $mode);
                    $cumulN += $ligne['n'];
                    $cumulN1 += $ligne['n1'];
                    $donnees = $donnees || abs($ligne['n']) >= 0.5 || abs($ligne['n1']) >= 0.5;
                } elseif ($mode === 'T') {
                    $ligne['n'] = $cumulN;
                    $ligne['n1'] = $cumulN1;
                    $cumulN = $cumulN1 = 0.0;
                } elseif ($mode === 'X') {
                    $ligne['n'] = $ligne['n1'] = 0.0;
                    foreach ($pref as $c) {
                        $signe = $c[0] === '-' ? -1 : 1;
                        $k = substr($c, 1);
                        $ligne['n'] += $signe * ($cles[$k]['n'] ?? 0);
                        $ligne['n1'] += $signe * ($cles[$k]['n1'] ?? 0);
                    }
                    $cumulN = $cumulN1 = 0.0;
                }
                if (isset($o['k'])) {
                    $cles[$o['k']] = $ligne;
                }
                if ($ligne['n'] !== null) {
                    $ligne['var'] = $ligne['n'] - $ligne['n1'];
                    $ligne['pct'] = self::pct($ligne['n'], $ligne['n1']);
                }
                $lignes[] = $ligne;
            }
            $out[(string) $code] = [
                'code' => (string) $code, 'titre' => $titre, 'type' => 'tableau', 'cols' => $cols,
                'lignes' => $lignes, 'pied' => $def[3] ?? null, 'donnees' => $donnees,
            ];
        }

        return $out;
    }

    /**
     * Note 3A (brutes) ou 3C (amortissements) : ouverture, mouvements de
     * l'exercice hors à-nouveaux, clôture. $mvt(préfixe, 'debit'|'credit').
     */
    public function immobilisations(string $code, array $balance, \Closure $mvt): array
    {
        $amort = $code === '3C';
        $defs = $amort ? self::AMORT : self::IMMO;
        $somme = fn (array $pref, string $sens) => array_sum(array_map(fn ($p) => $mvt($p, $sens), $pref));
        $groupes = [];
        $total = ['a' => 0, 'b' => 0, 'c' => 0, 'd' => 0];
        $donnees = false;
        foreach ($defs as $cle => [$titre, $rows]) {
            $g = ['titre' => $titre, 'lignes' => [], 'a' => 0, 'b' => 0, 'c' => 0, 'd' => 0];
            foreach ($rows as [$lib, $pref]) {
                $fin = self::montant($balance, $pref, $amort ? 'CD' : 'DC');
                $aug = $somme($pref, $amort ? 'credit' : 'debit');
                $dim = $somme($pref, $amort ? 'debit' : 'credit');
                $ouv = $fin - $aug + $dim;
                $l = ['lib' => $lib, 'vide' => !$pref, 'a' => $ouv, 'b' => $aug, 'c' => $dim, 'd' => $fin];
                foreach (['a', 'b', 'c', 'd'] as $k) {
                    $g[$k] += $l[$k];
                }
                $donnees = $donnees || abs($fin) >= 0.5 || abs($ouv) >= 0.5;
                $g['lignes'][] = $l;
            }
            foreach (['a', 'b', 'c', 'd'] as $k) {
                $total[$k] += $g[$k];
            }
            $groupes[$cle] = $g;
        }

        return [
            'code' => $code, 'type' => $amort ? 'n3c' : 'n3a',
            'titre' => $amort ? 'IMMOBILISATIONS (AMORTISSEMENTS)' : 'IMMOBILISATIONS (BRUTES)',
            'groupes' => $groupes, 'total' => $total, 'donnees' => $donnees,
        ];
    }

    /** Note 13 : capital, associés saisis dans l'identification. */
    public function capital(array $ident, array $bilan): array
    {
        $assoc = $ident['associes'] ?? [];
        $nominal = (float) str_replace([' ', ','], ['', '.'], (string) ($ident['valeur_nominale'] ?? ''));
        $total = 0.0;
        foreach ($assoc as &$a) {
            $nb = (float) str_replace([' ', ','], ['', '.'], (string) ($a['nombre'] ?? ''));
            $a['montant'] = $nb * $nominal;
            $total += $a['montant'];
        }

        return [
            'code' => '13', 'type' => 'n13', 'titre' => 'CAPITAL', 'nominal' => $nominal, 'associes' => $assoc,
            'total' => $total ?: (float) ($bilan['passif']['CA']['net'] ?? 0),
            'donnees' => abs((float) ($bilan['passif']['CA']['net'] ?? 0)) >= 0.5 || $assoc,
        ];
    }

    /** Note 27B : effectifs et masse salariale saisis pour l'exercice. */
    public function effectifs(array $saisie, array $cr): array
    {
        $e = $saisie;
        $col = ['nm', 'nf', 'rm', 'rf', 'hm', 'hf'];
        $tot = fn (string $bloc) => array_combine($col, array_map(fn ($c) => array_sum(array_map(fn ($q) => (float) ($e[$bloc][$q][$c] ?? 0), array_keys(self::QUALIFICATIONS))), $col));
        $donnees = false;
        foreach (['eff', 'mas', 'ext'] as $b) {
            foreach ((array) ($e[$b] ?? []) as $q) {
                foreach ((array) $q as $v) {
                    $donnees = $donnees || (float) $v != 0;
                }
            }
        }

        return [
            'code' => '27B', 'type' => 'n27b', 'titre' => 'EFFECTIFS, MASSE SALARIALE ET PERSONNEL EXTERIEUR',
            'saisie' => $e, 'totEff' => $tot('eff'), 'totMas' => $tot('mas'), 'totExt' => $tot('ext'),
            'rk' => -(float) ($cr['RK']['montant'] ?? 0), 'donnees' => $donnees || abs((float) ($cr['RK']['montant'] ?? 0)) >= 0.5,
        ];
    }

    /** Note 31 : cinq derniers exercices (N et N-1 calculés, plus anciens laissés vides). */
    public function cinqExercices(array $bilan, ?array $bilanN1, array $cr, ?array $crN1, array $balance, ?array $balanceN1, array $effectifs, array $saisies): array
    {
        $m = fn (?array $c, string $r) => $c ? (float) ($c[$r]['montant'] ?? 0) : null;
        $eff = array_sum($effectifs['totEff'] ?? []);
        $col = function (?array $b, ?array $c, ?array $bal, bool $courant) use ($m, $eff, $saisies) {
            if (!$b || !$c) {
                return null;
            }

            return [
                'capital' => (float) ($b['passif']['CA']['net'] ?? 0),
                'ca' => $m($c, 'XB'),
                'rao' => $m($c, 'XD'),
                'participation' => -$m($c, 'RQ'),
                'impot' => -$m($c, 'RS'),
                'resultat' => $m($c, 'XI'),
                'distribue' => $courant ? ($saisies['dividende_propose'] ?? null) : null,
                'effectif' => $courant ? ($eff ?: null) : ($saisies['effectif_n1'] ?? null),
                'masse' => self::montant($bal, ['661', '662', '663'], 'DC'),
                'avantages' => self::montant($bal, ['664', '668'], 'DC'),
                'exterieur' => self::montant($bal, ['667'], 'DC'),
            ];
        };

        return [
            'code' => '31', 'type' => 'n31', 'titre' => 'REPARTITION DU RESULTAT ET AUTRES ELEMENTS CARACTERISTIQUES DES CINQ DERNIERS EXERCICES',
            'cols' => [$col($bilan, $cr, $balance, true), $col($bilanN1, $crN1, $balanceN1, false), null, null, null],
            'donnees' => true,
        ];
    }

    /** Note 34 : indicateurs financiers. */
    public function indicateurs(array $bilan, ?array $bilanN1, array $cr, ?array $crN1, array $tft, ?array $tftN1, array $balance, ?array $balanceN1): array
    {
        $calc = function (?array $b, ?array $c, ?array $t, ?array $bal) {
            if (!$b || !$c) {
                return null;
            }
            $m = fn ($r) => (float) ($c[$r]['montant'] ?? 0);
            $a = $b['actif'];
            $p = $b['passif'];
            $v = [];
            $v['ca'] = $m('XB');
            $v['mc'] = $m('XA');
            $v['va'] = $m('XC');
            $v['ebe'] = $m('XD');
            $v['re'] = $m('XE');
            $v['rf'] = $m('XF');
            $v['rao'] = $m('XG');
            $v['hao'] = $m('XH');
            $v['rn'] = $m('XI');
            $v['vc654'] = self::montant($bal, ['654'], 'DC');
            $v['pc754'] = -self::montant($bal, ['754'], 'CD');
            $v['cafe'] = $v['ebe'] + $v['vc654'] + $v['pc754'];
            $v['revfin'] = $m('TK');
            $v['gainch'] = self::montant($bal, ['776'], 'CD') ?: null;
            $v['trfin'] = $m('TM');
            $v['phao'] = self::montant($bal, ['84', '86', '88'], 'CD');
            $v['trhao'] = self::montant($bal, ['848'], 'CD');
            $v['ffin'] = $m('RM');
            $v['perch'] = ($x = self::montant($bal, ['676'], 'DC')) ? -$x : null;
            $v['chao'] = $m('RP');
            $v['part'] = $m('RQ');
            $v['impot'] = $m('RS');
            $v['cafg'] = $v['cafe'] + $v['revfin'] + $v['trfin'] + $v['phao'] + $v['trhao'] + $v['ffin'] + $v['chao'] + $v['part'] + $v['impot'];
            $v['dividendes'] = null;
            $v['autofin'] = $v['cafg'];
            $cp = (float) $p['CP']['net'];
            $df = (float) $p['DA']['net'] + (float) $p['DB']['net'];
            $v['rent_eco'] = ($cp + $df) != 0 ? $v['re'] / ($cp + $df) * 100 : null;
            $v['rent_fin'] = $cp != 0 ? $v['rn'] / $cp * 100 : null;
            $v['cp'] = $cp;
            $v['dfin'] = (float) $p['DD']['net'];
            $v['rs'] = $v['cp'] + $v['dfin'];
            $v['ai'] = -(float) $a['AZ']['net'];
            $v['fr'] = $v['rs'] + $v['ai'];
            $v['ace'] = (float) $a['BK']['net'] - (float) $a['BA']['net'];
            $v['pce'] = -((float) $p['DP']['net'] - (float) $p['DH']['net']);
            $v['bfe'] = $v['ace'] + $v['pce'];
            $v['achao'] = (float) $a['BA']['net'];
            $v['pchao'] = -(float) $p['DH']['net'];
            $v['bfhao'] = $v['achao'] + $v['pchao'];
            $v['bfg'] = $v['bfe'] + $v['bfhao'];
            $v['tn'] = $v['fr'] - $v['bfg'];
            $v['tn_ctrl'] = (float) $a['BT']['net'] - (float) $p['DT']['net'];
            $l = $t['lignes'] ?? [];
            $v['fop'] = (float) ($l['ZB'] ?? 0);
            $v['finv'] = (float) ($l['ZC'] ?? 0);
            $v['ffi'] = (float) ($l['ZF'] ?? 0);
            $v['vtn'] = (float) ($l['ZG'] ?? 0);
            $v['efb'] = (float) $p['DA']['net'] + (float) $p['DB']['net'] + (float) $p['DT']['net'];
            $v['tra'] = -(float) $a['BT']['net'];
            $v['efn'] = $v['efb'] + $v['tra'];

            return $v;
        };

        return [
            'code' => '34', 'type' => 'n34', 'titre' => 'FICHE DE SYNTHESE DES PRINCIPAUX INDICATEURS FINANCIERS',
            'n' => $calc($bilan, $cr, $tft, $balance), 'n1' => $calc($bilanN1, $crN1, $tftN1, $balanceN1), 'donnees' => true,
        ];
    }

    /** Note 37 : détermination de l'impôt (réintégrations / déductions saisies). */
    public function impot(array $cr, array $saisies): array
    {
        $lire = function (string $cle) use ($saisies) {
            $v = json_decode((string) ($saisies[$cle] ?? ''), true);

            return is_array($v) ? array_values($v) : [];
        };
        $num = fn ($x) => (float) str_replace([' ', "\u{00a0}", ','], ['', '', '.'], (string) $x);
        $blocs = [];
        foreach (['reintegrer' => 5, 'deduire' => 5, 'deficits' => 2, 'differes' => 2, 'a_differer' => 2] as $cle => $n) {
            $l = array_pad(array_slice($lire('n37_' . $cle), 0, $n), $n, ['lib' => '', 'montant' => '']);
            $blocs[$cle] = ['lignes' => $l, 'total' => array_sum(array_map(fn ($x) => $num($x['montant'] ?? 0), $l))];
        }
        $rn = (float) ($cr['XI']['montant'] ?? 0);
        $avant = $rn + $blocs['reintegrer']['total'] - $blocs['deduire']['total'];
        $fiscal = $avant - $blocs['deficits']['total'] - $blocs['differes']['total'] + $blocs['a_differer']['total'];
        $taux = isset($saisies['n37_taux']) && $saisies['n37_taux'] !== '' ? $num($saisies['n37_taux']) : 25.0;

        return [
            'code' => '37', 'type' => 'n37', 'titre' => 'DETERMINATION IMPÔTS SUR LE RESULTAT (2)',
            'rn' => $rn, 'blocs' => $blocs, 'avant' => $avant, 'fiscal' => $fiscal, 'taux' => $taux,
            'imf' => $saisies['n37_imf'] ?? null,
            'donnees' => abs($rn) >= 0.5 || abs((float) ($cr['RS']['montant'] ?? 0)) >= 0.5,
        ];
    }

    /** Note 2 : textes obligatoires (saisis, sinon proposés). */
    public function informations(array $saisies, string $regime): array
    {
        $systeme = $regime === 'smt' ? 'Le système minimal de trésorerie est appliqué.' : 'Le système normal est appliqué.';
        $defaut = [
            'a' => 'Ces états ont été présentés selon le SYSCOHADA Révisé.',
            'b' => "L'entreprise tient la comptabilité suivant les prescriptions du SYSCOHADA REVISE. {$systeme} La comptabilité est tenue chronologiquement sur un système informatique permettant d'éditer des journaux, un grand livre et une balance. Les pièces sont numérotées. Les principes suivants sont respectés : prudence, transparence, importance significative, intangibilité du bilan, coût historique, continuité de l'exploitation, permanence des méthodes, spécialisation des exercices. La comptabilité est tenue en français et en francs CFA.",
            'c' => 'Rien à Signaler',
            'd' => 'Rien à Signaler',
        ];
        $t = [];
        foreach ($defaut as $k => $v) {
            // Sans saisie, le texte proposé ; un texte effacé sur la feuille reste vide.
            $t[$k] = ($saisies['n2_' . $k] ?? null) === null ? $v : trim((string) $saisies['n2_' . $k]);
        }

        return ['code' => '2', 'type' => 'n2', 'titre' => 'INFORMATIONS OBLIGATOIRES', 'textes' => $t, 'donnees' => true];
    }

    // ─────────────────────────────────────────────────────────────────────

    /** Commentaire proposé à partir des chiffres de la note (règles simples, sans IA). */
    public static function proposer(array $note): string
    {
        $fmt = fn ($v) => number_format(round($v), 0, ',', ' ');
        $phrases = [];
        if (($note['type'] ?? '') === 'tableau') {
            $total = null;
            $details = [];
            foreach ($note['lignes'] as $l) {
                if ($l['n'] === null) {
                    continue;
                }
                if ($l['g']) {
                    $total ??= $l;
                    $last = $l;
                } elseif (in_array($l['mode'], ['D', 'C', 'CD', 'DC'], true) && (abs($l['n']) >= 0.5 || abs($l['n1']) >= 0.5)) {
                    $details[] = $l;
                }
            }
            $ref = $last ?? $total;
            if ($ref) {
                $txt = sprintf('Le total s\'élève à %s FCFA contre %s FCFA en N-1', $fmt($ref['n']), $fmt($ref['n1']));
                if ($ref['pct'] !== null) {
                    $txt .= sprintf(', soit une %s de %s %%', $ref['n'] >= $ref['n1'] ? 'hausse' : 'baisse', number_format(abs($ref['pct']), 2, ',', ' '));
                }
                $phrases[] = $txt . '.';
            }
            usort($details, fn ($a, $b) => abs($b['var']) <=> abs($a['var']));
            foreach (array_slice($details, 0, 3) as $l) {
                if (abs($l['var']) < 0.5) {
                    continue;
                }
                $phrases[] = sprintf('%s : %s FCFA (%s%s FCFA par rapport à N-1).', trim(str_replace("\n", ' ', $l['lib'])), $fmt($l['n']), $l['var'] >= 0 ? '+' : '-', $fmt(abs($l['var'])));
            }
        } elseif (in_array($note['type'] ?? '', ['n3a', 'n3c'], true)) {
            $t = $note['total'];
            $phrases[] = sprintf('Montant à l\'ouverture : %s FCFA ; %s de l\'exercice : %s FCFA ; diminutions : %s FCFA ; montant à la clôture : %s FCFA.',
                $fmt($t['a']), $note['type'] === 'n3c' ? 'dotations' : 'acquisitions', $fmt($t['b']), $fmt($t['c']), $fmt($t['d']));
        }

        return $phrases ? implode("\n", $phrases) : 'Rien à signaler.';
    }
}
