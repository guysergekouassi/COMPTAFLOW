<?php

namespace App\Support;

use App\Models\Balance;
use App\Models\BalanceTiers;
use App\Models\GrandLivre;
use App\Models\GrandLivreTiers;
use App\Models\RapportBalanceAnalytique;
use App\Models\RapportGrandLivreAnalytique;

/**
 * Grands livres, balances et rapports analytiques enregistrés (liste « mes
 * documents » de chaque écran).
 *
 * Ils étaient rangés dans public/<dossier> sous un nom devinable
 * (grand_livre_401000_411999_20261217140512.pdf) et servis tels quels par le
 * serveur web, sans connexion. Ils sont désormais dans storage/app/private/
 * <dossier>, à la même adresse /<dossier>/<fichier>, servie par une route
 * authentifiée qui ne rend un fichier que s'il est enregistré pour la société
 * ouverte (RapportEnregistreController). Les fichiers déjà présents dans
 * public se déplacent avec `php artisan rapports:proteger`.
 */
final class RapportsEnregistres
{
    /** dossier => [modèle, colonne du nom de fichier] */
    public const DOSSIERS = [
        'grand_livres' => [GrandLivre::class, 'grand_livre'],
        'grand_livres_tiers' => [GrandLivreTiers::class, 'grand_livre_tiers'],
        'balances' => [Balance::class, 'balance'],
        'balances_tiers' => [BalanceTiers::class, 'balance_tiers'],
        'rapports_analytiques' => [[RapportBalanceAnalytique::class, RapportGrandLivreAnalytique::class], 'fichier'],
    ];

    /** Dossier privé (créé au besoin), sans barre finale. */
    public static function dossier(string $dossier): string
    {
        if (!isset(self::DOSSIERS[$dossier])) {
            throw new \InvalidArgumentException('Dossier de rapports inconnu.');
        }

        $chemin = storage_path('app/private/' . $dossier);
        if (!is_dir($chemin)) {
            @mkdir($chemin, 0755, true);
        }

        return $chemin;
    }

    /** Le fichier est-il enregistré pour cette société ? */
    public static function appartientA(string $dossier, string $fichier, int $companyId): bool
    {
        [$modeles, $colonne] = self::DOSSIERS[$dossier];

        foreach ((array) $modeles as $modele) {
            if ($modele::withoutGlobalScopes()->where('company_id', $companyId)->where($colonne, $fichier)->exists()) {
                return true;
            }
        }

        return false;
    }
}
