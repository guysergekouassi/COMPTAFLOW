<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Une période réglée d'un abonnement : la première souscription, un
 * réabonnement avant l'échéance, ou une réactivation après.
 */
class AbonnementPeriode extends Model
{
    protected $table = 'abonnement_periodes';

    public const NATURES = [
        'abonnement' => 'Abonnement',
        'reabonnement' => 'Réabonnement',
        'reactivation' => 'Réactivation',
    ];

    protected $fillable = [
        'abonnement_id', 'offre_id', 'nature', 'periodicite', 'mois', 'montant',
        'du', 'au', 'enregistre_par', 'reference',
    ];

    protected $casts = [
        'du' => 'date',
        'au' => 'date',
        'montant' => 'float',
        'mois' => 'integer',
    ];

    public function abonnement()
    {
        return $this->belongsTo(Abonnement::class);
    }

    public function offre()
    {
        return $this->belongsTo(OffreAbonnement::class, 'offre_id');
    }

    public function libelleNature(): string
    {
        return self::NATURES[$this->nature] ?? $this->nature;
    }
}
