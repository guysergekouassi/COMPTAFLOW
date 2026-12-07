<?php

namespace App\Exports\Analytique;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AnalyticalGrandLivreExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected $data;
    protected $sectionName;

    public function __construct($data, $sectionName)
    {
        $this->data = $data;
        $this->sectionName = $sectionName;
    }

    public function collection()
    {
        return $this->data;
    }

    public function headings(): array
    {
        return [
            ['RAPPORT : GRAND LIVRE ANALYTIQUE'],
            ['SECTION : ' . $this->sectionName],
            [''],
            ['SECTION', 'DATE', 'JOURNAL', 'PIÈCE', 'COMPTE', 'LIBELLÉ OPÉRATION', 'VENT. %', 'DÉBIT', 'CRÉDIT']
        ];
    }

    public function map($item): array
    {
        // Le grand livre donne débit et crédit séparés (mouvement_debit /
        // mouvement_credit) : l'ancien « montant / sens » n'existait plus et
        // faisait échouer tout export Excel.
        return [
            trim(($item->section_code ?? '') . ' - ' . ($item->section_libelle ?? ''), ' -'),
            \Carbon\Carbon::parse($item->date)->format('d/m/Y'),
            $item->code_journal ?? '',
            $item->reference_piece ?: $item->n_saisie,
            $item->numero_de_compte . ' - ' . $item->compte_libelle,
            $item->description_operation,
            $item->pourcentage . '%',
            (float) ($item->mouvement_debit ?? 0),
            (float) ($item->mouvement_credit ?? 0),
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
            2 => ['font' => ['bold' => true]],
            4 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1E40AF']]],
        ];
    }
}
