<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Action proposée par l'IA, qui n'a d'effet qu'après validation explicite.
 */
class IaProposition extends Model
{
    protected $table = 'ia_propositions';

    protected $fillable = [
        'company_id', 'user_id', 'conversation_id', 'exercice_id', 'usage', 'type', 'statut',
        'donnees', 'resultat', 'lignes_proposees', 'lignes_corrigees', 'ia_log_id', 'traitee_le',
    ];

    protected $casts = [
        'donnees' => 'array',
        'resultat' => 'array',
        'traitee_le' => 'datetime',
    ];

    /** Forme envoyée à l'interface. */
    public function versInterface(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'statut' => $this->statut,
            'donnees' => $this->donnees,
            'resultat' => $this->resultat,
        ];
    }
}
