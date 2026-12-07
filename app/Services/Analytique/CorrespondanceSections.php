<?php

namespace App\Services\Analytique;

use App\Models\AxeAnalytique;
use App\Models\SectionAnalytique;

/**
 * Retrouve, à l'import des écritures, la ou les sections d'un code lu dans le fichier.
 *
 * Une ligne d'écriture porte jusqu'à trois paires « N° plan analytique /
 * N° section ». La section se cherche :
 *   - dans l'axe indiqué, quand le fichier en donne un (par son code ou son
 *     libellé) ;
 *   - sinon dans tous les axes : une section rattachée à plusieurs axes
 *     ventile alors la ligne sur chacun d'eux, à 100 % du montant.
 *
 * Les codes se comparent par SectionAnalytique::cleDeCorrespondance : « 0101 »,
 * « 101 » et « 101.0 » désignent la même section.
 */
class CorrespondanceSections
{
    /** @var array<string, int> clé d'axe => id */
    private array $axes = [];

    /** @var array<int, array<string, int>> id d'axe => (clé de section => id) */
    private array $parAxe = [];

    /** @var array<string, array<int, int>> clé de section => ids, tous axes */
    private array $tousAxes = [];

    public function __construct(int $companyId)
    {
        foreach (AxeAnalytique::where('company_id', $companyId)->get(['id', 'code', 'libelle']) as $axe) {
            $this->axes[SectionAnalytique::cleDeCorrespondance($axe->code)] = $axe->id;
            $this->axes += [SectionAnalytique::cleDeCorrespondance($axe->libelle) => $axe->id];
        }

        foreach (SectionAnalytique::where('company_id', $companyId)->get(['id', 'axe_id', 'code']) as $s) {
            $cle = SectionAnalytique::cleDeCorrespondance($s->code);
            if ($cle === '') {
                continue;
            }
            $this->parAxe[$s->axe_id][$cle] = $s->id;
            $this->tousAxes[$cle][] = $s->id;
        }
    }

    /**
     * Les sections désignées par un code (et un axe, s'il est donné).
     *
     * @return array{0: array<int, int>, 1: ?string} les ids trouvés, et l'erreur à signaler
     */
    public function resoudre(?string $axe, ?string $code): array
    {
        $cle = SectionAnalytique::cleDeCorrespondance($code);
        if ($cle === '') {
            return [[], null];
        }

        $axe = trim((string) $axe);
        if ($axe !== '') {
            $axeId = $this->axes[SectionAnalytique::cleDeCorrespondance($axe)] ?? null;
            if (!$axeId) {
                return [[], "Axe analytique inconnu : {$axe} (créez-le d'abord dans Analytique > Axes)"];
            }
            $id = $this->parAxe[$axeId][$cle] ?? null;

            return $id
                ? [[$id], null]
                : [[], "Section analytique {$code} introuvable dans l'axe {$axe} (créez-la ou importez le plan analytique)"];
        }

        $ids = $this->tousAxes[$cle] ?? [];

        return $ids
            ? [$ids, null]
            : [[], "Section analytique inconnue : {$code} (créez-la d'abord dans Analytique > Sections)"];
    }
}
