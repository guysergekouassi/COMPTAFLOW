<?php

namespace App\Services\Analytique;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Les comptes généraux « en saisie analytique », comme dans Sage.
 *
 * Un compte l'est quand il porte le réglage, ou quand une règle de
 * ventilation existe pour lui. En saisie, choisir un tel compte ouvre la
 * ventilation, préremplie avec la règle. Rien n'est bloqué : tout autre
 * compte reste ventilable à la demande.
 */
class ComptesAnalytiques
{
    private static ?bool $colonne = null;

    public static function colonnePresente(): bool
    {
        return self::$colonne ??= Schema::hasColumn('plan_comptables', 'saisie_analytique');
    }

    /** Vrai pour les valeurs d'un export : Oui, O, 1, X, Vrai, Yes… */
    public static function estOui($valeur): bool
    {
        $v = mb_strtolower(trim((string) $valeur));
        return in_array($v, ['oui', 'o', '1', 'x', 'vrai', 'true', 'yes', 'y', 'analytique'], true);
    }

    /**
     * Pour chaque compte analytique de la société : la règle de ventilation
     * (section_id → pourcentage), vide quand il n'y en a pas.
     *
     * @return array<int, array<int, array{section_id:int, pourcentage:float}>>
     */
    public function pourSociete(int $companyId): array
    {
        $comptes = [];

        if (self::colonnePresente()) {
            foreach (DB::table('plan_comptables')->where('company_id', $companyId)
                ->where('saisie_analytique', true)->pluck('id') as $id) {
                $comptes[(int) $id] = [];
            }
        }

        foreach (DB::table('regles_ventilation')->where('company_id', $companyId)
            ->orderBy('id')->get(['plan_comptable_id', 'section_id', 'pourcentage_defaut']) as $r) {
            $comptes[(int) $r->plan_comptable_id][] = [
                'section_id'  => (int) $r->section_id,
                'pourcentage' => (float) $r->pourcentage_defaut,
            ];
        }

        return $comptes;
    }

    /** Marque des comptes « saisie analytique ». Renvoie le nombre de comptes changés. */
    public function marquer(int $companyId, array $planComptableIds): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $planComptableIds))));
        if (!self::colonnePresente() || !$ids) {
            return 0;
        }

        $n = 0;
        foreach (array_chunk($ids, 500) as $lot) {
            $n += DB::table('plan_comptables')->where('company_id', $companyId)
                ->whereIn('id', $lot)->where('saisie_analytique', false)
                ->update(['saisie_analytique' => true]);
        }
        return $n;
    }

    /**
     * Marque les comptes qui ont déjà été ventilés dans les écritures : dans
     * Sage, seul un compte en saisie analytique peut l'être.
     */
    public function deduireDesEcritures(int $companyId): int
    {
        $ids = DB::table('ventilations_analytiques as v')
            ->join('ecriture_comptables as e', 'e.id', '=', 'v.ecriture_id')
            ->where('e.company_id', $companyId)
            ->distinct()->pluck('e.plan_comptable_id')->all();

        return $this->marquer($companyId, $ids);
    }

    /**
     * Ce que les écritures disent de chaque compte ventilé : ses lignes, combien
     * portent une ventilation, et combien de fois chaque section a servi (la
     * plus fréquente d'abord). Un constat, jamais une répartition : d'une
     * écriture à l'autre, les parts changent.
     *
     * @return array<int, array{lignes:int, ventilees:int, sections:array<int,int>}>
     */
    public function usages(int $companyId): array
    {
        $base = fn () => DB::table('ventilations_analytiques as v')
            ->join('ecriture_comptables as e', 'e.id', '=', 'v.ecriture_id')
            ->where('e.company_id', $companyId);

        $usages = [];
        foreach ($base()->groupBy('e.plan_comptable_id')
            ->selectRaw('e.plan_comptable_id as compte, count(distinct v.ecriture_id) as n')->get() as $l) {
            $usages[(int) $l->compte] = ['lignes' => 0, 'ventilees' => (int) $l->n, 'sections' => []];
        }
        foreach ($base()->groupBy('e.plan_comptable_id', 'v.section_id')
            ->selectRaw('e.plan_comptable_id as compte, v.section_id as section, count(distinct v.ecriture_id) as n')
            ->orderByDesc('n')->orderBy('section')->get() as $l) {
            $usages[(int) $l->compte]['sections'][(int) $l->section] = (int) $l->n;
        }
        foreach (array_chunk(array_keys($usages), 500) as $lot) {
            foreach (DB::table('ecriture_comptables')->where('company_id', $companyId)->whereIn('plan_comptable_id', $lot)
                ->groupBy('plan_comptable_id')->selectRaw('plan_comptable_id as compte, count(*) as n')->get() as $l) {
                $usages[(int) $l->compte]['lignes'] = (int) $l->n;
            }
        }

        return $usages;
    }

    /**
     * Les comptes analytiques de la société, prêts à afficher : réglage du
     * compte, règle enregistrée ou écriture ventilée, au choix.
     *
     * @return array<int, array{id:int, numero:string, intitule:string, lignes:int, ventilees:int,
     *     sections:array<int, array{id:int, code:string, axe:string, lignes:int}>, regle:array<int, array{section:string, pourcentage:float}>}>
     */
    public function liste(int $companyId): array
    {
        $regles = $this->pourSociete($companyId);
        $usages = $this->usages($companyId);
        $sections = DB::table('sections_analytiques as s')->leftJoin('axes_analytiques as a', 'a.id', '=', 's.axe_id')
            ->where('s.company_id', $companyId)->get(['s.id', 's.code', 'a.libelle as axe'])->keyBy('id');
        $ids = array_unique(array_merge(array_keys($regles), array_keys($usages)));

        $liste = [];
        foreach (array_chunk($ids, 500) as $lot) {
            foreach (DB::table('plan_comptables')->where('company_id', $companyId)->whereIn('id', $lot)
                ->get(['id', 'numero_de_compte', 'intitule']) as $c) {
                $u = $usages[(int) $c->id] ?? ['lignes' => 0, 'ventilees' => 0, 'sections' => []];
                $liste[] = [
                    'id' => (int) $c->id, 'numero' => (string) $c->numero_de_compte, 'intitule' => (string) $c->intitule,
                    'lignes' => $u['lignes'], 'ventilees' => $u['ventilees'],
                    'sections' => array_map(fn ($id, $n) => [
                        'id' => $id, 'code' => (string) ($sections[$id]->code ?? '?'), 'axe' => (string) ($sections[$id]->axe ?? ''), 'lignes' => $n,
                    ], array_keys($u['sections']), $u['sections']),
                    'regle' => array_map(fn ($r) => [
                        'section' => (string) ($sections[$r['section_id']]->code ?? '?'), 'pourcentage' => $r['pourcentage'],
                    ], $regles[(int) $c->id] ?? []),
                ];
            }
        }
        usort($liste, fn ($a, $b) => strcmp($a['numero'], $b['numero']));

        return $liste;
    }
}
