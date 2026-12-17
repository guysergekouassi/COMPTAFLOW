<?php

namespace App\Services\Hub;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Les règles de périmètre que partagent les indicateurs du Hub
 * (DashboardApiController) et ses rapports (HubRapportsController).
 *
 * Tout part d'un company_id explicite : pas de session, pas d'utilisateur, pas
 * de portée globale Eloquent. Les requêtes passent par DB::table et filtrent
 * elles-mêmes la société.
 *
 *  - Exercice : celui demandé, sinon le plus récent non clôturé, sinon le plus
 *    récent ; sans exercice, l'année civile.
 *  - Produits et charges : les écritures de l'exercice (exercices_comptables_id),
 *    report à nouveau exclu.
 *  - Comptes de bilan : du dernier report à nouveau à l'exercice. Sans report,
 *    on cumule les exercices précédents et on le dit.
 *  - Écritures rejetées exclues ; celles en attente comptées.
 */
class PerimetreComptable
{
    /** @var array<string, bool> */
    private array $colonnes = [];

    /**
     * L'exercice demandé ; à défaut le plus récent non clôturé, puis le plus récent.
     */
    public function resoudreExercice(int $companyId, $exerciceId, array &$avertissements): ?object
    {
        $exercices = fn () => DB::table('exercices_comptables')->where('company_id', $companyId);

        if ($exerciceId !== null && $exerciceId !== '') {
            $exercice = $exercices()->where('id', $exerciceId)->first();
            if ($exercice) {
                return $exercice;
            }
            $avertissements[] = "Exercice n°{$exerciceId} introuvable pour cette société : l'exercice en cours est affiché.";
        }

        $exercice = null;
        if ($this->aColonne('exercices_comptables', 'cloturer')) {
            $exercice = $exercices()->where('cloturer', 0)->orderBy('date_debut', 'desc')->first();
        }
        $exercice ??= $exercices()->orderBy('date_debut', 'desc')->first();

        if (!$exercice) {
            $avertissements[] = "Aucun exercice comptable : l'année civile en cours est utilisée.";
        }

        return $exercice;
    }

    /**
     * Les écritures de l'exercice, report à nouveau exclu.
     */
    public function surExercice(Builder $q, ?object $exercice, string $dateDebut, string $dateFin): Builder
    {
        if ($exercice) {
            $q->where('e.exercices_comptables_id', $exercice->id);
        } else {
            $q->whereBetween('e.date', [$dateDebut, $dateFin]);
        }

        if ($this->aColonne('ecriture_comptables', 'is_ran')) {
            $q->where(fn ($w) => $w->whereNull('e.is_ran')->orWhere('e.is_ran', false));
        }

        return $q;
    }

    /**
     * Le périmètre des comptes de bilan : du dernier report à nouveau à l'exercice.
     *
     * Un exercice ouvert par la clôture du précédent commence par un report à
     * nouveau : ses écritures suffisent. Sans report, les soldes d'ouverture
     * sont restés dans les exercices précédents, qu'il faut alors ajouter
     * jusqu'au dernier report (ou jusqu'au tout premier exercice).
     *
     * @return array{0: \Closure, 1: array<int, int>}  le filtre, et les exercices
     *         retenus (l'exercice lui-même en premier)
     */
    public function perimetreBilan(int $companyId, ?object $exercice, string $dateFin, array &$avertissements): array
    {
        if (!$exercice) {
            return [fn (Builder $q) => $q->where('e.date', '<=', $dateFin), []];
        }

        $precedents = DB::table('exercices_comptables')
            ->where('company_id', $companyId)
            ->where('id', '!=', $exercice->id)
            ->where('date_debut', '<', $exercice->date_debut)
            ->orderBy('date_debut', 'desc')
            ->get(['id', 'intitule']);

        $ids = [(int) $exercice->id];
        $suivreRan = $this->aColonne('ecriture_comptables', 'is_ran');

        if (!$suivreRan || !$this->aUnReport($companyId, (int) $exercice->id)) {
            foreach ($precedents as $precedent) {
                $ids[] = (int) $precedent->id;
                if ($suivreRan && $this->aUnReport($companyId, (int) $precedent->id)) {
                    break;
                }
            }
        }

        if (count($ids) > 1) {
            $ajoutes = array_slice($ids, 1);
            $lignes = $this->lignes($companyId)->whereIn('e.exercices_comptables_id', $ajoutes)->count();
            if ($lignes > 0) {
                $intitules = $precedents->whereIn('id', $ajoutes)->pluck('intitule')->filter()->implode(', ');
                $avertissements[] = "Pas de report à nouveau sur cet exercice : la trésorerie, les créances, les dettes, la TVA et la CNPS cumulent aussi "
                    . ($intitules !== '' ? $intitules : 'les exercices précédents')
                    . '. Clôturer l\'exercice précédent dans ComptaFlow fixe ces soldes.';
            } else {
                $ids = [(int) $exercice->id];
            }
        }

        return [fn (Builder $q) => $q->whereIn('e.exercices_comptables_id', $ids), $ids];
    }

    public function aUnReport(int $companyId, int $exerciceId): bool
    {
        return DB::table('ecriture_comptables')
            ->where('company_id', $companyId)
            ->where('exercices_comptables_id', $exerciceId)
            ->where('is_ran', true)
            ->exists();
    }

    /**
     * Les lignes d'écriture de la société (alias e, compte p), rejets exclus.
     */
    public function lignes(int $companyId): Builder
    {
        $q = DB::table('ecriture_comptables as e')
            ->join('plan_comptables as p', 'e.plan_comptable_id', '=', 'p.id')
            ->where('e.company_id', $companyId);

        if ($this->aColonne('ecriture_comptables', 'statut')) {
            $q->where(fn ($w) => $w->whereNull('e.statut')->orWhere('e.statut', '!=', 'rejected'));
        }

        return $q;
    }

    /**
     * Ajoute « le numéro de compte commence par l'un des préfixes ».
     */
    public function surComptes(Builder $q, array $prefixes, array $exclus = []): Builder
    {
        $q->where(function ($w) use ($prefixes) {
            foreach ($prefixes as $prefixe) {
                $w->orWhere('p.numero_de_compte', 'like', $prefixe . '%');
            }
        });

        foreach ($exclus as $exclu) {
            $q->where('p.numero_de_compte', 'not like', $exclu . '%');
        }

        return $q;
    }

    public function aColonne(string $table, string $colonne): bool
    {
        return $this->colonnes["$table.$colonne"] ??= Schema::hasColumn($table, $colonne);
    }

    /** « 2026-01-01 00:00:00 » ou « 2026-01-01 » → « 2026-01-01 ». */
    public static function jour($date): string
    {
        return substr((string) $date, 0, 10);
    }
}
