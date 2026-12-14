<?php

namespace App\Services\Liasse;

/**
 * Adapte le HTML des feuilles aux limites de dompdf, pour que le PDF ait
 * les mêmes cotes que l'écran :
 *  - dompdf ignore la largeur des <col> : chaque <colgroup> devient une
 *    ligne de calage invisible dont les cellules portent les largeurs ;
 *  - dompdf ignore la hauteur des <tr> : elle est reportée sur chaque
 *    cellule de la ligne (marges verticales retirées pour garder la cote),
 *    sauf aux cellules fusionnées sur plusieurs lignes.
 */
class HtmlPdf
{
    public static function adapter(string $html): string
    {
        $html = preg_replace_callback('#<colgroup>(.*?)</colgroup>#s', function ($m) {
            preg_match_all('#<col style="width:([\d.]+)mm">#', $m[1], $cols);
            $tds = implode('', array_map(fn ($w) => '<td style="width:' . $w . 'mm;height:0;padding:0;border:0;font-size:0;line-height:0"></td>', $cols[1]));

            return '<tr class="lf-cale">' . $tds . '</tr>';
        }, $html);

        return preg_replace_callback('#<tr([^>]*?)style="height:([\d.]+)mm;?([^"]*)"([^>]*)>(.*?)</tr>#s', function ($m) {
            $h = max(0.5, (float) $m[2] - 0.25);
            $ajout = 'height:' . round($h, 3) . 'mm;padding-top:0;padding-bottom:0;';
            $cellules = preg_replace_callback('#<(td|th)\b([^>]*)>#', function ($c) use ($ajout) {
                if (preg_match('#rowspan="([2-9]|\d\d)#', $c[2])) {
                    return $c[0]; // cellule fusionnée sur plusieurs lignes : sa hauteur vient des lignes
                }
                if (preg_match('#style="#', $c[2])) {
                    return '<' . $c[1] . preg_replace('#style="#', 'style="' . $ajout, $c[2], 1) . '>';
                }

                return '<' . $c[1] . $c[2] . ' style="' . $ajout . '">';
            }, $m[5]);

            return '<tr' . $m[1] . ($m[3] !== '' ? 'style="' . $m[3] . '"' : '') . $m[4] . '>' . $cellules . '</tr>';
        }, $html);
    }
}
