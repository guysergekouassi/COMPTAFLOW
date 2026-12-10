<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Réglage IA unique de la plateforme (une seule ligne) : consignes globales
 * ajoutées aux consignes par défaut du code pour toutes les entreprises.
 */
class AiScanSetting extends Model
{
    protected $fillable = ['quotas_enabled', 'limits', 'instructions_globales', 'updated_by'];

    protected $casts = [
        'quotas_enabled' => 'boolean',
        'limits' => 'array',
    ];

    public static function courant(): self
    {
        return static::query()->orderBy('id')->first() ?? new static(['quotas_enabled' => false, 'limits' => []]);
    }
}
