<?php

namespace App\Services\Import;

use App\Models\ImportStaging;

/**
 * Le mapping d'un fichier d'écritures : le proposer, puis le contrôler.
 *
 * Proposer : on reprend le mapping du dernier import de l'entreprise quand le
 * fichier a le même nombre de colonnes ; sinon, un fichier sans en-tête qui
 * suit le format standard (date, n° de pièce, journal, référence, compte,
 * libellé, débit, crédit, tiers, plan, section) est associé dans l'ordre A, B,
 * C… L'utilisateur peut tout changer.
 *
 * Contrôler : avant l'aperçu, on regarde ce que contient chaque colonne
 * choisie, et on dit clairement ce qui ne va pas (« La colonne D associée au
 * Débit contient « FN°001 » : ce n'est pas un montant »).
 */
class MappingEcritures
{
    /** Le format standard, colonne par colonne. */
    public const STANDARD = [
        'jour' => 0, 'n_saisie' => 1, 'journal' => 2, 'reference' => 3, 'compte' => 4,
        'libelle' => 5, 'debit' => 6, 'credit' => 7, 'tiers' => 8,
        'axe_analytique' => 9, 'section_analytique' => 10,
    ];

    private const LIBELLES = [
        'jour' => 'Date', 'n_saisie' => 'N° de saisie', 'journal' => 'Journal', 'reference' => 'Référence pièce',
        'compte' => 'Compte général', 'libelle' => 'Libellé', 'debit' => 'Débit', 'credit' => 'Crédit',
        'tiers' => 'Tiers', 'axe_analytique' => 'N° Plan analytique', 'section_analytique' => 'N° Section',
    ];

    /**
     * Le mapping à proposer, et d'où il vient.
     *
     * @return array{mapping: array<string,int>, origine: string}|null
     */
    public static function proposer(ImportStaging $import, int $enTete): ?array
    {
        $lignes = self::echantillon($import->raw_data ?? [], $enTete);
        if (!$lignes) {
            return null;
        }
        $colonnes = self::nombreDeColonnes($lignes);

        // Le dernier import de l'entreprise au même nombre de colonnes. Son
        // fichier n'est lu que si son mapping est complet (fichiers lourds).
        $precedent = null;
        $candidats = ImportStaging::where('company_id', $import->company_id)
            ->where('type', $import->type)
            ->where('id', '<', $import->id)
            ->whereIn('status', ['committed', 'annule', 'staging'])
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'mapping', 'created_at']);
        foreach ($candidats as $candidat) {
            $m = $candidat->mapping ?? [];
            if (!isset($m['compte'], $m['debit']) || !is_numeric($m['compte'])) {
                continue;
            }
            $brut = ImportStaging::whereKey($candidat->id)->value('raw_data');
            $brut = is_string($brut) ? json_decode($brut, true) : $brut;
            if (self::nombreDeColonnes(self::echantillon($brut ?? [], (int) ($m['_header_index'] ?? -1))) === $colonnes) {
                $precedent = $candidat;
                break;
            }
        }

        if ($precedent) {
            $mapping = array_filter(
                $precedent->mapping,
                fn ($c, $champ) => $champ !== '_header_index' && (is_numeric($c) ? (int) $c < $colonnes : true),
                ARRAY_FILTER_USE_BOTH
            );

            return [
                'mapping' => $mapping,
                'origine' => sprintf('repris de l\'import n° %d du %s (même nombre de colonnes)', $precedent->id, $precedent->created_at?->format('d/m/Y')),
            ];
        }

        if ($enTete === -1 && self::suitLeStandard($lignes)) {
            $mapping = array_filter(self::STANDARD, fn ($c) => $c < $colonnes);

            return ['mapping' => $mapping, 'origine' => 'format standard reconnu : colonnes associées dans l\'ordre A, B, C…'];
        }

        return null;
    }

    /**
     * Ce qui ne va pas dans le mapping choisi, en clair. Vide si tout va bien.
     *
     * @return string[]
     */
    public static function controler(array $mapping, array $rawData, int $enTete): array
    {
        $lignes = self::echantillon($rawData, $enTete, 300);
        $messages = [];

        $valeurs = function (string $champ) use ($mapping, $lignes): ?array {
            $c = $mapping[$champ] ?? null;
            if ($c === null || $c === '' || !is_numeric($c)) {
                return null;
            }

            return array_values(array_filter(array_map(fn ($l) => trim((string) ($l[(int) $c] ?? '')), $lignes), fn ($v) => $v !== ''));
        };
        $dire = function (string $champ, string $probleme, array $exemples) use ($mapping, &$messages) {
            $messages[] = sprintf(
                '« %s » est associé à la colonne %s, qui contient « %s » : %s',
                self::LIBELLES[$champ] ?? $champ,
                self::lettre((int) $mapping[$champ]),
                implode(' », « ', array_slice(array_unique($exemples), 0, 3)),
                $probleme
            );
        };
        $part = fn (array $v, callable $test) => $v ? count(array_filter($v, $test)) / count($v) : 0;

        if (($v = $valeurs('jour')) !== null) {
            if (!$v) {
                $messages[] = sprintf('« Date » est associé à la colonne %s, qui est vide : choisissez la colonne des dates.', self::lettre((int) $mapping['jour']));
            } elseif ($part($v, fn ($x) => !self::estUneDate($x)) > 0.2) {
                $dire('jour', 'ce ne sont pas des dates. Choisissez la colonne des dates (ex. 020126 ou 02/01/2026).', array_filter($v, fn ($x) => !self::estUneDate($x)));
            }
        }
        foreach (['debit', 'credit'] as $champ) {
            if (($v = $valeurs($champ)) !== null && $part($v, fn ($x) => !self::estUnMontant($x)) > 0.05) {
                $dire($champ, 'ce ne sont pas des montants. Choisissez la colonne des montants au ' . strtolower(self::LIBELLES[$champ]) . '.', array_filter($v, fn ($x) => !self::estUnMontant($x)));
            }
        }
        if (($v = $valeurs('compte')) !== null && $part($v, fn ($x) => !preg_match('/^\d/', $x)) > 0.2) {
            $dire('compte', 'ce ne sont pas des numéros de compte (ils commencent par un chiffre, ex. 601100).', array_filter($v, fn ($x) => !preg_match('/^\d/', $x)));
        }
        if (($v = $valeurs('journal')) !== null && $part($v, fn ($x) => mb_strlen($x) > 12 || self::estUnMontantSignificatif($x)) > 0.2) {
            $dire('journal', 'ce ne sont pas des codes journal (courts, ex. ACH, BQ1, VTE).', array_filter($v, fn ($x) => mb_strlen($x) > 12 || self::estUnMontantSignificatif($x)));
        }
        if (($v = $valeurs('axe_analytique')) !== null && $part($v, fn ($x) => !preg_match('/^\d{1,2}$/', $x)) > 0.05) {
            $dire('axe_analytique', 'ce ne sont pas des n° de plan analytique (1, 2, 3…). Dans le format standard, c\'est la colonne J.', array_filter($v, fn ($x) => !preg_match('/^\d{1,2}$/', $x)));
        }

        // Une même colonne pour deux champs qui ne peuvent pas la partager.
        $exclusifs = ['jour', 'journal', 'compte', 'libelle', 'debit', 'credit', 'axe_analytique', 'section_analytique'];
        $parColonne = [];
        foreach ($exclusifs as $champ) {
            $c = $mapping[$champ] ?? null;
            if ($c !== null && $c !== '' && is_numeric($c)) {
                $parColonne[(int) $c][] = self::LIBELLES[$champ];
            }
        }
        foreach ($parColonne as $c => $champs) {
            if (count($champs) > 1) {
                $messages[] = sprintf('La colonne %s est associée à la fois à « %s » : chaque champ doit avoir sa propre colonne.', self::lettre($c), implode(' » et « ', $champs));
            }
        }

        return $messages;
    }

    /** Lettre de colonne, comme dans Excel : 0 → A, 26 → AA. */
    public static function lettre(int $index): string
    {
        $lettre = '';
        for ($i = $index; $i >= 0; $i = intdiv($i, 26) - 1) {
            $lettre = chr(65 + $i % 26) . $lettre;
        }

        return $lettre;
    }

    private static function suitLeStandard(array $lignes): bool
    {
        if (self::nombreDeColonnes($lignes) < 8) {
            return false;
        }
        $conformes = 0;
        foreach ($lignes as $l) {
            $ok = self::estUneDate(trim((string) ($l[0] ?? '')))
                && preg_match('/^[A-Za-z0-9\-_ ]{1,12}$/', trim((string) ($l[2] ?? '')))
                && preg_match('/^\d/', trim((string) ($l[4] ?? '')))
                && self::estUnMontant(trim((string) ($l[6] ?? '0')) ?: '0')
                && self::estUnMontant(trim((string) ($l[7] ?? '0')) ?: '0');
            $conformes += $ok ? 1 : 0;
        }

        return $conformes / count($lignes) >= 0.9;
    }

    private static function echantillon(array $rawData, int $enTete, int $nombre = 50): array
    {
        $lignes = [];
        foreach ($rawData as $i => $ligne) {
            if ($i <= $enTete || !is_array($ligne) || !array_filter($ligne, fn ($v) => trim((string) $v) !== '')) {
                continue;
            }
            $lignes[] = $ligne;
            if (count($lignes) >= $nombre) {
                break;
            }
        }

        return $lignes;
    }

    private static function nombreDeColonnes(array $lignes): int
    {
        return $lignes ? max(array_map('count', $lignes)) : 0;
    }

    private static function estUneDate(string $v): bool
    {
        return (bool) preg_match('/^(\d{6}|\d{8}|\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{2,4}|\d{4}-\d{2}-\d{2}.*|\d{5}(\.\d+)?)$/', $v);
    }

    private static function estUnMontant(string $v): bool
    {
        return (bool) preg_match('/^-?[\d\s\x{00A0}\x{202F}]*([.,]\d+)?$/u', $v) && preg_match('/\d/', $v);
    }

    private static function estUnMontantSignificatif(string $v): bool
    {
        return self::estUnMontant($v) && strlen(preg_replace('/\D/', '', $v)) >= 4;
    }
}
