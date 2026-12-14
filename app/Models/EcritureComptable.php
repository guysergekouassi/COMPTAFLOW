<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\BelongsToTenant;
use App\Traits\BelongsToUser;
use App\Traits\LogsActivity;

class EcritureComptable extends Model
{
    use HasFactory, BelongsToTenant, BelongsToUser, LogsActivity;

    // Nom de la table (optionnel si la table s'appelle "ecriture_comptables" par convention)
    protected $table = 'ecriture_comptables';

    // Les champs qu'on peut remplir en masse (mass assignement)
    protected $fillable = [
        'date',
        'n_saisie',
        'n_saisie_user',
        'description_operation',
        'reference_piece',
        'plan_comptable_id',  // compte_general
        'plan_tiers_id',      // compte_tiers
        'plan_analytique',    // booléen ou tinyint (0/1)
        'code_journal_id',    // imputation
        'exercices_comptables_id',    // imputation
        'journaux_saisis_id',    // imputation
        'piece_justificatif', // chemin du fichier uploadé (nullable)
        'debit',
        'credit',
        'compte_tresorerie_id',
        'poste_tresorerie_id',
        'type_flux',
        'user_id',
        'company_id',
        'statut',
        // Report a nouveau. Absent de cette liste, il etait rejete en silence
        // a la cloture : les lignes de report naissaient a false. La tresorerie
        // d'ouverture du tableau des flux restait donc a zero, et les reports
        // comptaient comme de vrais encaissements de janvier.
        'is_ran',
        // Cle d'idempotence du deversement Selflow : SELFLOW-{entreprise}-{ecriture}.
        // Elle distingue un renvoi d'une ecriture nouvelle ; sans elle, rejouer
        // une synchronisation dupliquait tout et la balance doublait.
        'cle_selflow',
        // L'opération Selflow d'origine : toutes ses lignes partagent un seul
        // `n_saisie`. Voir la migration 2026_10_06_090000.
        'operation_selflow',
        // L'import qui a créé l'écriture (annulation d'un import, Gouvernance).
        'import_staging_id',
    ];

    // Si tu utilises des dates dans ce format et veux les cast automatiquement
    // protected $casts = [
    //     'date' => 'date',
    //     'plan_analytique' => 'boolean',
    //     'debit' => 'float',
    //     'credit' => 'float',
    // ];

    // Relations (exemples, à adapter selon tes modèles)
    public function planComptable()
    {
        return $this->belongsTo(PlanComptable::class, 'plan_comptable_id');
    }

    public function planTiers()
    {
        return $this->belongsTo(PlanTiers::class, 'plan_tiers_id');
    }

    public function codeJournal()
    {
        return $this->belongsTo(CodeJournal::class, 'code_journal_id');
    }

    public function JournauxSaisis()
    {
        return $this->belongsTo(JournalSaisi::class, 'journaux_saisis_id');
    }
    public function ExerciceComptable()
    {
        return $this->belongsTo(ExerciceComptable::class, 'exercices_comptables_id');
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

    public function compteTresorerie()
    {
        // Assurez-vous d'importer le modèle App\Models\CompteTresorerie si ce n'est pas déjà fait
        return $this->belongsTo(CompteTresorerie::class, 'compte_tresorerie_id');
    }

    public function posteTresorerie()
    {
        return $this->belongsTo(CompteTresorerie::class, 'poste_tresorerie_id');
    }

    public function immobilisation()
    {
        return $this->hasOne(Immobilisation::class, 'ecriture_id');
    }

    public function lettrage()
    {
        return $this->belongsTo(Lettrage::class, 'lettrage_id');
    }

    public function ventilations()
    {
        return $this->hasMany(VentilationAnalytique::class, 'ecriture_id');
    }
}
