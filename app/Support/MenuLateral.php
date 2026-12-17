<?php

namespace App\Support;

/**
 * Le menu latéral et les onglets du haut, décidés par le serveur.
 *
 * Le menu latéral contient toutes les rubriques (Pilotage, Traitement,
 * Analytique…) ; les onglets du haut n'en montrent qu'une à la fois. Jusqu'ici,
 * c'était le navigateur qui choisissait, une fois la page entièrement chargée :
 * le menu s'affichait d'abord en entier, tous onglets compris, puis se
 * repliait sur la bonne rubrique. Sur chaque page, on voyait donc passer des
 * morceaux d'autres rubriques avant le bon menu — l'impression d'un
 * rechargement à chaque clic.
 *
 * Ici, le menu est rendu une fois, puis lu avant d'être envoyé : on sait quelles
 * rubriques existent pour cette personne, laquelle contient la page ouverte, et
 * le navigateur reçoit directement le bon état. Plus rien ne bouge après coup.
 */
class MenuLateral
{
    /** Onglets du haut, dans l'ordre d'affichage. */
    public const ONGLETS = [
        'pilotage'            => ['fa-rocket', 'Pilotage'],
        'traitement'          => ['fa-layer-group', 'Traitement'],
        'immo_banque'         => ['fa-building-columns', 'Immo & Banque'],
        'analytique'          => ['fa-chart-line', 'Analytique'],
        'configuration'       => ['fa-book-bookmark', 'Paramétrage comptable'],
        'import_export'       => ['fa-right-left', 'Import / Export'],
        'gouvernance'         => ['fa-sitemap', 'Gouvernance'],
        'tasks'               => ['fa-list-check', 'Gestion des Tâches'],
        'correction_ecriture' => ['fa-screwdriver-wrench', 'Correction Écriture'],
        'admin_interne'       => ['fa-user-tie', 'Administration Interne'],
    ];

    /** Clé de session : la dernière rubrique ouverte, pour les pages hors menu. */
    public const SESSION = 'menu_rubrique_courante';

    /**
     * La rubrique d'un bloc du menu, d'après son titre.
     * Les blocs sans onglet propre (Rapports, États financiers…) vont sous Pilotage.
     */
    public static function rubriqueDuTitre(string $titre): string
    {
        $t = mb_strtolower(trim(html_entity_decode(strip_tags($titre), ENT_QUOTES, 'UTF-8')));

        return match (true) {
            str_contains($t, 'pilotage') => 'pilotage',
            str_contains($t, 'paramétrage comptable'),
            str_contains($t, 'configuration entreprise') => 'configuration',
            str_contains($t, 'import / export'),
            str_contains($t, 'importation'),
            str_contains($t, 'exportation') => 'import_export',
            str_contains($t, 'gouvernance') && !str_contains($t, 'rapide') => 'gouvernance',
            str_contains($t, 'création rapide') => 'creation_rapide',
            str_contains($t, 'gestion des tâches'),
            str_contains($t, 'validation') => 'tasks',
            str_contains($t, 'immobilisations'),
            str_contains($t, 'rapprochement') => 'immo_banque',
            str_contains($t, 'traitement') => 'traitement',
            str_contains($t, 'analytique') => 'analytique',
            str_contains($t, 'administration interne') => 'admin_interne',
            str_contains($t, 'correction') => 'correction_ecriture',
            default => 'pilotage',
        };
    }

    /**
     * Prépare le menu rendu : rubriques marquées, liens masqués retirés,
     * rubrique courante choisie.
     *
     * @param  string        $html          Le menu latéral tel que rendu.
     * @param  array<string> $cheminsMasques Pages masquées par le super admin.
     * @param  string|null   $memorisee     Dernière rubrique ouverte (pages hors menu).
     * @return array{html: string, courante: ?string, rubriques: array<string, string>}
     *               rubriques : id => adresse du premier lien de la rubrique
     */
    public static function preparer(string $html, array $cheminsMasques = [], ?string $memorisee = null): array
    {
        // 1. Liens de pages masquées : retirés du rendu plutôt que cachés après coup.
        if ($cheminsMasques) {
            $html = preg_replace_callback('/<a\b([^>]*?)\bhref="([^"]+)"/i', function ($m) use ($cheminsMasques) {
                $chemin = rtrim((string) parse_url(html_entity_decode($m[2]), PHP_URL_PATH), '/') ?: '/';
                if (in_array($chemin, $cheminsMasques, true)) {
                    return '<a hidden data-menu-masque="1" style="display:none!important"' . $m[1] . 'href="' . $m[2] . '"';
                }
                return $m[0];
            }, $html);
        }

        // 2. Chaque bloc reçoit sa rubrique (d'après son titre s'il n'en a pas).
        $html = preg_replace_callback(
            '/<div class="menu-section"([^>]*)>([^<]*<div class="menu-section-header[^"]*">(.*?)<\/div>)?/s',
            function ($m) {
                $attributs = $m[1];
                if (!str_contains($attributs, 'data-section-id=')) {
                    $titre = $m[3] ?? '';
                    // Un bloc sans titre (boutons d'action de Mon Espace) reste tel quel.
                    if ($titre === '') {
                        return $m[0];
                    }
                    $attributs .= ' data-section-id="' . self::rubriqueDuTitre($titre) . '"';
                }
                return '<div class="menu-section"' . $attributs . '>' . ($m[2] ?? '');
            },
            $html
        );

        // 3. Rubriques présentes, et premier lien de chacune.
        $rubriques = [];
        $positions = [];
        if (preg_match_all('/<div class="menu-section"[^>]*data-section-id="([a-z_]+)"/', $html, $blocs, PREG_OFFSET_CAPTURE)) {
            foreach ($blocs[1] as $i => [$id, $offset]) {
                $positions[] = [$blocs[0][$i][1], $id];
            }
        }
        foreach ($positions as $i => [$debut, $id]) {
            $fin = $positions[$i + 1][0] ?? strlen($html);
            $bloc = substr($html, $debut, $fin - $debut);

            if (!preg_match_all('/<a\b[^>]*>/i', $bloc, $liens)) {
                continue;
            }
            $premier = null;
            foreach ($liens[0] as $balise) {
                if (str_contains($balise, 'data-menu-masque') || str_contains($balise, 'data-bs-toggle')
                    || !preg_match('/\bhref="([^"]+)"/', $balise, $h)) {
                    continue;
                }
                $href = html_entity_decode($h[1]);
                if ($href === '#' || str_starts_with($href, 'javascript:') || str_starts_with($href, '#')) {
                    continue;
                }
                // Traitement s'ouvre sur la liste des écritures, comme avant.
                if ($id === 'traitement' && str_contains($href, 'accounting_entry_list')) {
                    $premier = $href;
                    break;
                }
                $premier ??= $href;
            }
            if ($premier !== null && !isset($rubriques[$id])) {
                $rubriques[$id] = $premier;
            }
        }

        // 4. La rubrique de la page ouverte : celle qui contient le lien actif.
        $courante = null;
        if (preg_match('/class="menu-link-(?:new|quick)\b[^"]*\sactive[\s"]/', $html, $actif, PREG_OFFSET_CAPTURE)) {
            foreach ($positions as [$debut, $id]) {
                if ($debut < $actif[0][1]) {
                    $courante = $id;
                }
            }
        }
        if ($courante === null || !isset($rubriques[$courante])) {
            $courante = ($memorisee && isset($rubriques[$memorisee])) ? $memorisee : array_key_first($rubriques);
        }

        // 5. Les blocs de la rubrique courante sont marqués ; les autres restent
        //    masqués par la feuille de style dès le premier affichage.
        if ($courante) {
            $html = str_replace(
                'data-section-id="' . $courante . '"',
                'data-section-id="' . $courante . '" data-rubrique-courante="1"',
                $html
            );
        }

        return ['html' => $html, 'courante' => $courante, 'rubriques' => $rubriques];
    }
}
