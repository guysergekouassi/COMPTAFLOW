<?php

namespace App\Services\Import;

/**
 * Les erreurs de l'aperçu d'un import, regroupées par cause et expliquées.
 *
 * Plutôt que des centaines de lignes rouges, un tableau court : la cause, le
 * nombre de lignes, les valeurs en cause, les premières lignes du fichier, et
 * ce qu'il faut faire — y compris quand la cause est une colonne mal choisie
 * au mapping.
 */
class ResumeErreursImport
{
    /**
     * @param  array  $lignes   lignes de l'aperçu (status, errors, index)
     * @param  array  $mapping  champ => colonne
     * @return array<int, array{cause: string, nombre: int, valeurs: string[], lignes: int[], conseil: string}>
     */
    public static function construire(array $lignes, array $mapping): array
    {
        $parCause = [];
        foreach ($lignes as $ligne) {
            if (($ligne['status'] ?? null) !== 'error') {
                continue;
            }
            foreach (array_unique($ligne['errors'] ?? []) as $message) {
                [$cause, $valeur] = self::decouper((string) $message);
                $p = &$parCause[$cause];
                $p ??= ['cause' => $cause, 'nombre' => 0, 'valeurs' => [], 'lignes' => [], 'exemple' => $message];
                $p['nombre']++;
                if ($valeur !== '' && count($p['valeurs']) < 12) {
                    $p['valeurs'][$valeur] = $valeur;
                }
                if (count($p['lignes']) < 8 && isset($ligne['index'])) {
                    $p['lignes'][] = (int) $ligne['index'] + 1;
                }
                unset($p);
            }
        }

        $resume = [];
        foreach ($parCause as $p) {
            $p['valeurs'] = array_values($p['valeurs']);
            $p['conseil'] = self::conseil($p['cause'], $p['exemple'], $mapping);
            unset($p['exemple']);
            $resume[] = $p;
        }
        usort($resume, fn ($a, $b) => $b['nombre'] <=> $a['nombre']);

        return $resume;
    }

    /** « Compte inconnu : 601100 » → ['Compte inconnu', '601100']. */
    private static function decouper(string $message): array
    {
        if (str_starts_with($message, 'DÉSÉQUILIBRE PIÈCE')) {
            return ['Pièce déséquilibrée', preg_match("/'([^']*)'/u", $message, $m) ? $m[1] : ''];
        }
        if (str_starts_with($message, 'DÉSÉQUILIBRE JOURNAL')) {
            return ['Journal déséquilibré', preg_match("/'([^']*)'/u", $message, $m) ? $m[1] : ''];
        }
        if (str_starts_with($message, 'Analytique')) {
            if (preg_match('/Section analytique inconnue : (\S+)/u', $message, $m)
                || preg_match('/Section analytique (\S+) introuvable/u', $message, $m)) {
                return ['Section analytique introuvable', $m[1]];
            }
            if (preg_match('/Section (\S+) présente dans plusieurs axes/u', $message, $m)) {
                return ['Section présente dans plusieurs axes', $m[1]];
            }
        }
        if (str_starts_with($message, 'Date hors exercice')) {
            return ['Date hors exercice', trim(explode('(', substr($message, strlen('Date hors exercice :')))[0])];
        }
        if (str_contains($message, ' : ')) {
            [$cause, $valeur] = explode(' : ', $message, 2);
            if (mb_strlen($valeur) <= 40) {
                return [trim($cause), trim($valeur)];
            }
        }

        return [mb_strimwidth($message, 0, 120, '…'), ''];
    }

    private static function conseil(string $cause, string $exemple, array $mapping): string
    {
        $colonne = function (string $champ) use ($mapping): string {
            $c = $mapping[$champ] ?? null;

            return ($c !== null && $c !== '' && is_numeric($c)) ? 'colonne ' . MappingEcritures::lettre((int) $c) : 'aucune colonne';
        };
        $c = mb_strtolower($cause);

        return match (true) {
            str_starts_with($c, 'compte inconnu') =>
                "Ces comptes n'existent pas dans le plan comptable de l'entreprise : importez ou complétez le plan comptable, ou corrigez-les avec le crayon. Si ces valeurs ne sont pas des numéros de compte, le champ « Compte » est mal associé ({$colonne('compte')}) : revenez au mapping.",
            str_starts_with($c, 'journal inconnu') =>
                "Ces codes journal n'existent pas dans l'entreprise : créez-les ou importez les journaux avant. Si ce ne sont pas des codes journal, le champ « Journal » est mal associé ({$colonne('journal')}).",
            str_starts_with($c, 'tiers inconnu') =>
                "Ces tiers n'existent pas : importez le plan tiers avant les écritures. Si ce ne sont pas des comptes tiers, le champ « Tiers » est mal associé ({$colonne('tiers')}).",
            str_starts_with($c, 'date hors exercice') =>
                "Ces dates ne sont pas dans l'exercice ouvert : choisissez le bon exercice (en haut à gauche) avant d'importer, ou retirez ces lignes du fichier.",
            str_starts_with($c, 'date') || str_starts_with($c, 'format de date') || str_starts_with($c, 'jour invalide') || str_starts_with($c, 'format incomplet') =>
                "Dates illisibles : le champ « Date » est associé à la {$colonne('jour')}. Vérifiez que c'est bien la colonne des dates (ex. 020126 ou 02/01/2026).",
            str_starts_with($c, 'ligne vide') =>
                "Débit et crédit à zéro : vérifiez que « Débit » ({$colonne('debit')}) et « Crédit » ({$colonne('credit')}) sont les bonnes colonnes, sinon supprimez ces lignes.",
            str_starts_with($c, 'longueur incorrecte') || str_contains($c, 'ne respecte pas la configuration') =>
                "Le nombre de chiffres de ces comptes ne correspond pas au paramétrage de l'entreprise : ajustez le paramétrage ou les comptes.",
            str_starts_with($c, 'section présente dans plusieurs axes') =>
                "Ce code de section existe dans plusieurs axes : associez la colonne « N° Plan analytique » au mapping ({$colonne('axe_analytique')}) pour les distinguer.",
            str_starts_with($c, 'analytique') || str_starts_with($c, 'section analytique') =>
                "Section ou plan analytique introuvable : importez les sections (Analytique › Sections analytiques › Importer) avant les écritures. N° de plan : {$colonne('axe_analytique')}, N° de section : {$colonne('section_analytique')}.",
            $c === 'pièce déséquilibrée' =>
                "Le total débit de ces pièces n'égale pas leur total crédit, et aucune pièce voisine ne les compense. Ouvrez une ligne (œil) pour voir les montants, puis corrigez le montant, le sens ou la référence dans le fichier.",
            $c === 'journal déséquilibré' =>
                "Le journal entier n'est pas équilibré : il manque des lignes dans le fichier, ou des montants sont faux.",
            str_contains($c, 'manquant') =>
                "Valeur vide dans le fichier : vérifiez la colonne associée au mapping, ou complétez ces lignes.",
            default => $exemple,
        };
    }
}
