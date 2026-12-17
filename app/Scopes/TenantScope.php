<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class TenantScope implements Scope
{
    /**
     * Appliquer le scope à une requête Eloquent donnée.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $builder
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return void
     */
    public function apply(Builder $builder, Model $model)
    {
        $companyId = $this->getTenantId();

        if ($companyId) {
            $builder->where($model->getTable() . '.company_id', $companyId);
            return;
        }

        // Aucune société en contexte. Jusqu'ici le filtre disparaissait alors
        // et la requête renvoyait les données de TOUTES les sociétés (compte
        // connecté sans société principale, appel API d'un cabinet...).
        // Désormais elle ne renvoie rien, sauf deux contextes prévus :
        //  - personne de connecté : console/artisan, files d'attente,
        //    intégrations serveur à serveur (clé par dossier) — l'appelant y
        //    fixe la société lui-même dans ses requêtes ;
        //  - le Super Admin hors bascule : sa console est faite pour tout voir.
        if (!Auth::check() || Auth::user()->isSuperAdmin()) {
            return;
        }

        $builder->whereRaw('1 = 0');
    }

    /**
     * Récupère l'ID de l'entreprise active.
     */
    protected function getTenantId()
    {
        // 1. Privilégier la session (changement de contexte)
        if (Session::has('current_company_id')) {
            return Session::get('current_company_id');
        }

        // 1 bis. API mobile : entreprise de l'en-tête X-Company-Id, vérifiée
        // par VerifierEntrepriseApi (pas de session sur l'API).
        if (app()->bound('request')
            && ($api = request()->attributes->get(\App\Http\Middleware\VerifierEntrepriseApi::ATTRIBUT))) {
            return $api;
        }

        // 2. Repli sur la compagnie de l'utilisateur connecté
        if (Auth::check()) {
            return Auth::user()->company_id;
        }

        return null;
    }
}
