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
        // Appel d'une application par les routes d'intégration (RH Flow,
        // SellFlow, Gestion de sites…) : pas d'utilisateur connecté. Sans ce cas,
        // ses écritures n'apparaissaient pas dans l'audit. L'acteur tracé est
        // l'application vérifiée par `integration.auth`, jamais un humain —
        // même quand le déversement passe par l'import au nom de l'administrateur.
        $application = \App\Support\ActeurApplication::courant();

        if ($application) {
            AuditLog::create([
                'user_id' => null,
                'company_id' => $application->companyId,
                'action' => $action,
                'model_type' => get_class($this),
                'model_id' => $this->id,
                'description' => $description,
                'payload' => array_merge(is_array($payload) ? $payload : [], ['acteur' => $application->pourLeJournal()
                    // Compte sous lequel l'import interne a tourné, pour mémoire.
                    + (Auth::check() ? ['compte_technique_id' => Auth::id()] : [])]),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
            return;
        }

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
