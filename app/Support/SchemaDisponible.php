<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Le schéma de la base est-il à jour ?
 *
 * Le serveur de production peut recevoir le code (git pull) avant que les
 * migrations soient lancées. Le code qui lit une table ou une colonne récente
 * vérifie ici qu'elle existe, et se dégrade proprement sinon (page sans la
 * fonction nouvelle, message clair) au lieu d'une erreur serveur.
 *
 * Les réponses sont gardées le temps de la requête (une seule question à la
 * base par table ou colonne). Une erreur de connexion vaut « absent ».
 */
final class SchemaDisponible
{
    /** @var array<string, bool> */
    private static array $cache = [];

    public static function table(string $table): bool
    {
        return self::$cache['t:' . $table] ??= self::essayer(fn () => Schema::hasTable($table));
    }

    public static function colonne(string $table, string $colonne): bool
    {
        return self::$cache['c:' . $table . '.' . $colonne] ??= self::essayer(fn () => Schema::hasColumn($table, $colonne));
    }

    /** Oublie les réponses gardées (après une migration, dans les tests). */
    public static function oublier(): void
    {
        self::$cache = [];
    }

    private static function essayer(callable $question): bool
    {
        try {
            return (bool) $question();
        } catch (\Throwable) {
            return false;
        }
    }
}
