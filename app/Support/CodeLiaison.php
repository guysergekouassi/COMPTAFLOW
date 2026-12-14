<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Le code de liaison d'application à application, sous sa forme affichée
 * `NOMAPP:CODE`.
 *
 * Le nom devant les deux-points n'est pas un secret : il évite de coller le
 * code dans la mauvaise application. Seule la partie après les deux-points
 * est vérifiée (par son empreinte SHA-256, jamais en clair).
 */
final class CodeLiaison
{
    public const PREFIXE = 'cf_link_';

    /** « Contact Flow » → « CONTACT-FLOW ». */
    public static function etiquette(string $nomApplication): string
    {
        $etiquette = strtoupper(Str::slug($nomApplication));

        return $etiquette !== '' ? $etiquette : 'APPLICATION';
    }

    public static function generer(): string
    {
        return self::PREFIXE . Str::random(48);
    }

    public static function afficher(string $nomApplication, string $code): string
    {
        return self::etiquette($nomApplication) . ':' . $code;
    }

    /**
     * Retire ce qu'un copier-coller ajoute (espaces, retours, guillemets) et
     * sépare l'étiquette du code.
     *
     * @return array{0: ?string, 1: string} [étiquette ou null, code]
     */
    public static function decomposer(string $brut): array
    {
        $propre = preg_replace('/[\s\x{00A0}\x{200B}-\x{200D}\x{2060}\x{FEFF}]+/u', '', $brut) ?? '';
        $propre = trim($propre, "\"'`«»“”‘’");

        if (str_contains($propre, ':')) {
            $position = strrpos($propre, ':');
            $etiquette = trim(substr($propre, 0, $position), "\"'`«»“”‘’");
            $code = trim(substr($propre, $position + 1), "\"'`«»“”‘’");

            return [$etiquette !== '' ? $etiquette : null, $code];
        }

        return [null, $propre];
    }

    public static function empreinte(string $code): string
    {
        return hash('sha256', $code);
    }
}
