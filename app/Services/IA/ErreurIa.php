<?php

namespace App\Services\IA;

use RuntimeException;

/**
 * Échec d'un appel IA, classé pour afficher à l'utilisateur un message utile
 * au lieu d'un « service indisponible » générique.
 */
class ErreurIa extends RuntimeException
{
    public const NON_CONFIGUREE = 'non_configuree';
    public const QUOTA = 'quota';
    public const QUOTA_FOURNISSEUR = 'quota_fournisseur';
    public const CLE_INVALIDE = 'cle_invalide';
    public const RESEAU = 'reseau';
    public const FOURNISSEUR = 'fournisseur';
    public const REPONSE_ILLISIBLE = 'reponse_illisible';

    public function __construct(public readonly string $type, string $message, public readonly ?string $detail = null)
    {
        parent::__construct($message);
    }

    public static function nonConfiguree(): self
    {
        return new self(self::NON_CONFIGUREE, "Aucune IA n'est configurée pour votre entreprise. Demandez à l'administrateur de la plateforme d'activer un fournisseur IA pour ce dossier.");
    }

    public static function quota(?array $quota = null): self
    {
        $precision = '';
        if ($quota && isset($quota['limite'])) {
            $precision = ' (' . (int) ($quota['utilise'] ?? $quota['limite']) . ' / ' . (int) $quota['limite'] . ')';
        }
        return new self(self::QUOTA, "Le quota d'utilisation de l'IA de votre abonnement est atteint{$precision}. Il sera renouvelé à la prochaine période, ou passez à un abonnement supérieur.");
    }

    public static function reseau(?string $detail = null): self
    {
        return new self(self::RESEAU, "Impossible de joindre le service IA : la connexion réseau du serveur a échoué ou a expiré. Vérifiez la connexion puis réessayez.", $detail);
    }

    public static function depuisHttp(int $statut, string $libelle, ?string $detail = null): self
    {
        $detailCourt = $detail ? mb_substr(trim(strip_tags($detail)), 0, 160) : null;

        return match (true) {
            in_array($statut, [401, 403], true) => new self(self::CLE_INVALIDE, "La clé d'accès au fournisseur IA ({$libelle}) est refusée. Demandez à l'administrateur de la plateforme de la vérifier.", $detailCourt),
            $statut === 429 => new self(self::QUOTA_FOURNISSEUR, "Le fournisseur IA ({$libelle}) limite temporairement les requêtes (trop de demandes ou crédit épuisé). Réessayez dans quelques minutes.", $detailCourt),
            $statut >= 500 => new self(self::FOURNISSEUR, "Le fournisseur IA ({$libelle}) est momentanément indisponible (erreur {$statut}). Réessayez dans un instant.", $detailCourt),
            default => new self(self::FOURNISSEUR, "Le fournisseur IA ({$libelle}) a refusé la demande (erreur {$statut})" . ($detailCourt ? " : {$detailCourt}" : '.'), $detailCourt),
        };
    }

    public static function reponseIllisible(): self
    {
        return new self(self::REPONSE_ILLISIBLE, "La réponse de l'IA n'a pas pu être lue. Relancez la demande ; si le problème persiste, essayez avec un document plus net.");
    }

    /** Code HTTP renvoyé au navigateur. */
    public function statutHttp(): int
    {
        return match ($this->type) {
            self::NON_CONFIGUREE => 503,
            self::QUOTA, self::QUOTA_FOURNISSEUR => 429,
            self::REPONSE_ILLISIBLE => 422,
            default => 502,
        };
    }

    public function versTableau(): array
    {
        return ['success' => false, 'error_type' => $this->type, 'error' => $this->getMessage()];
    }
}
