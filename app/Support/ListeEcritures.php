<?php

namespace App\Support;

use App\Models\CodeJournal;
use App\Models\ExerciceComptable;
use App\Models\PlanTiers;
use Illuminate\Database\Eloquent\Builder;

/**
 * Règles communes à la liste des écritures et aux hubs (journaux, tiers).
 *
 * Les hubs affichent des compteurs et renvoient vers la liste. Tant que
 * chacun recalculait de son côté l'exercice, les écritures visibles ou la
 * catégorie d'un tiers, un compteur pouvait annoncer « 40 actives » et la
 * liste n'en montrer aucune. Tout passe désormais par ici.
 */
class ListeEcritures
{
    /** Catégories de tiers par racine de compte (SYSCOHADA, classe 4). */
    public const CATEGORIES_PAR_RACINE = [
        '40' => 'FOURNISSEURS',
        '41' => 'CLIENTS',
        '42' => 'PERSONNEL',
        '43' => 'ORGANISMES SOCIAUX',
        '44' => 'ÉTAT & IMPÔTS',
        '45' => 'ASSOCIÉS',
        '46' => 'DÉBITEURS & CRÉDITEURS DIVERS',
        '47' => 'COMPTES TRANSITOIRES',
        '48' => 'DETTES SUR IMMO',
        '49' => 'DÉPRÉCIATION',
    ];

    /** Libellé du groupe des journaux sans type. */
    public const JOURNAUX_SANS_TYPE = 'Autres';

    /**
     * Exercice de travail : celui choisi en session (s'il appartient bien à
     * la société), sinon l'exercice actif, sinon le dernier non clôturé.
     */
    public static function exerciceCourant($companyId): ?ExerciceComptable
    {
        $id = session('current_exercice_id');
        if ($id) {
            $exercice = ExerciceComptable::where('id', $id)->where('company_id', $companyId)->first();
            if ($exercice) {
                return $exercice;
            }
        }

        return ExerciceComptable::where('company_id', $companyId)->where('is_active', 1)->first()
            ?? ExerciceComptable::where('company_id', $companyId)->where('cloturer', 0)->orderBy('date_debut', 'desc')->first();
    }

    /**
     * Écritures que l'utilisateur voit dans la liste : tout ce qui est
     * validé, plus ses propres écritures encore en attente.
     */
    public static function visibles(Builder $query, $user, string $table = 'ecriture_comptables'): Builder
    {
        return $query->where(function ($q) use ($user, $table) {
            $q->where($table . '.statut', 'approved')
                ->orWhere($table . '.user_id', $user->id);
        });
    }

    /** Catégorie d'un tiers telle que le hub l'affiche. */
    public static function categorieTiers(PlanTiers $tiers): string
    {
        $racine = substr((string) $tiers->numero_de_tiers, 0, 2);
        if (isset(self::CATEGORIES_PAR_RACINE[$racine])) {
            return self::CATEGORIES_PAR_RACINE[$racine];
        }
        if (!empty($tiers->type_de_tiers)) {
            return mb_strtoupper(trim($tiers->type_de_tiers));
        }

        return 'DIVERS';
    }

    /** Identifiants des tiers de la société rangés dans une catégorie du hub. */
    public static function tiersDeLaCategorie($companyId, string $categorie): array
    {
        $categorie = mb_strtoupper(trim($categorie));

        return PlanTiers::where('company_id', $companyId)
            ->get(['id', 'numero_de_tiers', 'type_de_tiers'])
            ->filter(fn ($t) => self::categorieTiers($t) === $categorie)
            ->pluck('id')
            ->all();
    }

    /** Groupe d'un journal tel que le hub l'affiche. */
    public static function groupeJournal(CodeJournal $journal): string
    {
        return !empty(trim((string) $journal->type)) ? trim($journal->type) : self::JOURNAUX_SANS_TYPE;
    }

    /** Identifiants des journaux de la société rangés dans un groupe du hub. */
    public static function journauxDuGroupe($companyId, string $groupe): array
    {
        $groupe = trim($groupe);

        return CodeJournal::where('company_id', $companyId)
            ->get(['id', 'type'])
            ->filter(fn ($j) => strcasecmp(self::groupeJournal($j), $groupe) === 0)
            ->pluck('id')
            ->all();
    }
}
