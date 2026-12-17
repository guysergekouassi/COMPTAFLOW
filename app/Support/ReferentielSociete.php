<?php

namespace App\Support;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Règles de validation « cet élément du référentiel appartient bien à la
 * société consultée ».
 *
 * `exists:plan_comptables,id` acceptait le compte d'une AUTRE société : il
 * suffisait d'en connaître l'identifiant pour l'imputer dans ses écritures ou
 * dans celles d'un modèle. Ces règles ajoutent le filtre par société.
 */
class ReferentielSociete
{
    public static function compte(?int $companyId): Exists
    {
        return Rule::exists('plan_comptables', 'id')->where('company_id', $companyId);
    }

    public static function tiers(?int $companyId): Exists
    {
        return Rule::exists('plan_tiers', 'id')->where('company_id', $companyId);
    }

    public static function journal(?int $companyId): Exists
    {
        return Rule::exists('code_journals', 'id')->where('company_id', $companyId);
    }

    public static function posteTresorerie(?int $companyId): Exists
    {
        return Rule::exists('compte_tresoreries', 'id')->where('company_id', $companyId);
    }

    /** Société consultée : celle de la session, sinon celle du compte. */
    public static function courante(): ?int
    {
        $user = auth()->user();
        $id = session('current_company_id', $user?->company_id);

        return $id ? (int) $id : null;
    }
}
