<?php

namespace App\Services\Immobilisations;

/**
 * Barème indicatif des durées d'amortissement par compte de classe 2
 * (pratique SYSCOHADA / Côte d'Ivoire). Le préfixe le plus long l'emporte.
 * Durée null = immobilisation non amortissable (terrains, fonds commercial,
 * immobilisations financières).
 */
class BaremeAmortissement
{
    public const BAREME = [
        '21'  => ['Immobilisations incorporelles', 5],
        '211' => ['Frais de développement', 5],
        '212' => ['Brevets, licences, concessions', 5],
        '213' => ['Logiciels et sites internet', 3],
        '215' => ['Fonds commercial', null],
        '216' => ['Droit au bail', null],
        '22'  => ['Terrains', null],
        '23'  => ['Bâtiments, installations et agencements', 20],
        '231' => ['Bâtiments industriels, agricoles, commerciaux', 20],
        '232' => ['Bâtiments administratifs et commerciaux', 20],
        '234' => ['Installations techniques', 10],
        '235' => ['Aménagements de bureaux', 10],
        '237' => ['Bâtiments industriels sur sol d\'autrui', 20],
        '238' => ['Aménagements, agencements', 10],
        '24'  => ['Matériel, mobilier et actifs biologiques', 5],
        '241' => ['Matériel et outillage industriel et commercial', 5],
        '2441' => ['Matériel de bureau', 5],
        '2442' => ['Matériel informatique', 3],
        '2444' => ['Mobilier de bureau', 10],
        '244' => ['Matériel et mobilier de bureau', 5],
        '245' => ['Matériel de transport', 4],
        '246' => ['Actifs biologiques', 5],
        '247' => ['Agencements, aménagements du matériel', 10],
        '248' => ['Autres matériels', 5],
        '25'  => ['Avances et acomptes sur immobilisations', null],
        '26'  => ['Titres de participation', null],
        '27'  => ['Autres immobilisations financières', null],
    ];

    /** Libellés des grandes rubriques (2 premiers chiffres). */
    public const RUBRIQUES = [
        '21' => 'Immobilisations incorporelles',
        '22' => 'Terrains',
        '23' => 'Bâtiments, installations techniques et agencements',
        '24' => 'Matériel, mobilier et actifs biologiques',
        '25' => 'Avances et acomptes versés sur immobilisations',
        '26' => 'Titres de participation',
        '27' => 'Autres immobilisations financières',
    ];

    /**
     * @return array{prefixe: string, libelle: string, duree: ?int, taux: ?float, amortissable: bool}|null
     */
    public static function pour(?string $numeroCompte): ?array
    {
        $numero = preg_replace('/\D/', '', (string) $numeroCompte);
        for ($l = min(4, strlen($numero)); $l >= 2; $l--) {
            $p = substr($numero, 0, $l);
            if (isset(self::BAREME[$p])) {
                [$libelle, $duree] = self::BAREME[$p];

                return [
                    'prefixe' => $p,
                    'libelle' => $libelle,
                    'duree' => $duree,
                    'taux' => $duree ? round(100 / $duree, 2) : null,
                    'amortissable' => $duree !== null,
                ];
            }
        }

        return null;
    }

    /** Catégorie de la fiche (incorporelle / corporelle / financière). */
    public static function categorie(?string $numeroCompte): string
    {
        $r = substr(preg_replace('/\D/', '', (string) $numeroCompte), 0, 2);

        return match (true) {
            $r === '21' => 'incorporelle',
            in_array($r, ['26', '27'], true) => 'financiere',
            default => 'corporelle',
        };
    }

    /** Compte d'amortissement attendu : 2xyz → 28yz (SYSCOHADA). */
    public static function compteAmortissement(?string $numeroCompte): string
    {
        $n = preg_replace('/\D/', '', (string) $numeroCompte);

        return '28' . substr($n, 1, 2);
    }

    /** Compte de dotation : 6812 (incorporelles) ou 6813 (corporelles). */
    public static function compteDotation(?string $numeroCompte): string
    {
        return str_starts_with(preg_replace('/\D/', '', (string) $numeroCompte), '21') ? '6812' : '6813';
    }
}
