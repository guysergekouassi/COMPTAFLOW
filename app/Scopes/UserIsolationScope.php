<?php

namespace App\Scopes;

use App\Services\Rattachements;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Ce qu'une personne voit des écritures et des états.
 *
 * Une comptabilité se tient à plusieurs : la personne à qui l'on confie un
 * dossier doit y retrouver tout ce que les autres y ont passé. La frontière
 * n'est donc plus la personne qui a saisi, mais le dossier : on voit les
 * écritures, journaux, balances et grands livres des comptabilités auxquelles
 * on est rattaché (créées, confiées, ou portées par le cabinet qu'on gère).
 */
class UserIsolationScope implements Scope
{
    /** @var array<int, array<int, int>> dossiers accessibles, par personne, le temps d'une requête */
    private static array $dossiers = [];

    public function apply(Builder $builder, Model $model)
    {
        if (!Auth::check()) {
            return;
        }

        $user = Auth::user();

        if ($user->isSuperAdmin() || $user->isAdmin()) {
            return;
        }

        $table = $model->getTable();

        // 1. Les données d'un dossier sont celles de tous ceux qui le tiennent.
        //    Les modèles de configuration (exercices, journaux, plans) sont
        //    déjà filtrés par le dossier ouvert : on n'y ajoute rien.
        $isSharedModel = ($model instanceof \App\Models\ExerciceComptable) ||
                         ($model instanceof \App\Models\JournalSaisi) ||
                         ($model instanceof \App\Models\CodeJournal) ||
                         ($model instanceof \App\Models\tresoreries\Tresoreries) ||
                         ($model instanceof \App\Models\PlanComptable) ||
                         ($model instanceof \App\Models\PlanTiers);

        if (!$isSharedModel && $this->aLaColonne($model, 'user_id')) {
            if ($this->aLaColonne($model, 'company_id')) {
                $dossiers = $this->dossiersDe($user);
                $builder->where(function ($q) use ($table, $dossiers, $user) {
                    $q->whereIn($table . '.company_id', $dossiers ?: [0])
                      // Ce qu'on a saisi soi-même reste visible, même hors dossier.
                      ->orWhere($table . '.user_id', $user->id);
                });
            } else {
                $builder->where($table . '.user_id', $user->id);
            }
        }

        // 2. Les exercices clôturés : visibles de qui gère le dossier (accès
        //    total), cachés aux seuls collaborateurs à accès limité.
        if ($model instanceof \App\Models\ExerciceComptable && !$user->gereLaComptabiliteCourante()) {
            $builder->where($table . '.cloturer', 0);
        }
    }

    /** Vide le cache (tests, changement d'affectation dans la même requête). */
    public static function oublier(): void
    {
        self::$dossiers = [];
    }

    /** @return array<int, int> */
    private function dossiersDe($user): array
    {
        return self::$dossiers[$user->id] ??= Rattachements::comptabilitesDe($user);
    }

    private function aLaColonne(Model $model, string $colonne): bool
    {
        // Schema::hasColumn serait coûteux à chaque requête : dans ce projet,
        // les colonnes utiles figurent toujours dans $fillable.
        return in_array($colonne, $model->getFillable(), true);
    }
}
