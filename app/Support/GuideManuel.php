<?php

namespace App\Support;

/**
 * Le manuel de l'utilisateur, affiché dans le guide intégré (/guide).
 *
 * Le contenu est dans resources/guide/manuel.json : c'est le même plan et le
 * même texte que le PDF proposé au téléchargement. Les textes acceptent deux
 * marques : **gras** et [[Bouton]]. Tout le reste est échappé.
 */
final class GuideManuel
{
    private const NOTES = [
        'astuce' => 'Astuce',
        'attention' => 'Attention',
        'erreur' => 'Si ça bloque',
        'info' => 'Bon à savoir',
        'voir' => 'Vous verrez',
    ];

    private static ?array $contenu = null;

    public static function contenu(): array
    {
        return self::$contenu ??= json_decode(
            (string) file_get_contents(dirname(__DIR__, 2) . '/resources/guide/manuel.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    /** Chapitres à plat : ancre => [numéro « 4.3 », titre, partie]. */
    public static function chapitres(): array
    {
        $liste = [];
        foreach (self::contenu()['parties'] as $i => $partie) {
            foreach ($partie['chapitres'] as $j => $chapitre) {
                $liste[$chapitre['ancre']] = [($i + 1) . '.' . ($j + 1), $chapitre['titre'], $partie['titre']];
            }
        }

        return $liste;
    }

    /** Un texte du manuel en HTML : échappé, puis typographie et marques. */
    public static function texte(string $texte): string
    {
        $html = htmlspecialchars($texte, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = str_replace("'", '’', $html);
        // Espaces insécables : ponctuation double, guillemets, milliers.
        $html = str_replace('« ', "«\u{00A0}", $html);
        $html = preg_replace('/ (?=[:?!»%]|;(?!\w))/u', "\u{00A0}", $html);
        $html = preg_replace('/(?<=\d) (?=\d{3}(?!\d))/u', "\u{00A0}", $html);
        $html = preg_replace('/\[\[(.+?)\]\]/u', '<span class="btn-ui">$1</span>', $html);

        return preg_replace('/\*\*(.+?)\*\*/us', '<b>$1</b>', $html);
    }

    /** Les blocs d'un chapitre. $image donne l'adresse d'une capture à partir de son nom de fichier. */
    public static function blocs(array $blocs, callable $image): string
    {
        $html = '';
        foreach ($blocs as $bloc) {
            $html .= match ($bloc['type']) {
                'sous' => '<h3>' . self::texte($bloc['texte']) . '</h3>',
                'texte' => '<p>' . self::texte($bloc['texte']) . '</p>',
                'etapes' => self::etapes($bloc),
                'tableau' => self::tableau($bloc),
                'note' => '<div class="note ' . $bloc['genre'] . '"><b>' . self::NOTES[$bloc['genre']] . '.</b> ' . self::texte($bloc['texte']) . '</div>',
                'figure' => self::figure($bloc, $image),
            };
            $html .= "\n";
        }

        return $html;
    }

    private static function etapes(array $bloc): string
    {
        $lignes = array_map(fn (string $etape) => '<li>' . self::texte($etape) . '</li>', $bloc['etapes']);
        $avant = (int) $bloc['debut'] - 1;

        return '<ol class="steps" start="' . (int) $bloc['debut'] . '" style="counter-reset:st ' . $avant . '">' . implode('', $lignes) . '</ol>';
    }

    private static function tableau(array $bloc): string
    {
        $cellules = fn (array $ligne, string $balise) => implode('', array_map(
            fn (string $c) => "<$balise>" . self::texte($c) . "</$balise>",
            $ligne
        ));
        $montants = ($bloc['tete'][2] ?? '') === 'Débit' ? ' montants' : '';

        return '<div class="t-cadre"><table class="t' . $montants . '"><thead><tr>' . $cellules($bloc['tete'], 'th') . '</tr></thead><tbody>'
            . implode('', array_map(fn (array $l) => '<tr>' . $cellules($l, 'td') . '</tr>', $bloc['lignes']))
            . '</tbody></table></div>';
    }

    private static function figure(array $bloc, callable $image): string
    {
        $html = '<figure class="shot ' . $bloc['taille'] . '">' . self::image($bloc['image'], $bloc['legende'], $image)
            . '<figcaption>' . self::texte($bloc['legende']) . '</figcaption>';
        if ($bloc['reperes'] !== []) {
            $html .= '<ul class="reperes">';
            foreach ($bloc['reperes'] as [$numero, $texte]) {
                $html .= '<li><span class="pn">' . (int) $numero . '</span><span>' . self::texte($texte) . '</span></li>';
            }
            $html .= '</ul>';
        }
        foreach ($bloc['zooms'] as $zoom) {
            $html .= self::image($zoom['image'], $zoom['legende'], $image) . '<figcaption>' . self::texte($zoom['legende']) . '</figcaption>';
        }

        return $html . '</figure>';
    }

    private static function image(array $fichier, string $legende, callable $image): string
    {
        $adresse = htmlspecialchars($image($fichier['fichier']), ENT_QUOTES, 'UTF-8');
        $alt = htmlspecialchars(str_replace(['**', '[[', ']]'], '', $legende), ENT_QUOTES, 'UTF-8');

        return '<a class="zoom" href="' . $adresse . '" target="_blank" rel="noopener" title="Agrandir la capture">'
            . '<img src="' . $adresse . '" alt="' . $alt . '" loading="lazy" width="' . (int) $fichier['largeur'] . '" height="' . (int) $fichier['hauteur'] . '"></a>';
    }
}
