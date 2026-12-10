<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Colonnes du relevé mémorisées pour un journal de banque d'une entreprise.
 */
class RapprochementMapping extends Model
{
    use BelongsToTenant;

    protected $table = 'rapprochement_mappings';

    protected $fillable = ['company_id', 'code_journal_id', 'mapping', 'created_by'];

    protected $casts = ['mapping' => 'array'];
}
