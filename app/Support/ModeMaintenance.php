<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

/**
 * Le mode maintenance de ComptaFlow, piloté depuis Super Admin › Erreurs &
 * maintenance, ou en ligne de commande (php artisan down / up).
 *
 * Il repose sur le mode maintenance de Laravel : tant qu'il est actif, toute
 * page affiche errors/503 (message personnalisé, contacts de l'assistance).
 * Un lien secret de contournement (https://…/{secret}) dépose un cookie qui
 * rend l'accès normal à l'équipe. Le super admin qui active la maintenance
 * reçoit ce cookie aussitôt : il ne se bloque pas lui-même. En dernier
 * recours, la page de connexion et l'interrupteur restent ouverts
 * (bootstrap/app.php, preventRequestsDuringMaintenance).
 *
 * Le message et l'auteur sont gardés dans un petit fichier JSON, lisible même
 * quand la base ne répond pas.
 */
final class ModeMaintenance
{
    public const MESSAGE_PAR_DEFAUT = "COMPTAFLOW fait l'objet d'une maintenance programmée pour améliorer le service. Vos données sont en sécurité ; l'accès revient dans quelques instants.";

    public static function chemin(): string
    {
        return storage_path('framework/maintenance-comptaflow.json');
    }

    public static function active(): bool
    {
        try {
            return app()->isDownForMaintenance();
        } catch (\Throwable) {
            return is_file(storage_path('framework/down'));
        }
    }

    /** @return array{message: string, personnalise: bool, depuis: ?string, par: ?string, secret: ?string} */
    public static function etat(): array
    {
        $json = [];
        if (is_file(self::chemin())) {
            $json = json_decode((string) @file_get_contents(self::chemin()), true) ?: [];
        }

        $secret = null;
        try {
            $secret = app()->maintenanceMode()->active() ? (app()->maintenanceMode()->data()['secret'] ?? null) : null;
        } catch (\Throwable) {
        }

        $message = trim((string) ($json['message'] ?? ''));

        return [
            'message' => $message !== '' ? $message : self::MESSAGE_PAR_DEFAUT,
            'personnalise' => $message !== '',
            'depuis' => $json['depuis'] ?? null,
            'par' => $json['par'] ?? null,
            'secret' => $secret ?? ($json['secret'] ?? null),
        ];
    }

    /**
     * Met le site en maintenance (ou met à jour le message s'il l'est déjà).
     * Retourne le secret de contournement.
     */
    public static function activer(?string $message, ?string $par): string
    {
        $etat = self::etat();
        $dejaActive = self::active();
        $secret = ($dejaActive && $etat['secret']) ? $etat['secret'] : Str::lower(Str::random(32));

        @mkdir(dirname(self::chemin()), 0775, true);
        file_put_contents(self::chemin(), json_encode([
            'message' => trim((string) $message) ?: null,
            'depuis' => $dejaActive && $etat['depuis'] ? $etat['depuis'] : now()->toIso8601String(),
            'par' => $par,
            'secret' => $secret,
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        // Page pré-rendue : elle s'affiche même si l'application ne démarre plus.
        Artisan::call('down', [
            '--secret' => $secret,
            '--render' => 'errors::503',
            '--retry' => 60,
        ]);

        return $secret;
    }

    public static function desactiver(): void
    {
        Artisan::call('up');
        @unlink(self::chemin());
    }

    public static function lienDeContournement(?string $secret = null): ?string
    {
        $secret ??= self::etat()['secret'];

        return $secret ? url('/' . $secret) : null;
    }
}
