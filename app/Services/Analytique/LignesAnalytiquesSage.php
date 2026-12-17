<?php

namespace App\Services\Analytique;

/**
 * Rattache les lignes analytiques d'un export Sage à leur ligne générale.
 *
 * Dans le format « Écritures comptables » de Sage avec les champs
 * « N° plan analytique » et « N° section », chaque ligne de charge ou de
 * produit sort deux fois (ou plus) :
 *
 *   010126  41  ACHB  601005  Glace alimentaire  52000  0           ← ligne générale
 *   010126  41  ACHB  601005  Glace alimentaire  52000  0  1  MAG01 ← ligne analytique
 *
 * La ligne analytique n'est pas une écriture : elle dit sur quelle section
 * ventiler la ligne générale qui la précède, et pour quel montant (une ligne
 * générale peut se partager entre plusieurs sections, ou plusieurs axes).
 * L'importer comme une écriture doublerait les charges.
 *
 * Une ligne est donc rattachée à la précédente quand elle porte une section
 * et que la précédente, sans section, a la même date, le même journal, la
 * même pièce, le même compte et le même sens. Une ligne qui porte sa section
 * sans ligne générale devant elle reste une écriture ventilée à 100 %.
 */
class LignesAnalytiquesSage
{
    /** Clé ajoutée à la ligne générale : liste de ['axe', 'section', 'montant', 'ligne']. */
    public const CLE = '_ventilations';

    /**
     * @param  array<int|string, array>  $lignes  lignes brutes du fichier, indexées par n° de ligne
     * @param  array<string, mixed>       $mapping champ => index de colonne
     * @return array<int|string, array> les lignes sans les lignes analytiques, celles-ci rangées sous self::CLE
     */
    public static function regrouper(array $lignes, array $mapping): array
    {
        $avecPlan = self::colonne($mapping, 'axe_analytique');
        if (!$avecPlan && !self::colonne($mapping, 'section_analytique')) {
            return $lignes;
        }

        $resultat = [];
        $cleGenerale = null;

        foreach ($lignes as $index => $ligne) {
            $plan = self::valeur($ligne, $mapping, 'axe_analytique');
            $section = self::section($ligne, $mapping);

            // Ligne analytique : elle porte un N° de plan (Sage écrit « 0 » sur
            // les lignes générales), ou, sans colonne de plan, une section.
            $analytique = $avecPlan ? ($plan !== '' && $plan !== '0') : $section !== '';

            // Sage n'écrit la section que dans le champ « N° section » réglé sur
            // le plan de la ligne (N° section 1, 2, 3…). Ces champs se suivent :
            // on lit la colonne mise en correspondance puis les suivantes, sans
            // en fixer le nombre — un dossier de six plans ou plus ne demande
            // ni retouche du code ni correspondance de plus (08/12/2026).
            if ($analytique && $avecPlan && $section === '') {
                $section = self::sectionDesColonnesSuivantes($ligne, $mapping);
            }

            if ($analytique && $cleGenerale !== null && self::memeLigne($resultat[$cleGenerale], $ligne, $mapping)) {
                $resultat[$cleGenerale][self::CLE][] = [
                    'axe' => $plan,
                    'section' => $section, // vide : Sage n'a pas exporté la section de ce plan
                    'montant' => self::montant($ligne, $mapping),
                    'ligne' => $index,
                ];
                continue;
            }

            $resultat[$index] = $ligne;
            // Seule une ligne générale sans section peut recevoir des lignes analytiques.
            $cleGenerale = (!$analytique && $section === '') ? $index : null;
        }

        return $resultat;
    }

    /**
     * La section d'une ligne : Sage met le N° de section dans la colonne
     * « N° section » du plan concerné (N° section 1, 2, 3…).
     */
    private static function section(array $ligne, array $mapping): string
    {
        foreach (['section_analytique', 'section_analytique_2', 'section_analytique_3'] as $champ) {
            $v = self::valeur($ligne, $mapping, $champ);
            if ($v !== '') {
                return $v;
            }
        }

        return '';
    }

    /**
     * Les champs « N° section » des plans suivants : les colonnes placées après
     * celle de la section et qui ne sont mises en correspondance avec rien. Une
     * ligne analytique n'en remplit qu'une, celle de son plan.
     */
    private static function sectionDesColonnesSuivantes(array $ligne, array $mapping): string
    {
        if (!self::colonne($mapping, 'section_analytique') || !is_numeric($mapping['section_analytique'])) {
            return '';
        }
        $depart = (int) $mapping['section_analytique'];
        // Les colonnes associées à un autre champ ne sont pas des sections —
        // sauf les champs analytiques eux-mêmes : associer « N° section 2e axe »
        // à la colonne du plan 2 laissait les lignes de ce plan sans section
        // (import NEYD du 08/12/2026, plans 2 et 5).
        $prises = [];
        foreach ($mapping as $champ => $c) {
            if ($champ !== '_header_index' && is_numeric($c)
                && !str_starts_with($champ, 'axe_analytique_') && !str_starts_with($champ, 'section_analytique_')) {
                $prises[(int) $c] = true;
            }
        }

        foreach ($ligne as $c => $valeur) {
            if (is_int($c) && $c > $depart && !isset($prises[$c]) && trim((string) $valeur) !== '') {
                return trim((string) $valeur);
            }
        }

        return '';
    }

    /** Lignes analytiques dont Sage n'a pas donné la section, par N° de plan. */
    public static function sansSection(array $lignes): array
    {
        $parPlan = [];
        foreach ($lignes as $l) {
            foreach ($l[self::CLE] ?? [] as $v) {
                if ($v['section'] === '') {
                    $parPlan[$v['axe']] = ($parPlan[$v['axe']] ?? 0) + 1;
                }
            }
        }
        ksort($parPlan);

        return $parPlan;
    }

    /** Nombre de lignes analytiques rattachées. */
    public static function compter(array $lignes): int
    {
        return array_sum(array_map(fn ($l) => count($l[self::CLE] ?? []), $lignes));
    }

    private static function memeLigne(array $generale, array $analytique, array $mapping): bool
    {
        foreach (['jour', 'journal', 'n_saisie', 'reference', 'compte'] as $champ) {
            if (!self::colonne($mapping, $champ)) {
                continue;
            }
            $a = self::valeur($generale, $mapping, $champ);
            $b = self::valeur($analytique, $mapping, $champ);
            // Sage peut laisser vides les champs répétés : on ne compare que s'ils sont remplis.
            if ($a !== '' && $b !== '' && strtoupper($a) !== strtoupper($b)) {
                return false;
            }
        }

        $sensGenerale = self::sens($generale, $mapping);
        $sensAnalytique = self::sens($analytique, $mapping);

        return $sensGenerale === $sensAnalytique || $sensAnalytique === 0;
    }

    /** 1 débit, -1 crédit, 0 inconnu. */
    private static function sens(array $ligne, array $mapping): int
    {
        if (abs(self::nombre(self::valeur($ligne, $mapping, 'debit'))) >= 0.01) {
            return 1;
        }

        return abs(self::nombre(self::valeur($ligne, $mapping, 'credit'))) >= 0.01 ? -1 : 0;
    }

    /**
     * Montant ventilé, avec son signe : un avoir saisi en négatif (« -16 950 »)
     * vient en déduction de la section, au lieu de s'y ajouter (BHOME, 08/12/2026).
     */
    private static function montant(array $ligne, array $mapping): float
    {
        $debit = self::nombre(self::valeur($ligne, $mapping, 'debit'));

        return abs($debit) >= 0.01 ? $debit : self::nombre(self::valeur($ligne, $mapping, 'credit'));
    }

    private static function colonne(array $mapping, string $champ): bool
    {
        $c = $mapping[$champ] ?? null;

        return $c !== null && $c !== '' && !(is_string($c) && str_starts_with($c, 'FIXED:'));
    }

    private static function valeur(array $ligne, array $mapping, string $champ): string
    {
        if (!self::colonne($mapping, $champ)) {
            return '';
        }

        return trim((string) ($ligne[$mapping[$champ]] ?? ''));
    }

    /** Montant écrit à la française ou à l'anglaise (espaces, virgule, point). */
    public static function nombre($valeur): float
    {
        $v = str_replace([' ', "\xC2\xA0", "\xE2\x80\xAF"], '', trim((string) $valeur));
        if ($v === '') {
            return 0.0;
        }
        $negatif = str_starts_with($v, '-');
        $v = ltrim($v, '-');
        if (str_contains($v, ',') && str_contains($v, '.')) {
            $v = strrpos($v, ',') > strrpos($v, '.') ? str_replace(['.', ','], ['', '.'], $v) : str_replace(',', '', $v);
        } else {
            $v = str_replace(',', '.', $v);
        }
        $v = (float) preg_replace('/[^0-9.]/', '', $v);

        return $negatif ? -$v : $v;
    }
}
