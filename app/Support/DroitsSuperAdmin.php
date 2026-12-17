<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Les droits d'un super administrateur secondaire.
 *
 * Un super admin secondaire n'administre aucune entreprise en particulier :
 * c'est un super admin aux droits limités. Ce qu'on lui confie, ce sont des
 * ESPACES de la console (Entreprises, Utilisateurs, Abonnements…). Chaque
 * espace couvre un ensemble de routes, désignées par leur nom.
 *
 * Le contrôle se fait au même endroit pour toutes les pages : le middleware
 * `superadmin` lit le nom de la route demandée et le confronte à ce
 * catalogue. `User::hasPermission()` s'en sert aussi, de sorte que le menu
 * (qui interroge les noms de route) ne montre que les espaces confiés.
 *
 * Une route super admin qui n'appartient à aucun espace est refusée au
 * secondaire : une page nouvelle n'est pas ouverte par défaut.
 */
class DroitsSuperAdmin
{
    /**
     * Espaces délégables : clé => [libellé, description, icône, motifs de noms de route].
     */
    public const ESPACES = [
        'pilotage.activite' => [
            'Activité & performance',
            "Suivi des activités et rapports de performance de la plateforme.",
            'fa-chart-line',
            ['superadmin.activities*', 'superadmin.reports*', 'superadmin.activite*', 'superadmin.performance*'],
        ],
        'pilotage.erreurs' => [
            'Erreurs & maintenance',
            "Journal des erreurs serveur (détail, résolution, purge) et mode maintenance du site.",
            'fa-bug',
            ['superadmin.erreurs*', 'superadmin.maintenance*'],
        ],
        'pilotage.abonnements' => [
            'Abonnements & offres',
            'Abonnements, offres souscrites et honoraires.',
            'fa-gem',
            ['superadmin.abonnements*', 'superadmin.packs*', 'superadmin.honoraires*', 'pricing.show'],
        ],
        'pilotage.applications' => [
            'Applications & liaisons',
            'Applications liées, documentation des intégrations, liaisons SELFLOW, contrats de payload.',
            'fa-plug',
            ['superadmin.applications*', 'superadmin.liaison_compta*', 'superadmin.integration-docs*',
             'superadmin.integrations*', 'superadmin.liaisons*', 'superadmin.payloads*'],
        ],
        'pilotage.configuration' => [
            'Configuration système',
            'Visibilité des pages, intelligence artificielle et réglages avancés.',
            'fa-sliders',
            ['superadmin.configuration*', 'superadmin.pages.*', 'superadmin.ia.*', 'superadmin.ai-credentials.*',
             'ia.clear-config'],
        ],
        'gouvernance.entreprises' => [
            'Entreprises & exercices',
            'Consulter, modifier, activer ou supprimer les entreprises et leurs exercices comptables.',
            'fa-building',
            ['superadmin.entreprises.*', 'superadmin.entities', 'superadmin.companies.*', 'superadmin.accounting.*', 'toggle'],
        ],
        'gouvernance.utilisateurs' => [
            'Utilisateurs',
            'Consulter, modifier et supprimer les comptes utilisateurs.',
            'fa-users',
            ['superadmin.users*', 'superadmin.admins.*'],
        ],
        'gouvernance.creation' => [
            'Création',
            'Créer des entreprises (avec exercices et administrateur) et des utilisateurs.',
            'fa-circle-plus',
            ['superadmin.creation.*'],
        ],
        'gouvernance.acces' => [
            "Habilitations & contrôle d'accès",
            'Activer, désactiver, suspendre, révoquer des accès et modifier des habilitations.',
            'fa-user-shield',
            ['superadmin.access*', 'superadmin.habilitations.*'],
        ],
        'gouvernance.affectations' => [
            'Affectations',
            'Rattacher des personnes à des comptabilités et à des cabinets.',
            'fa-user-plus',
            ['superadmin.affectations*'],
        ],
        'gouvernance.switch' => [
            'Switch entreprise',
            "Entrer dans une entreprise ou se connecter à la place d'un utilisateur.",
            'fa-right-left',
            ['superadmin.switch*'],
        ],
        'gouvernance.corbeille' => [
            'Archives & corbeille',
            'Consulter et restaurer les suppressions, vider la corbeille.',
            'fa-trash-can-arrow-up',
            ['superadmin.archives*', 'superadmin.corbeille*'],
        ],
        'taches' => [
            'Tâches administratives',
            'Créer, assigner et suivre les tâches administratives.',
            'fa-list-check',
            ['superadmin.tasks.*'],
        ],
    ];

    /** Toujours ouvertes à un super admin secondaire actif. */
    public const TOUJOURS = [
        'superadmin.dashboard', 'superadmin.mon_compte', 'superadmin.mot_de_passe*', 'superadmin.switch.return',
        'notifications.*',
    ];

    /** Jamais délégables : réservées au super admin principal. */
    public const RESERVEES = ['superadmin.secondary.*', 'superadmin.supervision*'];

    /** Les clés d'espaces existantes. */
    public static function cles(): array
    {
        return array_keys(self::ESPACES);
    }

    /** Libellé lisible d'un espace. */
    public static function libelle(string $cle): string
    {
        return self::ESPACES[$cle][0] ?? $cle;
    }

    /** L'espace dont relève une route, ou null. */
    public static function espaceDe(?string $route): ?string
    {
        if (!$route) {
            return null;
        }
        foreach (self::ESPACES as $cle => [, , , $motifs]) {
            if (Str::is($motifs, $route)) {
                return $cle;
            }
        }

        return null;
    }

    /** La route relève-t-elle de la console super admin (au sens de ce catalogue) ? */
    public static function estUneRouteSuperAdmin(string $route): bool
    {
        return str_starts_with($route, 'superadmin.')
            || Str::is(self::TOUJOURS, $route)
            || self::espaceDe($route) !== null;
    }

    /** Les espaces confiés à ce compte (clés). */
    public static function espacesDe(User $user): array
    {
        if ($user->isPrimarySuperAdmin()) {
            return self::cles();
        }
        $habilitations = $user->habilitations ?? [];
        if (!is_array($habilitations)) {
            $habilitations = json_decode((string) $habilitations, true) ?: [];
        }

        return array_values(array_filter(self::cles(), fn ($cle) => isset($habilitations[$cle])
            && in_array($habilitations[$cle], ['1', 1, true], true)));
    }

    /** Ne garde que des clés d'espaces valides, au format [clé => "1"]. */
    public static function filtrer(array $choix): array
    {
        $retenus = [];
        foreach ($choix as $k => $v) {
            $cle = is_int($k) ? $v : $k;
            if (is_string($cle) && isset(self::ESPACES[$cle]) && (is_int($k) || in_array($v, ['1', 1, true, 'on'], true))) {
                $retenus[$cle] = '1';
            }
        }

        return $retenus;
    }

    /**
     * Ce compte peut-il ouvrir la route nommée $route ?
     */
    public static function autorise(User $user, ?string $route): bool
    {
        if (!$user->isSuperAdmin()) {
            return false;
        }
        if ($user->isPrimarySuperAdmin()) {
            return true;
        }
        if ($user->is_active === false || $user->is_blocked) {
            return false;
        }
        if (!$route) {
            return false;
        }
        if (Str::is(self::RESERVEES, $route)) {
            return false;
        }
        if (Str::is(self::TOUJOURS, $route)) {
            return true;
        }

        $espace = self::espaceDe($route);

        return $espace !== null && in_array($espace, self::espacesDe($user), true);
    }
}
