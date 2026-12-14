<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Une offre d'abonnement ComptaFlow (« package »).
 *
 * La cible dit qui la souscrit : un CABINET (pour tous ses dossiers) ou une
 * ENTREPRISE INDÉPENDANTE. Le prix annuel n'est pas saisi : il vaut toujours
 * le prix mensuel multiplié par douze.
 */
class OffreAbonnement extends Model
{
    protected $table = 'offres_abonnement';

    public const CIBLE_CABINET = 'cabinet';
    public const CIBLE_ENTREPRISE = 'entreprise';

    public const CIBLES = [
        self::CIBLE_CABINET => 'Cabinet',
        self::CIBLE_ENTREPRISE => 'Entreprise indépendante',
    ];

    protected $fillable = [
        'code', 'nom', 'cible', 'niveau', 'prix_mensuel', 'duree_mois',
        'max_dossiers', 'max_utilisateurs', 'description', 'actif',
    ];

    protected $casts = [
        'prix_mensuel' => 'float',
        'duree_mois' => 'integer',
        'niveau' => 'integer',
        'max_dossiers' => 'integer',
        'max_utilisateurs' => 'integer',
        'actif' => 'boolean',
    ];

    public function scopeActives($query)
    {
        return $query->where('actif', true);
    }

    public function scopePour($query, string $cible)
    {
        return $query->where('cible', $cible);
    }

    /** Prix annuel : prix mensuel × 12, toujours calculé. */
    public function getPrixAnnuelAttribute(): float
    {
        return round((float) $this->prix_mensuel * 12, 2);
    }

    /** Nombre de mois couverts par une période de cette périodicité. */
    public function moisPour(string $periodicite): int
    {
        return $periodicite === Abonnement::ANNUEL ? 12 : max(1, (int) $this->duree_mois);
    }

    /** Montant d'une période de cette périodicité. */
    public function montantPour(string $periodicite): float
    {
        return round((float) $this->prix_mensuel * $this->moisPour($periodicite), 2);
    }

    public function libelleCible(): string
    {
        return self::CIBLES[$this->cible] ?? $this->cible;
    }

    public function abonnements()
    {
        return $this->hasMany(Abonnement::class, 'offre_id');
    }
}
