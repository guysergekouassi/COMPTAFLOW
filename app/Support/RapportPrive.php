<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Rapports générés à la demande (aperçus de grand livre et de balance, documents
 * de l'agent IA) : rangés hors du dossier public, par société, sous un nom
 * aléatoire, et servis seulement par une route authentifiée qui vérifie la
 * société (RapportPriveController).
 *
 * Avant, ils allaient dans public/previews sous un nom devinable
 * (preview_balance_4_<heure>.pdf, ia_grand_livre_<heure>.pdf) : n'importe qui
 * pouvait les télécharger en devinant l'heure.
 */
final class RapportPrive
{
    public const TYPES = [
        'pdf' => 'application/pdf',
        'html' => 'text/html; charset=UTF-8',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    public static function dossier(int $companyId): string
    {
        return storage_path('app/private/rapports/' . $companyId);
    }

    /**
     * Prépare un emplacement neuf et renvoie [nom du fichier, chemin absolu].
     * Le nom (40 caractères aléatoires) ne dit rien du contenu ni de l'heure.
     */
    public static function emplacement(int $companyId, string $extension): array
    {
        $extension = strtolower($extension);
        if ($companyId <= 0 || !isset(self::TYPES[$extension])) {
            throw new \InvalidArgumentException('Rapport : société ou format invalide.');
        }

        $dossier = self::dossier($companyId);
        if (!is_dir($dossier) && !mkdir($dossier, 0755, true) && !is_dir($dossier)) {
            throw new \RuntimeException('Impossible de créer le dossier des rapports.');
        }

        $nom = Str::random(40) . '.' . $extension;

        return [$nom, $dossier . DIRECTORY_SEPARATOR . $nom];
    }

    /** Écrit le contenu et renvoie le nom du fichier. */
    public static function enregistrer(string $contenu, int $companyId, string $extension): string
    {
        [$nom, $chemin] = self::emplacement($companyId, $extension);
        if (file_put_contents($chemin, $contenu, LOCK_EX) === false) {
            throw new \RuntimeException("Impossible d'écrire le rapport.");
        }

        return $nom;
    }

    /** Chemin absolu d'un rapport de la société, ou null (nom invalide, absent). */
    public static function chemin(int $companyId, string $nom): ?string
    {
        if ($companyId <= 0 || !preg_match('/^[A-Za-z0-9]{40}\.(pdf|html|xlsx)$/', $nom)) {
            return null;
        }

        $chemin = self::dossier($companyId) . DIRECTORY_SEPARATOR . $nom;

        return is_file($chemin) ? $chemin : null;
    }

    /** Adresse du rapport pour un écran (session web). */
    public static function url(string $nom): string
    {
        return route('rapport.prive', ['fichier' => $nom]);
    }

    /** Adresse du rapport pour l'API (jeton Sanctum). */
    public static function urlApi(string $nom): string
    {
        return route('api.rapport.prive', ['fichier' => $nom]);
    }

    public static function reponse(string $chemin)
    {
        $extension = strtolower(pathinfo($chemin, PATHINFO_EXTENSION));

        $entetes = [
            'Content-Type' => self::TYPES[$extension] ?? 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex',
        ];
        if ($extension === 'html') {
            // Aperçu généré par l'application : aucun script n'y est attendu.
            $entetes['Content-Security-Policy'] = "script-src 'none'; object-src 'none'; base-uri 'none'";
        }

        return response()->file($chemin, $entetes);
    }
}
