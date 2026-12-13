<?php

namespace App\Exports;

use App\Services\Gouvernance\JournalLisible;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Export Excel du journal d'activité, dans les mêmes mots que l'écran.
 */
class AuditExport implements FromCollection, WithHeadings, WithMapping
{
    protected $query;
    private JournalLisible $lecteur;

    public function __construct($query, ?int $companyId = null)
    {
        $this->query = $query;
        $this->lecteur = new JournalLisible($companyId);
    }

    public function collection()
    {
        $lignes = $this->query->get();
        $this->lecteur->precharger($lignes);

        return $lignes;
    }

    public function headings(): array
    {
        return ['Date', 'Heure', 'Utilisateur', 'Action', 'Objet', 'Ce qui a été fait', 'Détail des changements'];
    }

    public function map($log): array
    {
        $l = $this->lecteur->lire($log);

        $detail = collect($l['changements'])
            ->map(fn ($c) => $c['champ'] . ' : ' . $c['avant'] . ' → ' . $c['apres'])
            ->implode(' ; ');

        return [
            $log->created_at?->format('d/m/Y'),
            $log->created_at?->format('H:i:s'),
            $l['auteur'],
            $l['action'],
            $l['type'],
            $l['decrit'] ? $l['phrase'] : $l['auteur'] . ' ' . $l['phrase'],
            $detail,
        ];
    }
}
