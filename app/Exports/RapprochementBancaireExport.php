<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class RapprochementBancaireExport implements FromView, ShouldAutoSize, WithTitle
{
    public function __construct(private string $vue, private array $donnees) {}

    public function view(): View
    {
        return view($this->vue, $this->donnees);
    }

    public function title(): string
    {
        return 'Rapprochement';
    }
}
