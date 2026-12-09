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
}
