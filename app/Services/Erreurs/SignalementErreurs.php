<?php

namespace App\Services\Erreurs;

use App\Mail\AlerteErreurServeurMail;
use App\Models\ErreurConsignee;
use App\Support\Erreurs\ErreurServeur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/**
 * À chaque erreur serveur : consignation au journal du Super Admin, puis
 * courriel d'alerte à l'équipe technique (config/alertes.php).
 *
 * Anti-spam : une même erreur (même empreinte) n'envoie qu'un courriel par
 * période (10 min par défaut). Les occurrences de la période sont comptées
 * dans le cache et annoncées par le courriel suivant.
 *
 * Rien ici ne doit jamais provoquer d'erreur à son tour : tout est sous
 * try/catch, et un signalement en cours n'en déclenche pas un autre.
 */
class SignalementErreurs
{
    private static bool $enCours = false;

    /** Point d'entrée, branché dans bootstrap/app.php (withExceptions → report). */
    public static function signaler(\Throwable $e, ?Request $requete = null): void
    {
        if (self::$enCours) {
            return;
        }
        self::$enCours = true;

        try {
            if (!ErreurServeur::estUne($e)) {
                return;
            }
            $contexte = ErreurServeur::contexte($e, $requete);
            $erreur = ErreurConsignee::consigner($e, $contexte);
            self::alerter($e, $contexte, $erreur);
        } catch (\Throwable) {
            // Le signalement ne doit jamais aggraver la panne.
        } finally {
            self::$enCours = false;
        }
    }

    /** Un vrai service d'envoi est-il configuré ? (pas « log », pas « array ») */
    public static function envoiPossible(): bool
    {
        $mailer = (string) config('mail.default');

        return $mailer !== ''
            && !in_array($mailer, (array) config('alertes.erreurs.mailers_factices', ['log', 'array']), true)
            && config('mail.mailers.' . $mailer) !== null;
    }

    /** @return string[] */
    public static function destinataires(): array
    {
        return array_values(array_filter(
            (array) config('alertes.erreurs.destinataires', []),
            fn ($a) => is_string($a) && filter_var($a, FILTER_VALIDATE_EMAIL)
        ));
    }

    /**
     * Envoie le courriel si la période de cette empreinte est écoulée.
     * Retourne true si un courriel est parti.
     */
    public static function alerter(\Throwable $e, array $contexte, ?ErreurConsignee $erreur = null): bool
    {
        try {
            if (!config('alertes.erreurs.actif', true) || !self::envoiPossible() || !self::destinataires()) {
                return false;
            }

            $empreinte = ErreurServeur::empreinte($e);
            $minutes = max(1, (int) config('alertes.erreurs.periode_minutes', 10));
            $cleCompteur = 'alertes_erreurs:compteur:' . $empreinte;
            $cleVerrou = 'alertes_erreurs:verrou:' . $empreinte;

            // Cache par défaut ; s'il ne répond pas (cache en base alors que la base
            // est en panne), le cache fichier : jamais un courriel par requête.
            $occurrences = null;
            $envoyer = false;
            foreach ([null, 'file'] as $store) {
                try {
                    $cache = Cache::store($store);
                    $cache->add($cleCompteur, 0, now()->addDay());
                    $occurrences = (int) $cache->increment($cleCompteur);
                    // add() n'écrit que si la clé est absente : un seul envoi par période.
                    $envoyer = $cache->add($cleVerrou, now()->timestamp, now()->addMinutes($minutes));
                    if ($envoyer) {
                        $cache->put($cleCompteur, 0, now()->addDay());
                    }
                    break;
                } catch (\Throwable) {
                    $occurrences = null;
                }
            }
            if ($occurrences === null) {
                // Aucun cache : on se fie à la date du dernier courriel au journal.
                $occurrences = 1;
                $envoyer = $erreur !== null
                    && (!$erreur->derniere_alerte_le || $erreur->derniere_alerte_le->lt(now()->subMinutes($minutes)));
            }

            if (!$envoyer) {
                return false;
            }

            Mail::to(self::destinataires())->send(new AlerteErreurServeurMail(
                $contexte + [
                    'trace' => ErreurServeur::traceCourte($e),
                    'occurrences_periode' => max(1, $occurrences),
                    'occurrences_total' => $erreur?->occurrences,
                    'periode_minutes' => $minutes,
                    'lien' => $erreur ? self::lien($erreur) : null,
                ]
            ));

            if ($erreur) {
                try {
                    $erreur->forceFill(['derniere_alerte_le' => now()])->saveQuietly();
                } catch (\Throwable) {
                }
            }

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private static function lien(ErreurConsignee $erreur): ?string
    {
        try {
            return route('superadmin.erreurs.show', $erreur->id);
        } catch (\Throwable) {
            return null;
        }
    }
}
