<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\BelongsToTenant;

use App\Traits\LogsActivity;

class PlanComptable extends Model
{
    use HasFactory, BelongsToTenant, LogsActivity;
    protected $table = 'plan_comptables';
    protected $fillable = [
        'numero_de_compte',
        'intitule',
        'type_de_compte',
        'adding_strategy',
        'classe',
        'user_id',
        'company_id',
        'numero_original'
    ];

    public function scopeClasse5($query)
    {
        return $query->where('numero_de_compte', 'like', '5%');
    }
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id')
            // Auteur supprimé : la saisie reste, sans auteur (clé mise à nul).
            ->withDefault(['name' => 'Utilisateur supprimé', 'last_name' => '']);
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function analyticalRules()
    {
        return $this->hasMany(RegleVentilation::class, 'plan_comptable_id');
    }
}
