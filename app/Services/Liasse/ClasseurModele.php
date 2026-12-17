<?php

namespace App\Services\Liasse;

/**
 * Calcule les feuilles du classeur Excel du modèle DGI (notes et états
 * supplémentaires extraits dans Donnees/modeles) à partir de la balance :
 * les formules du classeur (SUM, IF, VLOOKUP sur la balance « TABLEBAK »,
 * feuilles de contrôle Ctrl_Actif / Ctrl_Passif…) sont évaluées telles quelles.
 * Les cellules de saisie vides du modèle prennent les valeurs saisies pour l'exercice.
 */
class ClasseurModele
{
    /** Clé de fichier => nom de la feuille dans le classeur. */
    public const FEUILLES = [
        '1' => 'NOTE 1', '3B' => 'NOTE 3B', '3C_BIS' => 'NOTE 3C BIS', '3D' => 'NOTE 3D', '3E' => 'NOTE 3E', '5' => 'NOTE 5',
        '8A' => 'NOTE 8A', '8B' => 'NOTE 8B', '8C' => 'NOTE 8C', '12' => 'NOTE 12', '15B' => 'NOTE 15B', '16B' => 'NOTE 16B',
        '16B_BIS' => 'NOTE 16B BIS', '16C' => 'NOTE 16C', '28' => 'NOTE 28', '32' => 'NOTE 32', '33' => 'NOTE 33', '35' => 'NOTE 35',
        '38' => 'NOTE 38', '39' => 'NOTE 39', 'COMP_TVA_2' => 'COMP-TVA (2)', 'SUPPL1' => 'SUPPL1', 'SUPPL2' => 'SUPPL2',
        'SUPPL3' => 'SUPPL3', 'SUPPL5' => 'SUPPL5', 'SUPPL6' => 'SUPPL6', 'SUPPL7' => 'SUPPL7',
    ];

    /** Lignes d'en-tête (identification) des feuilles : rendues par l'en-tête commun de la liasse. */
    public const LIGNES_ENTETE = 7;

    private static array $modeles = [];
    private static ?array $calculs = null;

    private array $memo = [];
    private array $pile = [];

    /**
     * @param array $table   compte (6 chiffres) => [2 => débit N, 3 => crédit N, 8 => débit N-1, 9 => crédit N-1]
     * @param array $saisies valeurs saisies : "m_<clé>_<cellule>" => valeur
     */
    public function __construct(private array $table, private array $saisies = [])
    {
    }

    public static function modele(string $cle): array
    {
        return self::$modeles[$cle] ??= require __DIR__ . '/Donnees/modeles/' . $cle . '.php';
    }

    private static function calculs(): array
    {
        return self::$calculs ??= require __DIR__ . '/Donnees/modeles/_calculs.php';
    }

    /** Clé de saisie d'une cellule de modèle. */
    public static function cleSaisie(string $cle, string $cellule): string
    {
        return 'm_' . strtolower($cle) . '_' . strtolower($cellule);
    }

    /**
     * Balance au format du classeur : soldes débiteurs et créditeurs par compte à 6 chiffres
     * (un compte plus long est rattaché à ses 6 premiers chiffres, un plus court complété de zéros).
     */
    public static function tableBalance(?array $balance, ?array $balanceN1): array
    {
        $t = [];
        foreach ([[$balance, 2, 3], [$balanceN1, 8, 9]] as [$bal, $cd, $cc]) {
            foreach ((array) $bal as $num => $acc) {
                $n = preg_replace('/\D/', '', (string) $num);
                if ($n === '') {
                    continue;
                }
                $k = (int) substr(str_pad($n, 6, '0'), 0, 6);
                $s = (float) ($acc['solde'] ?? 0);
                $t[$k] ??= [2 => 0.0, 3 => 0.0, 8 => 0.0, 9 => 0.0];
                if ($s >= 0) {
                    $t[$k][$cd] += $s;
                } else {
                    $t[$k][$cc] += -$s;
                }
            }
        }

        return $t;
    }

    /** Cellules de saisie : vides dans le modèle et situées dans un tableau (bordées), hors en-tête. */
    public static function estSaisie(array $m, string $coord, $valeur, array $style): bool
    {
        if ($valeur !== null && $valeur !== '') {
            return false;
        }
        [, $ligne] = self::decouper($coord);
        if ($ligne <= self::LIGNES_ENTETE) {
            return false;
        }

        return ($style['bl'] || $style['br']) && ($style['bt'] || $style['bb']);
    }

    /** Valeur calculée d'une cellule (nombre, texte ou null). */
    public function valeur(string $feuille, string $coord)
    {
        $coord = str_replace('$', '', strtoupper($coord));
        $k = $feuille . '!' . $coord;
        if (array_key_exists($k, $this->memo)) {
            return $this->memo[$k];
        }
        if (isset($this->pile[$k])) {
            return 0; // référence circulaire
        }
        $this->pile[$k] = true;
        $v = $this->brut($feuille, $coord);
        if (is_string($v) && str_starts_with($v, '=')) {
            try {
                $v = $this->evaluer(substr($v, 1), $feuille, $coord);
            } catch (\Throwable $e) {
                $v = null;
            }
        }
        unset($this->pile[$k]);

        return $this->memo[$k] = $v;
    }

    /** Contenu d'une cellule : saisie de l'exercice, sinon cellule du modèle. */
    private function brut(string $feuille, string $coord)
    {
        $cle = array_search($feuille, self::FEUILLES, true);
        if ($cle !== false) {
            $m = self::modele($cle);
            $c = $m['cells'][$coord] ?? null;
            if ($c && self::estSaisie($m, $coord, $c[0], $m['styles'][$c[1]])) {
                $s = $this->saisies[self::cleSaisie($cle, $coord)] ?? null;
                if ($s === null || $s === '') {
                    return null;
                }
                $n = str_replace([' ', "\u{00a0}", ','], ['', '', '.'], (string) $s);

                return is_numeric($n) ? (float) $n : (string) $s;
            }

            return $c[0] ?? null;
        }
        $calc = self::calculs()[$feuille] ?? null;

        return $calc[$coord] ?? null;
    }

    // ─── Formules ──────────────────────────────────────────────────────────

    private array $jetons = [];
    private int $pos = 0;
    private string $feuilleCourante = '';
    private string $celluleCourante = '';

    private function evaluer(string $f, string $feuille, string $coord)
    {
        [$col, $lig] = self::decouper($coord);
        // Somme « depuis X jusqu'à la ligne au-dessus » écrite avec INDIRECT dans le modèle.
        $f = preg_replace_callback(
            '/INDIRECT\(SUBSTITUTE\(ADDRESS\(1,COLUMN\((\$?[A-Z]+\$?\d+)\)\),1,""\)&ROW\(\1\)\):INDIRECT\(SUBSTITUTE\(ADDRESS\(1,COLUMN\((\$?[A-Z]+\$?\d+)?\)\),1,""\)&ROW\((\$?[A-Z]+\$?\d+)?\)-1\)/',
            function ($m) use ($col, $lig) {
                $fin = isset($m[3]) && $m[3] !== '' ? self::decouper(str_replace('$', '', $m[3])) : [$col, $lig];
                $c2 = isset($m[2]) && $m[2] !== '' ? self::decouper(str_replace('$', '', $m[2]))[0] : $col;

                return str_replace('$', '', $m[1]) . ':' . $c2 . ($fin[1] - 1);
            },
            $f
        );
        $sauve = [$this->jetons, $this->pos, $this->feuilleCourante, $this->celluleCourante];
        $this->jetons = self::jetons($f);
        $this->pos = 0;
        $this->feuilleCourante = $feuille;
        $this->celluleCourante = $coord;
        try {
            $v = $this->expression();
        } finally {
            [$this->jetons, $this->pos, $this->feuilleCourante, $this->celluleCourante] = $sauve;
        }

        return is_array($v) ? ($v[0] ?? null) : $v;
    }

    private static function jetons(string $f): array
    {
        $re = '/\s*(?:(?<str>"(?:[^"]|"")*")|(?<ref>(?:\'(?:[^\']|\'\')+\'|[A-Za-z_][A-Za-z0-9_\.]*)!\$?[A-Z]{1,3}\$?\d+(?::\$?[A-Z]{1,3}\$?\d+)?|\$?[A-Z]{1,3}\$?\d+(?::\$?[A-Z]{1,3}\$?\d+)?)(?![A-Za-z0-9_(])|(?<num>\d+(?:\.\d+)?(?:[eE][+-]?\d+)?%?)|(?<fn>[A-Z][A-Z0-9\.]*)\(|(?<nom>[A-Za-z_][A-Za-z0-9_\.]*)|(?<op><>|<=|>=|[-+*\/^&=<>(),:%]))/A';
        $out = [];
        $i = 0;
        $n = strlen($f);
        while ($i < $n) {
            if (!preg_match($re, $f, $m, 0, $i)) {
                if (trim(substr($f, $i)) === '') {
                    break;
                }
                throw new \RuntimeException('Formule illisible : ' . $f);
            }
            $i += strlen($m[0]);
            foreach (['str', 'ref', 'num', 'fn', 'nom', 'op'] as $t) {
                if (isset($m[$t]) && $m[$t] !== '') {
                    $out[] = [$t, $m[$t]];
                    break;
                }
            }
        }

        return $out;
    }

    private function voir(): ?array
    {
        return $this->jetons[$this->pos] ?? null;
    }

    private function prendre(): ?array
    {
        return $this->jetons[$this->pos++] ?? null;
    }

    private function op(string $o): bool
    {
        $j = $this->voir();
        if ($j && $j[0] === 'op' && $j[1] === $o) {
            $this->pos++;

            return true;
        }

        return false;
    }

    private function expression()
    {
        $g = $this->concat();
        while (($j = $this->voir()) && $j[0] === 'op' && in_array($j[1], ['=', '<>', '<', '>', '<=', '>='], true)) {
            $this->pos++;
            $d = $this->concat();
            $a = self::scal($g);
            $b = self::scal($d);
            $g = match ($j[1]) {
                '=' => $a == $b, '<>' => $a != $b, '<' => $a < $b, '>' => $a > $b, '<=' => $a <= $b, default => $a >= $b,
            };
        }

        return $g;
    }

    private function concat()
    {
        $g = $this->additif();
        while ($this->op('&')) {
            $g = (string) self::texte($g) . (string) self::texte($this->additif());
        }

        return $g;
    }

    private function additif()
    {
        $g = $this->multiplicatif();
        while (($j = $this->voir()) && $j[0] === 'op' && in_array($j[1], ['+', '-'], true)) {
            $this->pos++;
            $d = $this->multiplicatif();
            $g = $j[1] === '+' ? self::nombre($g) + self::nombre($d) : self::nombre($g) - self::nombre($d);
        }

        return $g;
    }

    private function multiplicatif()
    {
        $g = $this->puissance();
        while (($j = $this->voir()) && $j[0] === 'op' && in_array($j[1], ['*', '/'], true)) {
            $this->pos++;
            $d = $this->puissance();
            if ($j[1] === '*') {
                $g = self::nombre($g) * self::nombre($d);
            } else {
                $den = self::nombre($d);
                if ($den == 0) {
                    throw new \DivisionByZeroError();
                }
                $g = self::nombre($g) / $den;
            }
        }

        return $g;
    }

    private function puissance()
    {
        $g = $this->unaire();
        while ($this->op('^')) {
            $g = self::nombre($g) ** self::nombre($this->unaire());
        }

        return $g;
    }

    private function unaire()
    {
        if ($this->op('-')) {
            return -self::nombre($this->unaire());
        }
        if ($this->op('+')) {
            return $this->unaire();
        }
        $v = $this->primaire();
        if ($this->op('%')) {
            $v = self::nombre($v) / 100;
        }

        return $v;
    }

    private function primaire()
    {
        $j = $this->prendre();
        if (!$j) {
            return null;
        }
        switch ($j[0]) {
            case 'num':
                return str_ends_with($j[1], '%') ? (float) rtrim($j[1], '%') / 100 : (float) $j[1];
            case 'str':
                return str_replace('""', '"', substr($j[1], 1, -1));
            case 'ref':
                return $this->reference($j[1]);
            case 'nom':
                $n = strtoupper($j[1]);
                if ($n === 'TRUE' || $n === 'VRAI') {
                    return true;
                }
                if ($n === 'FALSE' || $n === 'FAUX') {
                    return false;
                }

                return $n; // nom défini (TABLEBAK)
            case 'fn':
                return $this->fonction(strtoupper($j[1]));
            case 'op':
                if ($j[1] === '(') {
                    $v = $this->expression();
                    $this->op(')');

                    return $v;
                }
        }
        throw new \RuntimeException('Jeton inattendu');
    }

    /** Arguments bruts (non évalués) d'une fonction : positions de jetons. */
    private function arguments(): array
    {
        $args = [];
        if ($this->op(')')) {
            return $args;
        }
        do {
            $j = $this->voir();
            if ($j && $j[0] === 'op' && ($j[1] === ',' || $j[1] === ')')) {
                $args[] = null; // argument vide
            } else {
                $args[] = $this->expression();
            }
        } while ($this->op(','));
        $this->op(')');

        return $args;
    }

    private function fonction(string $nom)
    {
        if ($nom === 'IFERROR') {
            $debut = $this->pos;
            try {
                $v = $this->expression();
                $this->op(',');
                $this->sauter();
                $this->op(')');

                return $v;
            } catch (\Throwable $e) {
                $this->pos = $debut;
                $this->sauter();
                $this->op(',');
                $v = $this->expression();
                $this->op(')');

                return $v;
            }
        }
        if ($nom === 'IF') {
            $c = $this->expression();
            $this->op(',');
            if (self::vrai($c)) {
                $v = $this->expression();
                if ($this->op(',')) {
                    $this->sauter();
                }
                $this->op(')');

                return $v;
            }
            $this->sauter();
            $v = $this->op(',') ? $this->expression() : false;
            $this->op(')');

            return $v;
        }
        if ($nom === 'ISBLANK') {
            $j = $this->voir();
            $v = $this->expression();
            $this->op(')');

            return $v === null || $v === '' || (is_array($v) && !array_filter($v, fn ($x) => $x !== null && $x !== ''));
        }
        $a = $this->arguments();
        $plat = function (array $args) {
            $o = [];
            array_walk_recursive($args, function ($x) use (&$o) {
                $o[] = $x;
            });

            return $o;
        };

        return match ($nom) {
            'SUM' => array_sum(array_map(fn ($x) => is_numeric($x) ? (float) $x : 0, $plat($a))),
            'ABS' => abs(self::nombre($a[0] ?? 0)),
            'ROUND' => round(self::nombre($a[0] ?? 0), (int) self::nombre($a[1] ?? 0)),
            'MAX' => ($v = array_filter($plat($a), 'is_numeric')) ? max($v) : 0,
            'MIN' => ($v = array_filter($plat($a), 'is_numeric')) ? min($v) : 0,
            'AND' => !in_array(false, array_map([self::class, 'vrai'], $plat($a)), true),
            'OR' => in_array(true, array_map([self::class, 'vrai'], $plat($a)), true),
            'VLOOKUP' => $this->recherche($a),
            default => throw new \RuntimeException('Fonction non prise en charge : ' . $nom),
        };
    }

    /** Saute une expression sans l'évaluer (branche non retenue d'un IF / IFERROR). */
    private function sauter(): void
    {
        $prof = 0;
        while ($j = $this->voir()) {
            if ($j[0] === 'fn' || ($j[0] === 'op' && $j[1] === '(')) {
                $prof++;
            } elseif ($j[0] === 'op' && $j[1] === ')') {
                if ($prof === 0) {
                    return;
                }
                $prof--;
            } elseif ($j[0] === 'op' && $j[1] === ',' && $prof === 0) {
                return;
            }
            $this->pos++;
        }
    }

    /** VLOOKUP(compte, TABLEBAK, colonne, 0) sur la balance de l'exercice. */
    private function recherche(array $a)
    {
        $cle = (int) self::nombre($a[0] ?? 0);
        $col = (int) self::nombre($a[2] ?? 2);

        return (float) ($this->table[$cle][$col] ?? 0);
    }

    private function reference(string $r)
    {
        $feuille = $this->feuilleCourante;
        if (str_contains($r, '!')) {
            [$f, $r] = explode('!', $r, 2);
            $feuille = str_replace("''", "'", trim($f, "'"));
        }
        $r = str_replace('$', '', $r);
        if (!str_contains($r, ':')) {
            return $this->valeur($feuille, $r);
        }
        [$a, $b] = explode(':', $r);
        [$c1, $l1] = self::decouper($a);
        [$c2, $l2] = self::decouper($b);
        $out = [];
        for ($l = min($l1, $l2); $l <= max($l1, $l2); $l++) {
            for ($c = min(self::colonne($c1), self::colonne($c2)); $c <= max(self::colonne($c1), self::colonne($c2)); $c++) {
                $out[] = $this->valeur($feuille, self::lettre($c) . $l);
            }
        }

        return $out;
    }

    /**
     * Feuille calculée : valeurs des cellules du corps (ligne de titre comprise)
     * et présence de données (montant calculé non nul ou cellule saisie).
     */
    public function feuille(string $cle): array
    {
        $m = self::modele($cle);
        $nom = self::FEUILLES[$cle];
        $valeurs = [];
        $saisies = [];
        $donnees = false;
        foreach ($m['cells'] as $coord => [$v, $s]) {
            [, $ligne] = self::decouper($coord);
            if ($ligne < self::LIGNES_ENTETE) {
                continue;
            }
            $saisie = self::estSaisie($m, $coord, $v, $m['styles'][$s]);
            $formule = is_string($v) && str_starts_with($v, '=');
            $x = ($saisie || $formule) ? $this->valeur($nom, $coord) : $v;
            $valeurs[$coord] = $x;
            if ($saisie) {
                $saisies[$coord] = self::cleSaisie($cle, $coord);
            }
            if (($saisie && $x !== null && trim((string) $x) !== '') || ($formule && is_numeric($x) && abs((float) $x) >= 0.5)) {
                $donnees = true;
            }
        }

        return ['cle' => $cle, 'valeurs' => $valeurs, 'saisies' => $saisies, 'donnees' => $donnees];
    }

    /** Facteur d'échelle de la feuille pour une largeur utile (mm), comme l'ajustement à la page d'Excel. */
    public static function echelle(array $m, float $largeur): float
    {
        return min(1.0, 0.985 * $largeur / max(1.0, array_sum(array_map(fn ($w) => self::largeurColonne($w), $m['cols']))));
    }

    /** Largeur (mm) d'une colonne Excel exprimée en caractères. */
    public static function largeurColonne(float $w): float
    {
        return floor($w * 7 + 5) * 25.4 / 96;
    }

    /**
     * Découpage du corps (lignes 8 et suivantes) en pages : [première, dernière ligne]
     * par page, sans couper une cellule fusionnée sur plusieurs lignes.
     */
    public static function tranches(array $m, float $s, float $hauteur): array
    {
        [, $fin] = self::decouper($m['zone'][1]);
        $lie = [];
        foreach ($m['merges'] as [$c, , $rs]) {
            [, $l] = self::decouper($c);
            for ($r = $l + 1; $r < $l + $rs; $r++) {
                $lie[$r] = true;
            }
        }
        $out = [];
        $debut = self::LIGNES_ENTETE + 1;
        $h = 0.0;
        for ($r = $debut; $r <= $fin; $r++) {
            $hr = ($m['rows'][$r - 1] ?? 15) * 0.3528 * $s;
            if ($h + $hr > $hauteur && $r > $debut && empty($lie[$r])) {
                $out[] = [$debut, $r - 1];
                $debut = $r;
                $h = 0.0;
            }
            $h += $hr;
        }
        // Un reste de quelques lignes tient dans la marge du bas de la page précédente.
        if ($out && $h < $hauteur * 0.06) {
            $out[count($out) - 1][1] = $fin;
        } else {
            $out[] = [$debut, $fin];
        }

        return $out;
    }

    // ─── Outils ────────────────────────────────────────────────────────────

    public static function decouper(string $coord): array
    {
        preg_match('/^([A-Z]+)(\d+)$/', $coord, $m);

        return [$m[1] ?? 'A', (int) ($m[2] ?? 1)];
    }

    public static function colonne(string $l): int
    {
        $n = 0;
        foreach (str_split($l) as $c) {
            $n = $n * 26 + ord($c) - 64;
        }

        return $n;
    }

    public static function lettre(int $n): string
    {
        $s = '';
        while ($n > 0) {
            $m = ($n - 1) % 26;
            $s = chr(65 + $m) . $s;
            $n = intdiv($n - 1, 26);
        }

        return $s;
    }

    private static function scal($v)
    {
        return is_array($v) ? ($v[0] ?? null) : $v;
    }

    private static function nombre($v): float
    {
        $v = self::scal($v);
        if (is_bool($v)) {
            return $v ? 1.0 : 0.0;
        }
        if (is_string($v)) {
            $t = trim($v);
            if ($t === '') {
                return 0.0;
            }
            if (!is_numeric($t)) {
                throw new \RuntimeException('#VALEUR!');
            }

            return (float) $t;
        }

        return (float) $v;
    }

    private static function texte($v): string
    {
        $v = self::scal($v);
        if (is_float($v) && floor($v) == $v) {
            return (string) (int) $v;
        }

        return (string) $v;
    }

    public static function vrai($v): bool
    {
        $v = self::scal($v);
        if (is_string($v)) {
            return $v !== '';
        }

        return (bool) $v;
    }
}
