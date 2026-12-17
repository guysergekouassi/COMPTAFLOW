<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Lien entre une entreprise et l'IA : activation, modèle attribué, quota
 * mensuel et consignes propres. Sans ligne (ou actif = false) : pas d'IA.
 */
class IaEntreprise extends Model
{
    protected $table = 'ia_entreprises';

    public const QUOTA_TYPES = [
        'scans' => 'Nombre de scans',
        'tokens' => 'Jetons (tokens)',
        'montant' => 'Montant (FCFA)',
    ];

    protected $fillable = [
        'company_id', 'actif', 'ai_provider_credential_id', 'quota_type', 'quota_mensuel', 'instructions', 'updated_by',
    ];

    protected $casts = [
        'actif' => 'boolean',
        'quota_mensuel' => 'float',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function credential()
    {
        return $this->belongsTo(AiProviderCredential::class, 'ai_provider_credential_id');
    }
}
