<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Un modèle d'IA utilisable : fournisseur + identifiant du modèle + clé API
 * (chiffrée en base). « is_active » signifie « disponible » : seuls les modèles
 * disponibles peuvent être attribués à une entreprise.
 */
class AiProviderCredential extends Model
{
    protected $fillable = [
        'provider', 'model', 'libelle', 'nom_cle', 'api_key', 'prix_entree', 'prix_sortie',
        'is_active', 'notes', 'updated_by',
    ];
    protected $hidden = ['api_key'];
    protected $casts = [
        'api_key' => 'encrypted',
        'is_active' => 'boolean',
        'prix_entree' => 'float',
        'prix_sortie' => 'float',
    ];

    /** Libellé lisible affiché aux utilisateurs (pied du chat, listes). */
    public function libelleAffiche(): string
    {
        return trim((string) $this->libelle) !== '' ? trim($this->libelle) : trim($this->provider.' · '.$this->model);
    }

    public function entreprises()
    {
        return $this->hasMany(IaEntreprise::class, 'ai_provider_credential_id');
    }
}
