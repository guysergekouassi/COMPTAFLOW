<?php

namespace App\Services\Rapprochement;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Lecture d'un relevé bancaire (Excel ou CSV) dont les colonnes varient
 * d'une banque à l'autre.
 *
 *  1. lireLignes()        : cellules brutes (dates Excel converties en Y-m-d) ;
 *  2. detecterEntete()    : première ligne qui ressemble à un en-tête ;
 *  3. proposerMapping()   : colonnes devinées d'après les intitulés ;
 *  4. extraire()          : lignes normalisées selon le mapping choisi.
 *
 * Mapping : ['entete' => n° de ligne (1 = première), 'date' => i, 'libelle' => i,
 *            'reference' => i|null, 'mode' => 'debit_credit'|'montant',
 *            'debit' => i|null, 'credit' => i|null, 'montant' => i|null,
 *            'signe' => 'positif_entree'|'positif_sortie', 'solde' => i|null]
 */
class ReleveBancaireLecteur
{
    public const MAX_LIGNES = 5000;

    private const MOTS = [
        'date'      => ['date operation', 'date op', 'date comptable', 'date', 'jour'],
        'libelle'   => ['libelle', 'libellé', 'designation', 'description', 'motif', 'intitule', 'detail', 'operation', 'nature'],
        'reference' => ['reference', 'ref', 'n piece', 'piece', 'numero', 'cheque', 'n operation'],
        'debit'     => ['debit', 'retrait', 'sortie', 'decaissement', 'montant debit'],
        'credit'    => ['credit', 'versement', 'entree', 'encaissement', 'montant credit'],
        'montant'   => ['montant', 'amount', 'mouvement'],
        'solde'     => ['solde', 'balance', 'cumul'],
    ];

    /** @return array<int, array<int, string|float|int>> */
    public function lireLignes(string $chemin, string $extension): array
    {
        $extension = strtolower($extension);
        if (in_array($extension, ['csv', 'txt'], true)) {
            return $this->lireCsv($chemin);
        }

        $classeur = IOFactory::load($chemin);
        $feuille  = $classeur->getActiveSheet();
        $lignes   = [];
        foreach ($feuille->getRowIterator() as $row) {
            $cells = $row->getCellIterator();
            $cells->setIterateOnlyExistingCells(false);
            $valeurs = [];
            foreach ($cells as $cell) {
                $v = $cell->getCalculatedValue();
                if (is_numeric($v) && ExcelDate::isDateTime($cell)) {
                    $v = ExcelDate::excelToDateTimeObject($v)->format('Y-m-d');
                } elseif ($v instanceof \DateTimeInterface) {
                    $v = $v->format('Y-m-d');
                } elseif ($v === null) {
                    $v = '';
                } elseif (!is_int($v) && !is_float($v)) {
                    $v = trim((string) $v);
                }
                $valeurs[] = $v;
            }
            $lignes[] = $this->rogner($valeurs);
            if (count($lignes) >= self::MAX_LIGNES) {
                break;
            }
        }

        return $this->sansLignesVidesFinales($lignes);
    }

    private function lireCsv(string $chemin): array
    {
        $brut = (string) file_get_contents($chemin);
        $brut = preg_replace('/^\xEF\xBB\xBF/', '', $brut);
        if (!mb_check_encoding($brut, 'UTF-8')) {
            $brut = mb_convert_encoding($brut, 'UTF-8', 'Windows-1252');
        }
        $textes = preg_split('/\r\n|\r|\n/', $brut);

        // Séparateur : celui qui revient le plus sur les premières lignes.
        $echantillon = implode("\n", array_slice($textes, 0, 15));
        $separateur  = ';';
        $max = -1;
        foreach ([';', ',', "\t", '|'] as $s) {
            $n = substr_count($echantillon, $s);
            if ($n > $max) {
                $max = $n;
                $separateur = $s;
            }
        }

        $lignes = [];
        foreach ($textes as $t) {
            $lignes[] = $this->rogner(array_map('trim', str_getcsv($t, $separateur, '"', '')));
            if (count($lignes) >= self::MAX_LIGNES) {
                break;
            }
        }

        return $this->sansLignesVidesFinales($lignes);
    }

    private function rogner(array $valeurs): array
    {
        while ($valeurs && end($valeurs) === '') {
            array_pop($valeurs);
        }

        return $valeurs;
    }

    private function sansLignesVidesFinales(array $lignes): array
    {
        while ($lignes && end($lignes) === []) {
            array_pop($lignes);
        }

        return $lignes;
    }

    /** Numéro (1 = première ligne) de la ligne d'en-tête probable. */
    public function detecterEntete(array $lignes): int
    {
        $meilleure = 1;
        $meilleurScore = 0;
        foreach (array_slice($lignes, 0, 30) as $i => $ligne) {
            $score = 0;
            foreach ($ligne as $v) {
                if (is_string($v) && $v !== '' && $this->champReconnu($v) !== null) {
                    $score++;
                }
            }
            if ($score > $meilleurScore) {
                $meilleurScore = $score;
                $meilleure = $i + 1;
            }
        }

        return $meilleure;
    }

    public function colonnes(array $lignes, int $entete): array
    {
        $titres = $lignes[$entete - 1] ?? [];
        $largeur = 0;
        foreach (array_slice($lignes, $entete - 1, 50) as $l) {
            $largeur = max($largeur, count($l));
        }
        $colonnes = [];
        for ($i = 0; $i < $largeur; $i++) {
            $t = trim((string) ($titres[$i] ?? ''));
            $colonnes[] = $t !== '' ? $t : 'Colonne ' . $this->lettre($i);
        }

        return $colonnes;
    }

    /** Mapping deviné d'après les intitulés des colonnes. */
    public function proposerMapping(array $colonnes, int $entete): array
    {
        $m = ['entete' => $entete, 'date' => null, 'libelle' => null, 'reference' => null, 'mode' => 'debit_credit',
              'debit' => null, 'credit' => null, 'montant' => null, 'signe' => 'positif_entree', 'solde' => null];
        foreach ($colonnes as $i => $titre) {
            $champ = $this->champReconnu($titre);
            if ($champ !== null && $m[$champ] === null) {
                $m[$champ] = $i;
            }
        }
        if ($m['debit'] === null && $m['credit'] === null && $m['montant'] !== null) {
            $m['mode'] = 'montant';
        }

        return $m;
    }

    /**
     * Applique un mapping mémorisé (par intitulés) à un nouveau fichier.
     * Renvoie null si une colonne obligatoire n'est plus retrouvée.
     */
    public function appliquerMemorise(array $memorise, array $lignes): ?array
    {
        $entete   = (int) ($memorise['entete'] ?? 1);
        $colonnes = $this->colonnes($lignes, $entete);
        $index    = [];
        foreach ($colonnes as $i => $t) {
            $index[$this->cle($t)] ??= $i;
        }
        $m = ['entete' => $entete, 'mode' => $memorise['mode'] ?? 'debit_credit', 'signe' => $memorise['signe'] ?? 'positif_entree'];
        foreach (['date', 'libelle', 'reference', 'debit', 'credit', 'montant', 'solde'] as $champ) {
            $titre = $memorise['titres'][$champ] ?? null;
            $m[$champ] = $titre !== null ? ($index[$this->cle($titre)] ?? null) : null;
            if ($titre !== null && $m[$champ] === null) {
                return null;
            }
        }

        return $this->mappingValide($m) ? $m : null;
    }

    /** Version mémorisable : on retient les intitulés, pas seulement les positions. */
    public function aMemoriser(array $mapping, array $colonnes): array
    {
        $titres = [];
        foreach (['date', 'libelle', 'reference', 'debit', 'credit', 'montant', 'solde'] as $champ) {
            $i = $mapping[$champ] ?? null;
            $titres[$champ] = ($i !== null && isset($colonnes[$i])) ? $colonnes[$i] : null;
        }

        return ['entete' => (int) $mapping['entete'], 'mode' => $mapping['mode'], 'signe' => $mapping['signe'] ?? 'positif_entree', 'titres' => $titres];
    }

    public function mappingValide(array $m): bool
    {
        if (($m['date'] ?? null) === null || ($m['libelle'] ?? null) === null) {
            return false;
        }
        if (($m['mode'] ?? 'debit_credit') === 'montant') {
            return ($m['montant'] ?? null) !== null;
        }

        return ($m['debit'] ?? null) !== null || ($m['credit'] ?? null) !== null;
    }

    /**
     * @return array{lignes: array, erreurs: array, date_min: ?string, date_max: ?string, solde_final: ?float}
     */
    public function extraire(array $lignes, array $m): array
    {
        $resultat = [];
        $erreurs  = [];
        $ordre    = 0;
        foreach (array_slice($lignes, (int) $m['entete'], null, true) as $i => $ligne) {
            if ($m['mode'] === 'montant') {
                $montant = $this->montant($ligne[$m['montant']] ?? '');
                if ($montant !== null && ($m['signe'] ?? 'positif_entree') === 'positif_sortie') {
                    $montant = -$montant;
                }
                $entree = $montant !== null && $montant > 0 ? $montant : 0.0;
                $sortie = $montant !== null && $montant < 0 ? -$montant : 0.0;
            } else {
                $debit  = $m['debit'] !== null ? $this->montant($ligne[$m['debit']] ?? '') : null;
                $credit = $m['credit'] !== null ? $this->montant($ligne[$m['credit']] ?? '') : null;
                $sortie = abs((float) $debit);
                $entree = abs((float) $credit);
            }
            if ($entree < 0.005 && $sortie < 0.005) {
                continue; // ligne de titre, de solde ou de total
            }

            $brute = $ligne[$m['date']] ?? '';
            $date  = $this->date($brute);
            if ($date === null) {
                $erreurs[] = 'Ligne ' . ($i + 1) . ' : date illisible « ' . $brute . ' » (ligne ignorée).';
                continue;
            }

            $resultat[] = [
                'date_operation' => $date,
                'libelle'        => mb_substr(trim((string) ($ligne[$m['libelle']] ?? '')), 0, 500),
                'reference'      => $m['reference'] !== null ? mb_substr(trim((string) ($ligne[$m['reference']] ?? '')), 0, 100) : '',
                'debit'          => round($sortie, 2),
                'credit'         => round($entree, 2),
                'solde'          => $m['solde'] !== null ? $this->montant($ligne[$m['solde']] ?? '') : null,
                'ordre'          => $ordre++,
            ];
        }

        $dates = array_column($resultat, 'date_operation');

        return [
            'lignes'      => $resultat,
            'erreurs'     => $erreurs,
            'date_min'    => $dates ? min($dates) : null,
            'date_max'    => $dates ? max($dates) : null,
            'solde_final' => $this->soldeFinal($resultat),
        ];
    }

    /** Solde de la dernière opération (date la plus récente, puis ordre du fichier). */
    public function soldeFinal(array $lignes, ?string $jusquau = null): ?float
    {
        // Les relevés sont triés du plus ancien au plus récent, ou l'inverse.
        $premier = $lignes[0]['date_operation'] ?? null;
        $dernier = $lignes[count($lignes) - 1]['date_operation'] ?? null;
        $decroissant = $premier !== null && $dernier !== null && $premier > $dernier;

        $retenue = null;
        foreach ($lignes as $l) {
            if ($l['solde'] === null || ($jusquau !== null && $l['date_operation'] > $jusquau)) {
                continue;
            }
            $plusRecente = $retenue === null
                || $l['date_operation'] > $retenue['date_operation']
                || ($l['date_operation'] === $retenue['date_operation']
                    && ($decroissant ? $l['ordre'] < $retenue['ordre'] : $l['ordre'] > $retenue['ordre']));
            if ($plusRecente) {
                $retenue = $l;
            }
        }

        return $retenue['solde'] ?? null;
    }

    public function montant(mixed $v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        $s = trim((string) $v);
        if ($s === '' || $s === '-') {
            return null;
        }
        $negatif = false;
        if (preg_match('/^\((.*)\)$/', $s, $mm)) {
            $negatif = true;
            $s = $mm[1];
        }
        $s = str_replace(["\u{00A0}", "\u{202F}", ' ', "'"], '', $s);
        $s = preg_replace('/[^0-9,.\-+]/', '', $s);
        if (str_ends_with($s, '-')) {
            $negatif = true;
            $s = rtrim($s, '-');
        }
        if (str_starts_with($s, '-')) {
            $negatif = !$negatif;
            $s = ltrim($s, '-');
        }
        $s = ltrim($s, '+');
        if ($s === '' || !preg_match('/\d/', $s)) {
            return null;
        }

        $virgule = strrpos($s, ',');
        $point   = strrpos($s, '.');
        if ($virgule !== false && $point !== false) {
            $decimal = $virgule > $point ? ',' : '.';
            $millier = $decimal === ',' ? '.' : ',';
            $s = str_replace($millier, '', $s);
            $s = str_replace($decimal, '.', $s);
        } elseif ($virgule !== false) {
            $s = preg_match('/^\d{1,3}(,\d{3})+$/', $s) ? str_replace(',', '', $s) : str_replace(',', '.', $s);
        } elseif ($point !== false && preg_match('/^\d{1,3}(\.\d{3}){2,}$/', $s)) {
            $s = str_replace('.', '', $s);
        }
        if (!is_numeric($s)) {
            return null;
        }

        return $negatif ? -(float) $s : (float) $s;
    }

    public function date(mixed $v): ?string
    {
        if (is_int($v) || is_float($v)) {
            // Numéro de série Excel non formaté en date.
            return ($v > 20000 && $v < 80000) ? ExcelDate::excelToDateTimeObject($v)->format('Y-m-d') : null;
        }
        $s = trim((string) $v);
        if ($s === '') {
            return null;
        }
        $s = preg_split('/[ T]/', $s)[0];
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $s, $m)) {
            [$a, $mo, $j] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('#^(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{2,4})$#', $s, $m)) {
            [$j, $mo, $a] = [(int) $m[1], (int) $m[2], (int) $m[3]];
            if ($a < 100) {
                $a += 2000;
            }
        } elseif (preg_match('/^(\d{2})(\d{2})(\d{4})$/', $s, $m)) {
            [$j, $mo, $a] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } else {
            return null;
        }

        return checkdate($mo, $j, $a) ? sprintf('%04d-%02d-%02d', $a, $mo, $j) : null;
    }

    private function champReconnu(string $titre): ?string
    {
        $t = $this->cle($titre);
        if ($t === '') {
            return null;
        }
        // Ordre : les intitulés les plus précis d'abord.
        foreach (['solde', 'debit', 'credit', 'date', 'reference', 'libelle', 'montant'] as $champ) {
            foreach (self::MOTS[$champ] as $mot) {
                $mot = $this->cle($mot);
                if ($t === $mot || str_starts_with($t, $mot . ' ') || ($champ !== 'date' && str_contains($t, $mot))) {
                    if ($champ === 'date' && str_contains($t, 'valeur')) {
                        continue 2;
                    }

                    return $champ;
                }
            }
        }

        return null;
    }

    private function cle(string $s): string
    {
        $s = \Illuminate\Support\Str::ascii(mb_strtolower($s));

        return trim(preg_replace('/[^a-z0-9]+/', ' ', $s));
    }

    private function lettre(int $i): string
    {
        $l = '';
        $i++;
        while ($i > 0) {
            $r = ($i - 1) % 26;
            $l = chr(65 + $r) . $l;
            $i = intdiv($i - 1, 26);
        }

        return $l;
    }
}
