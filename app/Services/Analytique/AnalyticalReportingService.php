<?php

namespace App\Services\Analytique;

use Illuminate\Support\Facades\DB;
use App\Models\EcritureComptable;
use App\Models\AxeAnalytique;
use App\Models\SectionAnalytique;
use App\Models\VentilationAnalytique;

class AnalyticalReportingService
{
    /**
     * Get Analytical Balance data.
     * Returns sections with their account details (like Sage balance analytique).
     */
    public function getBalanceData($companyId, $axeId, $exerciceId = null, $filters = [])
    {
        $query = DB::table('ventilations_analytiques as v')
            ->join('ecriture_comptables as e', 'v.ecriture_id', '=', 'e.id')
            ->join('sections_analytiques as s', 'v.section_id', '=', 's.id')
            ->join('plan_comptables as pc', 'e.plan_comptable_id', '=', 'pc.id')
            ->leftJoin('axes_analytiques as ax', 's.axe_id', '=', 'ax.id')
            ->where('s.company_id', $companyId)
            ->where('e.company_id', $companyId)
            ->where('pc.company_id', $companyId)
            ->where('e.statut', 'approved');

        if ($axeId) {
            $query->where('s.axe_id', $axeId);
        }

        if ($exerciceId) {
            $query->where('e.exercices_comptables_id', $exerciceId);
        }

        if (!empty($filters['date_debut'])) {
            $query->where('e.date', '>=', $filters['date_debut']);
        }

        if (!empty($filters['date_fin'])) {
            $query->where('e.date', '<=', $filters['date_fin']);
        }

        $base = clone $query;

        // Get rows grouped by section + account
        $rows = $query->select(
            's.id as section_id',
            's.code as section_code',
            's.libelle as section_libelle',
            's.axe_id',
            'ax.code as axe_code',
            'ax.libelle as axe_libelle',
            'pc.numero_de_compte',
            'pc.intitule as compte_libelle',
            DB::raw('SUM(CASE WHEN e.debit <> 0 THEN v.montant ELSE 0 END) as total_debit'),
            DB::raw('SUM(CASE WHEN e.credit <> 0 THEN v.montant ELSE 0 END) as total_credit')
        )
        ->groupBy('s.id', 's.code', 's.libelle', 's.axe_id', 'ax.code', 'ax.libelle', 'pc.numero_de_compte', 'pc.intitule')
        ->orderBy('ax.code')
        ->orderBy('s.code')
        ->orderBy('pc.numero_de_compte')
        ->get();

        // Détail demandé : les écritures ventilées sous chaque compte, comme un grand livre.
        $mouvements = [];
        if (!empty($filters['detail'])) {
            $detail = $base
                ->leftJoin('code_journals as j', 'j.id', '=', 'e.code_journal_id')
                ->orderBy('e.date')->orderBy('e.id')
                ->get([
                    's.id as section_id', 'pc.numero_de_compte', 'e.date', 'j.code_journal',
                    'e.reference_piece', 'e.n_saisie', 'e.description_operation',
                    DB::raw('CASE WHEN e.debit <> 0 THEN v.montant ELSE 0 END as debit'),
                    DB::raw('CASE WHEN e.credit <> 0 THEN v.montant ELSE 0 END as credit'),
                ]);
            foreach ($detail as $m) {
                $mouvements[$m->section_id . '|' . $m->numero_de_compte][] = $m;
            }
        }

        // Group by section
        $grouped = [];
        foreach ($rows as $row) {
            $row->mouvements = $mouvements[$row->section_id . '|' . $row->numero_de_compte] ?? [];
            $key = $row->section_id;
            if (!isset($grouped[$key])) {
                $grouped[$key] = (object)[
                    'section_id'      => $row->section_id,
                    'section_code'    => $row->section_code,
                    'section_libelle' => $row->section_libelle,
                    'axe_id'          => $row->axe_id,
                    'axe_code'        => $row->axe_code,
                    'axe_libelle'     => $row->axe_libelle,
                    'total_debit'     => 0,
                    'total_credit'    => 0,
                    'lignes'          => [],
                ];
            }
            $grouped[$key]->total_debit  += $row->total_debit;
            $grouped[$key]->total_credit += $row->total_credit;
            $grouped[$key]->lignes[] = $row;
        }

        return collect(array_values($grouped));
    }

    /**
     * Get Analytical Grand Livre data for a specific section or all sections of an axe.
     * Returns separate debit/credit columns + code_journal + reference_piece (Sage style).
     */
    public function getGrandLivreData($companyId, $sectionId, $exerciceId = null, $filters = [])
    {
        $query = DB::table('ventilations_analytiques as v')
            ->join('ecriture_comptables as e', 'v.ecriture_id', '=', 'e.id')
            ->join('sections_analytiques as s', 'v.section_id', '=', 's.id')
            ->join('plan_comptables as pc', 'e.plan_comptable_id', '=', 'pc.id')
            ->leftJoin('code_journals as cj', 'e.code_journal_id', '=', 'cj.id')
            ->leftJoin('axes_analytiques as ax', 's.axe_id', '=', 'ax.id')
            ->where('e.company_id', $companyId)
            ->where('pc.company_id', $companyId)
            ->where('e.statut', 'approved');

        if ($sectionId && $sectionId !== 'all') {
            $query->where('v.section_id', $sectionId);
        } elseif (!empty($filters['axe_id'])) {
            $query->where('s.axe_id', $filters['axe_id']);
        }

        if ($exerciceId) {
            $query->where('e.exercices_comptables_id', $exerciceId);
        }

        if (!empty($filters['date_debut'])) $query->where('e.date', '>=', $filters['date_debut']);
        if (!empty($filters['date_fin']))   $query->where('e.date', '<=', $filters['date_fin']);

        return $query->select(
            'e.date',
            DB::raw('COALESCE(cj.code_journal, "") as code_journal'),
            'e.reference_piece',
            'e.n_saisie',
            'e.description_operation',
            's.id as section_id',
            's.code as section_code',
            's.libelle as section_libelle',
            'ax.code as axe_code',
            'ax.libelle as axe_libelle',
            'pc.numero_de_compte',
            'pc.intitule as compte_libelle',
            'v.pourcentage',
            DB::raw('CASE WHEN e.debit <> 0 THEN v.montant ELSE 0 END as mouvement_debit'),
            DB::raw('CASE WHEN e.credit <> 0 THEN v.montant ELSE 0 END as mouvement_credit')
        )
        ->orderBy('ax.code')
        ->orderBy('s.code')
        ->orderBy('e.date')
        ->orderBy('e.n_saisie')
        ->get();
    }

    /**
     * Get Analytical Result data (Charges vs Products).
     */
    public function getResultData($companyId, $axeId, $exerciceId = null, $filters = [])
    {
        $query = DB::table('ventilations_analytiques as v')
            ->join('ecriture_comptables as e', 'v.ecriture_id', '=', 'e.id')
            ->join('sections_analytiques as s', 'v.section_id', '=', 's.id')
            ->join('plan_comptables as pc', 'e.plan_comptable_id', '=', 'pc.id')
            ->where('s.company_id', $companyId)
            ->where('e.company_id', $companyId)
            ->where('pc.company_id', $companyId)
            ->where('e.statut', 'approved');

        if ($axeId) $query->where('s.axe_id', $axeId);
        if ($exerciceId) $query->where('e.exercices_comptables_id', $exerciceId);
        if (!empty($filters['date_debut'])) $query->where('e.date', '>=', $filters['date_debut']);
        if (!empty($filters['date_fin'])) $query->where('e.date', '<=', $filters['date_fin']);

        return $query->select(
            's.id as section_id',
            's.code',
            's.libelle',
            DB::raw('SUM(CASE WHEN pc.numero_de_compte LIKE "6%" THEN v.montant ELSE 0 END) as total_charges'),
            DB::raw('SUM(CASE WHEN pc.numero_de_compte LIKE "7%" THEN v.montant ELSE 0 END) as total_produits')
        )
        ->groupBy('s.id', 's.code', 's.libelle')
        ->orderBy('s.code')
        ->get();
    }
}
