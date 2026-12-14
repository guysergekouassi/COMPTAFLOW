<?php

namespace App\Support;

/**
 * Caches de routes et de configuration plus anciens que le code.
 *
 * Un serveur mis à jour par un simple `git pull` garde le cache produit par
 * `php artisan optimize` (ou `route:cache` / `config:cache`) de la version
 * précédente : Laravel le lit tel quel, sans regarder les fichiers. Les routes
 * apparues depuis n'existent alors pas, et toute page qui les cite (la barre
 * latérale d'une comptabilité, par exemple) tombe en erreur 500 « Route [...]
 * not defined ».
 *
 * Appelé au tout début de bootstrap/app.php : un cache plus ancien que l'un
 * des fichiers dont il est tiré est supprimé ; s'il ne peut pas l'être (droits
 * du dossier), il est ignoré pour la requête en cours. Un cache régénéré après
 * la mise à jour (plus récent que les fichiers) est utilisé normalement.
 */
final class CachesPerimes
{
    /** cache => [variable d'environnement de Laravel, chemin par défaut, sources]. */
    private const CACHES = [
        'routes' => ['APP_ROUTES_CACHE', 'bootstrap/cache/routes-v7.php', ['routes/*.php', 'routes/*/*.php']],
        'configuration' => ['APP_CONFIG_CACHE', 'bootstrap/cache/config.php', ['config/*.php']],
    ];

    /**
     * Écarte les caches périmés. Retourne, pour chacun, « supprimé » ou
     * « ignoré » (vide : rien à faire). Ne lève jamais d'exception.
     *
     * @return array<string, string>
     */
    public static function ecarter(string $base): array
    {
        $ecartes = [];

        foreach (self::CACHES as $nom => [$variable, $defaut, $sources]) {
            try {
                // Chemin personnalisé par l'hébergeur : on n'y touche pas.
                if (self::env($variable) !== null) {
                    continue;
                }

                $cache = $base . '/' . $defaut;
                if (!is_file($cache) || !self::perime($cache, $base, $sources)) {
                    continue;
                }

                if (@unlink($cache) || !is_file($cache)) {
                    $ecartes[$nom] = 'supprimé';
                    continue;
                }

                // Suppression impossible : Laravel cherchera un cache absent
                // et relira les fichiers, pour cette requête.
                $ignore = $base . '/bootstrap/cache/' . $nom . '-perime-ignore.php';
                $_SERVER[$variable] = $_ENV[$variable] = $ignore;
                putenv($variable . '=' . $ignore);
                $ecartes[$nom] = 'ignoré';
            } catch (\Throwable $e) {
                // Le démarrage de l'application ne doit jamais dépendre de ce contrôle.
            }
        }

        return $ecartes;
    }

    /** Un des fichiers sources est-il plus récent que le cache ? */
    public static function perime(string $cache, string $base, array $sources): bool
    {
        clearstatcache();
        $dateCache = @filemtime($cache);
        if ($dateCache === false) {
            return false;
        }

        foreach ($sources as $motif) {
            foreach (glob($base . '/' . $motif) ?: [] as $fichier) {
                if (@filemtime($fichier) > $dateCache) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function env(string $variable): ?string
    {
        $valeur = $_SERVER[$variable] ?? $_ENV[$variable] ?? getenv($variable);

        return ($valeur === false || $valeur === '' || $valeur === null) ? null : (string) $valeur;
    }
}
