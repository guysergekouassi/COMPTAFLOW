<?php

namespace App\Services\Import;

use App\Models\AuditLog;
use App\Models\EcritureComptable;
use App\Models\ImportStaging;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Retire les écritures créées par un ou plusieurs imports validés, et leurs
 * ventilations, sans toucher à ce qui existait avant (les reports à nouveau
 * notamment).
 *
 * Les imports validés depuis le 08/12/2026 marquent leurs écritures de leur
 * n° (colonne import_staging_id) : on les retrouve exactement. Les plus
 * anciens se retrouvent par ce qu'ils fixent : l'entreprise, l'exercice et
 * l'heure d'enregistrement, entre la création de l'import et sa validation.
 * Deux imports validés en même temps se mêlent alors : on les annule ensemble.
 *
 * Garde-fou : le nombre trouvé doit être exactement celui que les imports
 * ont déclaré avoir créé. Sinon rien n'est retiré.
 */
class AnnulationImport
{
    /** Les types d'import qui ne créent pas d'écritures. */
    public const SANS_ECRITURES = ['initial', 'tiers', 'journals'];

    /**
     * Ce que l'annulation retirerait, et si elle est possible.
     *
     * @param  Collection<int, ImportStaging>  $imports
     */
    public static function apercu(Collection $imports): array
    {
        $apercu = [
            'imports' => $imports->pluck('id')->all(),
            'annonce' => (int) $imports->sum(fn ($i) => self::annonce($i)),
            'trouvees' => 0,
            'ventilations' => 0,
            'journaux' => [],
            'possible' => false,
            'motif' => null,
            'avec' => [],
        ];

        if ($imports->isEmpty()) {
            $apercu['motif'] = 'Aucun import choisi.';

            return $apercu;
        }
        if ($imports->pluck('company_id')->unique()->count() > 1) {
            $apercu['motif'] = 'Les imports choisis appartiennent à plusieurs entreprises.';

            return $apercu;
        }
        foreach ($imports as $import) {
            if ($import->status !== 'committed') {
                $apercu['motif'] = "L'import n° {$import->id} n'est pas validé (statut : {$import->status}).";

                return $apercu;
            }
            if (in_array($import->type, self::SANS_ECRITURES, true)) {
                $apercu['motif'] = "L'import n° {$import->id} ne crée pas d'écritures.";

                return $apercu;
            }
        }

        if ($motif = self::empechementSage($imports)) {
            $apercu['avec'] = $motif[1];
            $apercu['motif'] = $motif[0];

            return $apercu;
        }

        $requete = self::requete($imports);
        $ids = (clone $requete)->pluck('ecriture_comptables.id');
        $apercu['trouvees'] = $ids->count();
        $apercu['ventilations'] = $ids->chunk(1000)
            ->sum(fn ($lot) => DB::table('ventilations_analytiques')->whereIn('ecriture_id', $lot)->count());
        $apercu['journaux'] = (clone $requete)
            ->join('code_journals', 'code_journals.id', '=', 'ecriture_comptables.code_journal_id')
            ->groupBy('code_journals.code_journal')
            ->selectRaw('code_journals.code_journal as journal, count(*) as ecritures, sum(ecriture_comptables.debit) as debit, sum(ecriture_comptables.credit) as credit')
            ->orderBy('journal')->get()
            ->map(fn ($l) => ['journal' => $l->journal, 'ecritures' => (int) $l->ecritures, 'debit' => (float) $l->debit, 'credit' => (float) $l->credit])
            ->all();

        if ($apercu['trouvees'] !== $apercu['annonce']) {
            $apercu['avec'] = self::validesEnMemeTemps($imports);
            $apercu['motif'] = sprintf(
                'Les imports choisis ont créé %d écriture(s), on en retrouve %d : rien n\'est retiré, par prudence.',
                $apercu['annonce'],
                $apercu['trouvees']
            ) . ($apercu['avec']
                ? ' Ils ont été validés en même temps que l\'import n° ' . implode(', ', $apercu['avec']) . ' : cochez-les ensemble.'
                : '');

            return $apercu;
        }

        $apercu['possible'] = $apercu['trouvees'] > 0;
        if (!$apercu['possible']) {
            $apercu['motif'] = 'Aucune écriture à retirer.';
        }

        return $apercu;
    }

    /**
     * Retire les écritures et leurs ventilations, et marque les imports « annule ».
     *
     * @param  Collection<int, ImportStaging>  $imports
     * @return array l'aperçu, avec 'retirees'
     */
    public static function annuler(Collection $imports, ?int $auteurId = null): array
    {
        $apercu = self::apercu($imports);
        if (!$apercu['possible']) {
            throw new \RuntimeException($apercu['motif'] ?? 'Annulation impossible.');
        }

        $ids = self::requete($imports)->pluck('ecriture_comptables.id');

        DB::transaction(function () use ($ids, $imports, $auteurId, $apercu) {
            foreach ($ids->chunk(1000) as $lot) {
                DB::table('ventilations_analytiques')->whereIn('ecriture_id', $lot)->delete();
                EcritureComptable::withoutGlobalScopes()->whereIn('id', $lot)->delete();
            }

            $quand = now()->format('d/m/Y H:i');
            foreach ($imports as $import) {
                $import->update([
                    'status' => 'annule',
                    'error_log' => trim(($import->error_log ?? '') . "\nAnnulé le {$quand} : " . self::annonce($import) . ' écritures retirées.'),
                    'metadata' => array_merge($import->metadata ?? [], [
                        'annulation' => ['le' => now()->toDateTimeString(), 'par' => $auteurId, 'avec' => $apercu['imports']],
                    ]),
                ]);
            }

            AuditLog::create([
                'user_id' => $auteurId,
                'company_id' => $imports->first()->company_id,
                'action' => 'ANNULATION_IMPORT',
                'model_type' => ImportStaging::class,
                'model_id' => $imports->count() === 1 ? $imports->first()->id : null,
                'description' => sprintf(
                    'Annulation de l\'import n° %s : %d écriture(s) et %d ventilation(s) retirée(s).',
                    implode(', ', $apercu['imports']),
                    $ids->count(),
                    $apercu['ventilations']
                ),
                'payload' => ['imports' => $apercu['imports'], 'journaux' => $apercu['journaux']],
            ]);
        });

        return $apercu + ['retirees' => $ids->count()];
    }

    /**
     * Un dossier Sage redéposé complète et modifie ce qu'un dépôt précédent a
     * créé : retirer l'un sans l'autre laisserait des pièces déséquilibrées.
     * Les dépôts s'annulent donc du dernier au premier, ou ensemble.
     *
     * @return array{0: string, 1: int[]}|null
     */
    private static function empechementSage(Collection $imports): ?array
    {
        $sage = $imports->where('type', Sage\ImportDossierSage::TYPE);
        if ($sage->isEmpty()) {
            return null;
        }
        $depots = ImportStaging::where('company_id', $imports->first()->company_id)
            ->where('type', Sage\ImportDossierSage::TYPE)->where('status', 'committed')
            ->orderBy('id')->get(['id', 'metadata']);
        $suivants = $depots->where('id', '>', $sage->min('id'))->whereNotIn('id', $sage->pluck('id'))->pluck('id')->values()->all();
        if ($suivants) {
            return ['Ce dossier Sage a été déposé de nouveau après cet import (n° ' . implode(', ', $suivants) . ') : cochez aussi ces imports pour les annuler ensemble.', $suivants];
        }
        $premier = $sage->sortBy('id')->first();
        $touchees = (int) data_get($premier->metadata, 'sage.compte.modifiees', 0) + (int) data_get($premier->metadata, 'sage.retirees', 0);
        $precedents = $depots->where('id', '<', $premier->id)->pluck('id')->values()->all();
        if ($touchees && $precedents) {
            return ["L'import n° {$premier->id} a aussi modifié ou retiré {$touchees} écriture(s) d'un dépôt précédent : cochez aussi l'import n° " . end($precedents) . ' pour les annuler ensemble.', [end($precedents)]];
        }

        return null;
    }

    /** Écritures déclarées créées par l'import. */
    public static function annonce(ImportStaging $import): int
    {
        return (int) data_get($import->metadata, 'commit_report.processed_g', 0);
    }

    /** Les écritures des imports : par leur n° d'import, sinon par leur heure d'enregistrement. */
    private static function requete(Collection $imports): Builder
    {
        $marquees = self::marquees($imports);

        return EcritureComptable::withoutGlobalScopes()
            ->where('ecriture_comptables.company_id', $imports->first()->company_id)
            ->where(function (Builder $q) use ($imports, $marquees) {
                if ($marquees) {
                    $q->orWhereIn('ecriture_comptables.import_staging_id', $marquees);
                }
                foreach ($imports as $import) {
                    if (in_array($import->id, $marquees, true)) {
                        continue;
                    }
                    [$debut, $fin] = self::fenetre($import);
                    $q->orWhere(function (Builder $w) use ($import, $debut, $fin) {
                        $w->whereBetween('ecriture_comptables.created_at', [$debut, $fin]);
                        if ($import->exercice_id) {
                            $w->where('ecriture_comptables.exercices_comptables_id', $import->exercice_id);
                        }
                        if (self::colonneImport()) {
                            // Une écriture marquée appartient à son import, pas à celui-ci.
                            $w->whereNull('ecriture_comptables.import_staging_id');
                        }
                    });
                }
            });
    }

    /** @return int[] les imports dont les écritures portent le n° */
    private static function marquees(Collection $imports): array
    {
        if (!self::colonneImport()) {
            return [];
        }

        return EcritureComptable::withoutGlobalScopes()
            ->whereIn('import_staging_id', $imports->pluck('id'))
            ->distinct()->pluck('import_staging_id')
            ->map(fn ($id) => (int) $id)->all();
    }

    /** L'import écrit ses écritures pendant sa validation, après sa création. */
    private static function fenetre(ImportStaging $import): array
    {
        return [
            Carbon::parse($import->created_at)->subMinute(),
            Carbon::parse($import->updated_at)->addMinutes(2),
        ];
    }

    /**
     * Les autres imports validés de l'entreprise dont la validation recoupe
     * celle des imports choisis : leurs écritures ne se distinguent pas.
     *
     * @return int[]
     */
    public static function validesEnMemeTemps(Collection $imports): array
    {
        $marquees = self::marquees($imports);
        $autres = ImportStaging::where('company_id', $imports->first()->company_id)
            ->where('status', 'committed')
            ->whereNotIn('type', self::SANS_ECRITURES)
            ->whereNotIn('id', $imports->pluck('id'))
            ->get();

        $recoupent = [];
        foreach ($imports as $import) {
            if (in_array($import->id, $marquees, true)) {
                continue;
            }
            [$debut, $fin] = self::fenetre($import);
            foreach ($autres as $autre) {
                [$d, $f] = self::fenetre($autre);
                if ($d <= $fin && $f >= $debut) {
                    $recoupent[$autre->id] = $autre->id;
                }
            }
        }
        sort($recoupent);

        return array_values($recoupent);
    }

    private static function colonneImport(): bool
    {
        static $existe = null;

        return $existe ??= Schema::hasColumn('ecriture_comptables', 'import_staging_id');
    }
}
