<?php

namespace App\Models;

use App\Support\Erreurs\ErreurServeur;
use App\Support\SchemaDisponible;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Une erreur serveur vue en production, telle que le Super Admin la suit
 * (Pilotage › Erreurs & maintenance).
 *
 * Une ligne par défaut (classe, fichier, ligne) ; chaque occurrence
 * l'incrémente. Marquée résolue, elle se rouvre si elle se reproduit. Elle
 * passe aussi d'elle-même en « résolue » quand le fichier fautif a changé
 * depuis (un correctif a été déployé).
 */
class ErreurConsignee extends Model
{
    protected $table = 'erreurs_serveur';

    public const A_TRAITER = 'a_traiter';
    public const RESOLUE = 'resolue';

    protected $fillable = [
        'empreinte', 'reference', 'classe', 'message', 'fichier', 'ligne', 'empreinte_fichier', 'url', 'methode',
        'user_id', 'company_id', 'contexte', 'trace', 'occurrences', 'premiere_occurrence_le', 'derniere_occurrence_le',
        'statut', 'resolue_le', 'resolue_par', 'derniere_alerte_le',
    ];

    protected $casts = [
        'contexte' => 'array',
        'premiere_occurrence_le' => 'datetime',
        'derniere_occurrence_le' => 'datetime',
        'resolue_le' => 'datetime',
        'derniere_alerte_le' => 'datetime',
    ];

    /** La table existe-t-elle (migration lancée) ? */
    public static function disponible(): bool
    {
        return SchemaDisponible::table('erreurs_serveur');
    }

    public function scopeATraiter(Builder $q): Builder
    {
        return $q->where('statut', self::A_TRAITER);
    }

    /** Nombre d'erreurs à traiter (pastille du menu). Zéro si indisponible. */
    public static function nombreATraiter(): int
    {
        try {
            return self::disponible() ? self::aTraiter()->count() : 0;
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Consigner une occurrence. Silencieux en cas d'échec : la base peut être
     * précisément ce qui ne répond pas.
     */
    public static function consigner(\Throwable $e, array $contexte): ?self
    {
        try {
            if (!self::disponible()) {
                return null;
            }

            $empreinte = ErreurServeur::empreinte($e);
            $fichierAbsolu = base_path(ErreurServeur::fichier($e));

            $erreur = self::firstOrNew(['empreinte' => $empreinte]);
            $erreur->fill([
                'reference' => $contexte['reference'] ?? ErreurServeur::reference($e),
                'classe' => mb_substr($e::class, 0, 255),
                'message' => mb_substr((string) $e->getMessage(), 0, 5000),
                'fichier' => mb_substr(ErreurServeur::fichier($e), 0, 500),
                'ligne' => ErreurServeur::ligne($e),
                'empreinte_fichier' => is_file($fichierAbsolu) ? sha1_file($fichierAbsolu) : null,
                'url' => $contexte['url'] ?? null,
                'methode' => $contexte['methode'] ?? null,
                'user_id' => $contexte['user_id'] ?? null,
                'company_id' => $contexte['company_id'] ?? null,
                'contexte' => array_intersect_key($contexte, array_flip(['ip', 'utilisateur', 'entreprise', 'date', 'console', 'leve_dans'])),
                'trace' => mb_substr(str_replace(base_path() . DIRECTORY_SEPARATOR, '', $e->getTraceAsString()), 0, 60000),
                'derniere_occurrence_le' => now(),
                // Revenue après une résolution : elle se rouvre.
                'statut' => self::A_TRAITER,
                'resolue_le' => null,
                'resolue_par' => null,
            ]);
            $erreur->premiere_occurrence_le ??= now();
            $erreur->occurrences = $erreur->exists ? $erreur->occurrences + 1 : 1;
            $erreur->save();

            return $erreur;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Les erreurs dont le fichier fautif a changé depuis la dernière occurrence
     * sont tenues pour corrigées (un correctif a été déployé).
     */
    public static function resoudreCellesCorrigeesParUnDeploiement(): int
    {
        $n = 0;
        foreach (self::aTraiter()->whereNotNull('empreinte_fichier')->get(['id', 'fichier', 'empreinte_fichier']) as $erreur) {
            $chemin = base_path($erreur->fichier);
            $actuel = is_file($chemin) ? sha1_file($chemin) : null;
            if ($actuel !== $erreur->empreinte_fichier) {
                $erreur->update(['statut' => self::RESOLUE, 'resolue_le' => now(), 'resolue_par' => 'Correctif déployé (fichier modifié)']);
                $n++;
            }
        }

        return $n;
    }

    public function utilisateur()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function entreprise()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    /** Le nom court de la classe (QueryException plutôt que Illuminate\Database\…). */
    public function getClasseCourteAttribute(): string
    {
        return class_basename($this->classe);
    }
}
