<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\BelongsToTenant;
use App\Models\User;
use App\Models\Company;
use App\Models\PlanComptable;
use App\Models\EcritureComptable;

use App\Traits\LogsActivity;

class PlanTiers extends Model
{
    use HasFactory, BelongsToTenant, LogsActivity;

    protected $table = 'plan_tiers';

    protected $fillable = [
        'numero_de_tiers',
        'compte_general',
        'intitule',
        'type_de_tiers',
        'user_id',
        'company_id',
        'numero_original',
        'ncc',
        'rccm',
        'compte_contribuable',
        'regime',
        'email',
        'telephone',
        'adresse'
    ];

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

    public function compte()
    {
        return $this->belongsTo(PlanComptable::class, 'compte_general');
    }

    public function ecritures()
    {
        return $this->hasMany(EcritureComptable::class, 'plan_tiers_id');
    }
}