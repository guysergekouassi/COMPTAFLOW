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
 *   - sinon dans tout le dossier : le code (ou, à défaut, l'abrégé) ne doit
 *     alors désigner qu'une section. S'il en désigne plusieurs, la ligne est
 *     refusée plutôt que ventilée au hasard : il faut préciser l'axe.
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

    /** @var array<string, array<int, int>> clé d'abrégé => ids, tous axes */
    private array $abreges = [];

    /** @var array<int, array<string, int>> id d'axe => (clé d'abrégé => id) */
    private array $abregesParAxe = [];

    /** @var array<int, string> id de section => libellé de son axe */
    private array $axeDe = [];

    public function __construct(int $companyId)
    {
        $nomsAxes = [];
        foreach (AxeAnalytique::where('company_id', $companyId)->get(['id', 'code', 'libelle']) as $axe) {
            $nomsAxes[$axe->id] = $axe->libelle;
            $this->axes[SectionAnalytique::cleDeCorrespondance($axe->code)] = $axe->id;
            $this->axes += [SectionAnalytique::cleDeCorrespondance($axe->libelle) => $axe->id];
        }

        foreach (SectionAnalytique::where('company_id', $companyId)->get(SectionAnalytique::abregeDisponible() ? ['id', 'axe_id', 'code', 'abrege'] : ['id', 'axe_id', 'code']) as $s) {
            $this->axeDe[$s->id] = $nomsAxes[$s->axe_id] ?? '?';
            $abrege = SectionAnalytique::cleDeCorrespondance($s->abrege);
            if ($abrege !== '') {
                $this->abreges[$abrege][] = $s->id;
                $this->abregesParAxe[$s->axe_id][$abrege] ??= $s->id;
            }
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
            if ($axeId) {
                // Le numéro, ou à défaut l'abrégé : dans Sage, un plan saisi à
                // l'envers range le numéro dans l'abrégé (et l'inverse).
                $id = $this->parAxe[$axeId][$cle] ?? $this->abregesParAxe[$axeId][$cle] ?? null;

                return $id
                    ? [[$id], null]
                    : [[], "Section analytique {$code} introuvable dans l'axe {$axe} (créez-la ou importez le plan analytique)"];
            }
            // Axe inconnu (Sage numérote ses plans 1, 2, 3…) : le code de
            // section, propre à un seul axe, suffit à retrouver la section.
            [$ids, $erreur] = $this->resoudre(null, $code);

            return $erreur
                ? [[], "Axe analytique inconnu : {$axe}, et {$erreur}"]
                : [$ids, null];
        }

        $ids = $this->tousAxes[$cle] ?? $this->abreges[$cle] ?? [];

        if (count($ids) > 1) {
            $axes = implode(', ', array_unique(array_map(fn ($id) => $this->axeDe[$id], $ids)));

            return [[], "Section {$code} présente dans plusieurs axes ({$axes}) : indiquez le N° plan analytique, ou donnez à chaque axe son propre code"];
        }

        return $ids
            ? [$ids, null]
            : [[], "Section analytique inconnue : {$code} (créez-la d'abord dans Analytique > Sections)"];
    }
}
