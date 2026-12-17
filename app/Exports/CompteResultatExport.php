<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Compte de résultat SYSCOHADA (TA → XI), mêmes lignes que l'écran et le PDF. */
class CompteResultatExport implements FromArray, WithStyles, WithColumnWidths, WithTitle
{
    private array $styles = [];

    public function __construct(
        private array $cr,
        private ?array $crN1,
        private $exercice,
        private $exerciceN1,
        private array $periode,
        private bool $detail = false,
    ) {}

    public function title(): string
    {
        return 'Compte de résultat';
    }

    public function array(): array
    {
        $anN = \Carbon\Carbon::parse($this->exercice->date_fin)->format('Y');
        $anN1 = $this->exerciceN1 ? \Carbon\Carbon::parse($this->exerciceN1->date_fin)->format('Y') : 'N-1';
        $rows = [
            [($this->exercice->company->company_name ?? '') . ' — COMPTE DE RÉSULTAT (SYSCOHADA révisé)'],
            ['Du ' . $this->periode['debut']->format('d/m/Y') . ' au ' . $this->periode['fin']->format('d/m/Y')],
            [],
            ['REF', 'LIBELLÉS', '', 'NOTE', 'EXERCICE ' . $anN, 'EXERCICE ' . $anN1],
        ];
        $this->styles[4] = 'entete';

        foreach ($this->cr['lignes'] as $ref => $l) {
            $v1 = $this->crN1['lignes'][$ref]['montant'] ?? null;
            $rows[] = [
                $ref,
                $l['libelle'],
                $l['type'] === 'P' ? '+' : ($l['type'] === 'C' ? '-' : ''),
                $l['note'],
                round((float) $l['montant'], 2), // au centime, jamais à l'unité
                $v1 === null ? null : round((float) $v1, 2),
            ];
            if ($l['type'] === 'X') {
                $this->styles[count($rows)] = $ref === 'XI' ? 'total' : 'solde';
            }
            if ($this->detail) {
                foreach ($l['comptes'] as $c) {
                    $rows[] = ['', '    ' . $c['numero'] . ' ' . $c['intitule'], '', '', round((float) $c['montant'], 2), null];
                    $this->styles[count($rows)] = 'compte';
                }
            }
        }

        return $rows;
    }

    public function columnWidths(): array
    {
        return ['A' => 7, 'B' => 62, 'C' => 4, 'D' => 9, 'E' => 18, 'F' => 18];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('E:F')->getNumberFormat()->setFormatCode('#,##0.00;-#,##0.00;"—"');
        foreach ($this->styles as $ligne => $type) {
            $plage = "A{$ligne}:F{$ligne}";
            $style = $sheet->getStyle($plage);
            if ($type === 'entete' || $type === 'total') {
                $style->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
                $style->getFill()->setFillType('solid')->getStartColor()->setRGB('1E3A8A');
            } elseif ($type === 'solde') {
                $style->getFont()->setBold(true)->getColor()->setRGB('1E3A8A');
                $style->getFill()->setFillType('solid')->getStartColor()->setRGB('DDE7F7');
            } elseif ($type === 'compte') {
                $style->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB('64748B');
            }
        }

        return [];
    }
}
