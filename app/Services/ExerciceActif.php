<?php

namespace App\Services;

use App\Models\Cabinet;
use App\Models\Company;
use App\Models\ExerciceComptable;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Support\SchemaDisponible;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * L'exercice actif d'une personne dans une entreprise : la seule réponse à la
 * question « sur quelle année travaille-t-on ? ».
 *
 * Avant, deux notions se contredisaient : l'année choisie dans la barre
 * latérale (gardée dans la session) et l'exercice marqué « Activé » (colonne
 * is_active, une seule valeur pour toute l'entreprise). On basculait sur une
 * année sans qu'elle soit activée, et il fallait repasser par la page des
 * exercices.
 *
 * Désormais, basculer sur une année ou la créer l'ACTIVE, pour la personne qui
 * le fait. Son choix est gardé (table exercices_actifs) et retrouvé à la
 * connexion suivante. Il ne déplace pas ses collègues : à plusieurs sur un
 * dossier, l'un peut terminer 2026 pendant que l'autre ouvre 2027.
 *
 * is_active reste l'exercice par défaut de l'entreprise, celui des personnes
 * qui n'ont encore rien choisi.
 */
class ExerciceActif
{
    private const TABLE = 'exercices_actifs';
    private const SESSION = 'current_exercice_id';

    /**
     * L'exercice actif de la personne : son choix, sinon celui de l'entreprise.
     *
     * $autreDossier : pour lister plusieurs entreprises (Mon espace), hors de
     * celle qui est ouverte ; l'appelant a déjà vérifié l'accès.
     */
    public static function pour(int|string|null $companyId, ?User $user = null, bool $autreDossier = false): ?ExerciceComptable
    {
        return self::choisi($companyId, $user, $autreDossier) ?? self::parDefaut($companyId, $autreDossier);
    }

    /**
     * L'exercice que la personne a elle-même activé (session en cours, sinon
     * dernier choix enregistré) ; null si elle n'a rien choisi.
     */
    public static function choisi(int|string|null $companyId, ?User $user = null, bool $autreDossier = false): ?ExerciceComptable
    {
        if (!$companyId) {
            return null;
        }

        $id = session(self::SESSION);
        if ($id && ($exercice = self::exercices($companyId, $autreDossier)->whereKey($id)->first())) {
            return $exercice;
        }

        $user ??= Auth::user();
        if (!$user || !SchemaDisponible::table(self::TABLE)) {
            return null;
        }

        $id = DB::table(self::TABLE)->where('user_id', $user->id)->where('company_id', $companyId)->value('exercice_id');

        return $id ? self::exercices($companyId, $autreDossier)->whereKey($id)->first() : null;
    }

    /** L'exercice de l'entreprise : celui par défaut, sinon le dernier ouvert, sinon le dernier. */
    public static function parDefaut(int|string|null $companyId, bool $autreDossier = false): ?ExerciceComptable
    {
        if (!$companyId) {
            return null;
        }

        return self::exercices($companyId, $autreDossier)->where('is_active', 1)->first()
            ?? self::exercices($companyId, $autreDossier)->where('cloturer', 0)->orderByDesc('date_debut')->first()
            ?? self::exercices($companyId, $autreDossier)->orderByDesc('date_debut')->first();
    }

    /**
     * Active l'exercice pour la personne connectée, tout de suite et pour ses
     * prochaines connexions. Un exercice clôturé peut être activé : il se
     * consulte, il n'est pas rouvert.
     */
    public static function activer(ExerciceComptable $exercice): void
    {
        $user = Auth::user();

        if ($user && (int) session('current_company_id', $user->company_id) === (int) $exercice->company_id) {
            session([self::SESSION => $exercice->id, 'exercice_actif_id' => $exercice->id]);
        }

        // Un super admin connecté « en tant que » un client ne change pas
        // l'année de ce client : son choix s'arrête à sa propre session.
        if (!$user || session()->has('original_super_admin_id') || !SchemaDisponible::table(self::TABLE)) {
            return;
        }

        DB::table(self::TABLE)->upsert([[
            'user_id' => $user->id,
            'company_id' => $exercice->company_id,
            'exercice_id' => $exercice->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]], ['user_id', 'company_id'], ['exercice_id', 'updated_at']);

        // Seule sur le dossier : son année est aussi celle de l'entreprise
        // (application mobile, rapports et futurs collègues la suivent).
        if (!$exercice->cloturer && self::seuleSurLeDossier($user, $exercice->company_id)) {
            self::definirParDefaut($exercice);
        }
    }

    /** Personne d'autre ne tient ce dossier (équipe, gérant du cabinet, société mère). */
    public static function seuleSurLeDossier(User $user, int|string $companyId): bool
    {
        $company = Company::find($companyId);
        if (!$company) {
            return false;
        }

        $autres = Rattachements::personnesDe($company)->pluck('id');
        if ($company->cabinet_id) {
            $autres = $autres->merge(Cabinet::where('id', $company->cabinet_id)->pluck('user_id'));
        }
        if ($company->parent_company_id && (int) $company->parent_company_id !== (int) $company->id) {
            $autres = $autres->merge(User::where('company_id', $company->parent_company_id)->pluck('id'));
        }

        return $autres->filter()->reject(fn ($id) => (int) $id === (int) $user->id)->isEmpty();
    }

    /**
     * Pour l'application mobile, qui n'a pas de choix d'année : l'année activée
     * sur le site si l'on peut y saisir, sinon celle de l'entreprise.
     */
    public static function pourLeMobile(int|string|null $companyId, ?User $user = null): ?ExerciceComptable
    {
        $choisi = self::choisi($companyId, $user);

        return $choisi && !$choisi->cloturer ? $choisi : self::parDefaut($companyId);
    }

    /** Oublie le choix de la personne connectée : elle suit de nouveau l'exercice de l'entreprise. */
    public static function oublierLeChoix(int|string $companyId): void
    {
        session()->forget([self::SESSION, 'exercice_actif_id']);

        if (Auth::check() && !session()->has('original_super_admin_id') && SchemaDisponible::table(self::TABLE)) {
            DB::table(self::TABLE)->where('user_id', Auth::id())->where('company_id', $companyId)->delete();
        }
    }

    /** Fait de cet exercice celui de l'entreprise (personnes sans choix, nouveaux arrivants). */
    public static function definirParDefaut(ExerciceComptable $exercice): void
    {
        ExerciceComptable::withoutGlobalScopes()
            ->where('company_id', $exercice->company_id)
            ->where('id', '!=', $exercice->id)
            ->where('is_active', 1)
            ->update(['is_active' => false]);

        if (!$exercice->is_active) {
            $exercice->is_active = true;
            $exercice->save();
        }
    }

    /**
     * L'entreprise a-t-elle un exercice par défaut encore ouvert ? Sinon, on
     * prend celui qui couvre la date du jour, à défaut le dernier ouvert.
     */
    public static function garantirParDefaut(int|string $companyId): void
    {
        $ouverts = fn () => ExerciceComptable::withoutGlobalScopes()->where('company_id', $companyId)->where('cloturer', 0);

        if ($ouverts()->where('is_active', 1)->exists()) {
            return;
        }

        $jour = now()->toDateString();
        $exercice = $ouverts()->whereDate('date_debut', '<=', $jour)->whereDate('date_fin', '>=', $jour)->first()
            ?? $ouverts()->orderByDesc('date_debut')->first();

        if ($exercice) {
            self::definirParDefaut($exercice);
        }
    }

    /**
     * Après une clôture : l'exercice suivant prend la place de celui qui vient
     * d'être clôturé, pour l'entreprise et pour les personnes qui y travaillaient.
     */
    public static function apresCloture(ExerciceComptable $cloture, ExerciceComptable $suivant): void
    {
        $parDefautOuvert = ExerciceComptable::withoutGlobalScopes()
            ->where('company_id', $cloture->company_id)
            ->where('cloturer', 0)->where('is_active', 1)->exists();

        if (!$parDefautOuvert) {
            self::definirParDefaut($suivant);
        }

        if (SchemaDisponible::table(self::TABLE)) {
            DB::table(self::TABLE)
                ->where('company_id', $cloture->company_id)
                ->where('exercice_id', $cloture->id)
                ->update(['exercice_id' => $suivant->id, 'updated_at' => now()]);
        }

        self::activer($suivant);
    }

    /** Les exercices de l'entreprise que la personne peut voir (les clôturés sont cachés aux accès limités). */
    private static function exercices(int|string $companyId, bool $autreDossier)
    {
        return ExerciceComptable::query()
            ->when($autreDossier, fn ($q) => $q->withoutGlobalScope(TenantScope::class))
            ->where('company_id', $companyId);
    }
}
