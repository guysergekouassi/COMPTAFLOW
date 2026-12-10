<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

trait LogsActivity
{
    public static function bootLogsActivity()
    {
        // Le contenu créé est gardé dans le journal : « qui a créé quoi » se lit
        // sans aller chercher l'objet, même s'il a changé depuis.
        static::created(function ($model) {
            $cree = $model->attributesToArray();
            unset($cree['password'], $cree['remember_token']);
            $model->logActivity('CREATE', 'Création de ' . \App\Models\ArchivedRecord::libelle($model), ['cree' => $cree]);
        });

        static::updated(function ($model) {
            $changes = $model->getChanges();
            // Les changements purement techniques (horodatage, présence en
            // ligne, jeton de session) ne sont pas des actions de l'utilisateur.
            unset($changes['updated_at'], $changes['is_online'], $changes['remember_token']);
            if (empty($changes)) return;

            $model->logActivity('UPDATE', 'Modification de ' . \App\Models\ArchivedRecord::libelle($model), [
                'old' => array_intersect_key($model->getOriginal(), $changes),
                'new' => $changes
            ]);
        });

        // Une suppression partie d'un modèle déjà chargé archive toute seule :
        // le constructeur tracé doit la laisser passer sans la rejouer.
        static::deleting(function () {
            \App\Services\SuppressionTracee::entrer();
        });

        static::deleted(function ($model) {
            \App\Services\SuppressionTracee::sortir();

            // Archive : le contenu supprime est conserve 30 jours avant purge.
            // Un lot en cours (voir ArchivedRecord::nouveauLot) regroupe les lignes.
            try {
                \App\Models\ArchivedRecord::archiver(
                    $model,
                    app()->bound('archive.batch_id') ? app('archive.batch_id') : null,
                    app()->bound('archive.batch_size') ? app('archive.batch_size') : null
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Archivage impossible : ' . $e->getMessage());
            }

            $model->logActivity(
                'DELETE',
                'Suppression de ' . \App\Models\ArchivedRecord::libelle($model),
                ['supprime' => $model->attributesToArray()]
            );
        });
    }

    /**
     * Toutes les requêtes de ces modèles passent par un constructeur qui
     * refuse de supprimer sans archiver (voir ConstructeurTracant).
     */
    public function newEloquentBuilder($query)
    {
        return new \App\Database\Eloquent\ConstructeurTracant($query);
    }

    public function logActivity($action, $description = null, $payload = null)
    {
        if (!Auth::check()) return;

        AuditLog::create([
            'user_id' => Auth::id(),
            'company_id' => session('current_company_id') ?? Auth::user()->company_id,
            'action' => $action,
            'model_type' => get_class($this),
            'model_id' => $this->id,
            'description' => $description,
            'payload' => $payload,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
