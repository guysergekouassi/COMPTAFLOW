<?php

namespace App\Support;

use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

/**
 * Exports Excel et CSV : un texte saisi par un utilisateur (libellé, intitulé,
 * référence…) qui commence comme une formule (« =HYPERLINK(…) », « @SUM(…) »,
 * « +cmd|… ») ne doit jamais s'exécuter à l'ouverture du fichier.
 *
 * Le texte est écrit comme du texte, précédé d'une apostrophe — la marque
 * d'Excel pour « ceci n'est pas une formule ». Les nombres, même écrits en
 * texte (« -1000.25 »), ne sont jamais touchés : aucun montant ne change.
 */
class ExcelSansFormule extends DefaultValueBinder
{
    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value) && self::ressembleAUneFormule($value)) {
            $cell->setValueExplicit("'" . $value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public static function ressembleAUneFormule(string $texte): bool
    {
        if ($texte === '' || is_numeric($texte)) {
            return false;
        }

        $premier = $texte[0];
        if (in_array($premier, ['=', '+', '@', "\t", "\r"], true)) {
            return true;
        }

        // « -cmd… » est une formule pour Excel ; « - Achat » ou « -12 » non.
        return $premier === '-' && isset($texte[1]) && !ctype_digit($texte[1]) && !in_array($texte[1], [' ', '-', '.', ','], true);
    }
}
