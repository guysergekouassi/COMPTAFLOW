<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class BalanceExport implements FromCollection, WithHeadings, WithMapping
{
    protected $groupedEcritures;
    protected $totauxGeneraux;
    protected $displayMode;

    public function __construct(Collection $ecritures, $displayMode = 'comptaflow')
    {
        // Trier par numéro de compte
        $sorted = $ecritures->sortBy(fn($item) => $item->planComptable->numero_de_compte ?? 0);

        // Grouper par compte
        $this->groupedEcritures = $sorted->groupBy('plan_comptable_id');
        $this->displayMode = $displayMode;

        $this->totauxGeneraux = [
            'mouvement_debit' => 0,
            'mouvement_credit' => 0,
            'solde_debit' => 0,
            'solde_credit' => 0,
        ];
    }

    public function collection()
    {
        $rows = collect();

        foreach ($this->groupedEcritures as $operations) {
            $plan = $operations->first()->planComptable;
            $compteNumero = optional($plan)->numero_de_compte ?? '-';
            $compteOriginal = optional($plan)->numero_original;
            $compteIntitule = optional($plan)->intitule ?? 'Intitulé inconnu';
            
            // Déterminer le numéro à afficher selon le mode
            $compteAffiche = $compteNumero;
            if ($this->displayMode === 'origine') {
                $compteAffiche = $compteOriginal ?? $compteNumero;
            } elseif ($this->displayMode === 'both') {
                if (!empty($compteOriginal) && $compteOriginal !== $compteNumero) {
                    $compteAffiche = $compteNumero . ' (' . $compteOriginal . ')';
                }
            }

            // Totaux du compte
            // Montants au centime : on neutralise seulement le bruit des flottants
            // (jamais d'arrondi à l'unité).
            $totalDebit = round((float) $operations->sum('debit'), 2);
            $totalCredit = round((float) $operations->sum('credit'), 2);

            // Solde calculé
            $solde = round($totalDebit - $totalCredit, 2);
            $soldeDebit = $solde > 0 ? $solde : 0;
            $soldeCredit = $solde < 0 ? abs($solde) : 0;

            // Ligne du compte
            $rows->push((object)[
                'compte' => $compteAffiche,
                'intitule' => $compteIntitule,
                'mouvement_debit' => $totalDebit,
                'mouvement_credit' => $totalCredit,
                'solde_debit' => $soldeDebit,
                'solde_credit' => $soldeCredit,
            ]);

            // Cumuler dans les totaux généraux
            $this->totauxGeneraux['mouvement_debit'] += $totalDebit;
            $this->totauxGeneraux['mouvement_credit'] += $totalCredit;
            $this->totauxGeneraux['solde_debit'] += $soldeDebit;
            $this->totauxGeneraux['solde_credit'] += $soldeCredit;
        }

        // Ligne "Totaux généraux"
        $rows->push((object)[
            'compte' => '',
            'intitule' => 'Totaux généraux',
            'mouvement_debit' => round($this->totauxGeneraux['mouvement_debit'], 2),
            'mouvement_credit' => round($this->totauxGeneraux['mouvement_credit'], 2),
            'solde_debit' => round($this->totauxGeneraux['solde_debit'], 2),
            'solde_credit' => round($this->totauxGeneraux['solde_credit'], 2),
        ]);

        return $rows;
    }

    public function headings(): array
    {
        return [
            'Compte général',
            'Intitulé',
            'Mouvement Débit',
            'Mouvement Crédit',
            'Solde Débit',
            'Solde Crédit',
        ];
    }

    public function map($row): array
    {
        return [
            $row->compte,
            $row->intitule,
            $row->mouvement_debit,
            $row->mouvement_credit,
            $row->solde_debit,
            $row->solde_credit,
        ];
    }
}
