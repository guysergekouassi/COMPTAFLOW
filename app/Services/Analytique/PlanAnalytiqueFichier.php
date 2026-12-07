<?php

namespace App\Services\Analytique;

use App\Models\AxeAnalytique;
use App\Models\SectionAnalytique;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Import et export du plan analytique (les sections de chaque axe).
 *
 * Le format tient en quatre colonnes, dans cet ordre :
 *   A. N° plan analytique  — le code de l'axe ; vide = l'axe choisi à l'écran
 *   B. Abrégé
 *   C. Intitulé
 *   D. N° de compte analytique — le code de la section, lettres ou chiffres
 *
 * Une section déjà présente dans l'axe (même code, « 0101 » valant « 101 »)
 * est mise à jour ; les autres sont créées. Rien n'est supprimé.
 */
class PlanAnalytiqueFichier
{
    public const ENTETES = ['N° plan analytique', 'Abrégé', 'Intitulé', 'N° compte analytique'];

    /**
     * @return array{crees: int, modifiees: int, ignorees: int, erreurs: array<int, string>}
     */
    public function importer(string $chemin, int $companyId, ?int $axeParDefautId): array
    {
        $lignes = IOFactory::load($chemin)->getActiveSheet()->toArray(null, true, false, false);

        $axes = [];
        $nomsAxes = [];
        foreach (AxeAnalytique::where('company_id', $companyId)->get(['id', 'code', 'libelle']) as $axe) {
            $nomsAxes[$axe->id] = $axe->libelle;
            $axes[SectionAnalytique::cleDeCorrespondance($axe->code)] = $axe->id;
            $axes += [SectionAnalytique::cleDeCorrespondance($axe->libelle) => $axe->id];
        }

        $existantes = [];
        foreach (SectionAnalytique::where('company_id', $companyId)->get() as $s) {
            $existantes[$s->axe_id][SectionAnalytique::cleDeCorrespondance($s->code)] = $s;
        }

        $bilan = ['crees' => 0, 'modifiees' => 0, 'ignorees' => 0, 'erreurs' => []];

        DB::transaction(function () use ($lignes, $axes, $nomsAxes, &$existantes, $companyId, $axeParDefautId, &$bilan) {
            foreach ($lignes as $i => $ligne) {
                $numero = $i + 1;
                [$axeLu, $abrege, $intitule, $code] = array_map(
                    fn ($v) => trim((string) $v),
                    array_pad(array_slice($ligne, 0, 4), 4, '')
                );

                if ($axeLu === '' && $abrege === '' && $intitule === '' && $code === '') {
                    continue;
                }

                // La ligne d'en-tête, si le fichier en porte une
                if ($i === 0 && preg_match('/plan|abr[eé]g|intitul|compte|code/i', $axeLu . $abrege . $intitule . $code)) {
                    continue;
                }

                if ($code === '') {
                    $bilan['erreurs'][] = "Ligne {$numero} : N° de compte analytique manquant.";
                    $bilan['ignorees']++;
                    continue;
                }

                $axeId = $axeLu !== ''
                    ? ($axes[SectionAnalytique::cleDeCorrespondance($axeLu)] ?? null)
                    : $axeParDefautId;

                if (!$axeId) {
                    $bilan['erreurs'][] = $axeLu !== ''
                        ? "Ligne {$numero} : axe « {$axeLu} » inconnu. Créez-le d'abord, ou videz la colonne pour utiliser l'axe choisi."
                        : "Ligne {$numero} : aucun axe indiqué. Choisissez l'axe avant d'importer.";
                    $bilan['ignorees']++;
                    continue;
                }

                $libelle = $intitule !== '' ? $intitule : ($abrege !== '' ? $abrege : $code);
                $cle = SectionAnalytique::cleDeCorrespondance($code);
                $section = $existantes[$axeId][$cle] ?? null;

                // Un code ne désigne qu'une section dans tout le dossier.
                $ailleurs = collect($existantes)->except($axeId)->first(fn ($sections) => isset($sections[$cle]));
                if (!$section && $ailleurs) {
                    $autre = $ailleurs[$cle];
                    $bilan['erreurs'][] = "Ligne {$numero} : le code {$code} est déjà utilisé dans l'axe " . ($nomsAxes[$autre->axe_id] ?? '?') . '. Donnez à cette section un code propre à son axe.';
                    $bilan['ignorees']++;
                    continue;
                }

                if ($section) {
                    $section->update(['libelle' => $libelle, 'abrege' => $abrege ?: null]);
                    $bilan['modifiees']++;
                } else {
                    $existantes[$axeId][$cle] = SectionAnalytique::create([
                        'axe_id' => $axeId,
                        'code' => mb_substr($code, 0, 20),
                        'abrege' => $abrege !== '' ? mb_substr($abrege, 0, 50) : null,
                        'libelle' => mb_substr($libelle, 0, 255),
                        'company_id' => $companyId,
                    ]);
                    $bilan['crees']++;
                }
            }
        });

        return $bilan;
    }

    /** Le plan analytique au format d'import, prêt à être réimporté. */
    public function exporter(int $companyId, ?int $axeId): Spreadsheet
    {
        $classeur = new Spreadsheet();
        $feuille = $classeur->getActiveSheet();
        $feuille->setTitle('Plan analytique');
        $feuille->fromArray(self::ENTETES, null, 'A1');
        $feuille->getStyle('A1:D1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $feuille->getStyle('A1:D1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1E40AF');

        $sections = SectionAnalytique::where('sections_analytiques.company_id', $companyId)
            ->when($axeId, fn ($q) => $q->where('axe_id', $axeId))
            ->join('axes_analytiques as a', 'a.id', '=', 'sections_analytiques.axe_id')
            ->orderBy('a.code')->orderBy('sections_analytiques.code')
            ->get(['a.code as axe_code', 'sections_analytiques.abrege', 'sections_analytiques.libelle', 'sections_analytiques.code']);

        $ligne = 2;
        foreach ($sections as $s) {
            // Texte explicite : « 0101 » ne doit pas devenir 101 à l'ouverture.
            $feuille->setCellValueExplicit("A{$ligne}", (string) $s->axe_code, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $feuille->setCellValue("B{$ligne}", $s->abrege);
            $feuille->setCellValue("C{$ligne}", $s->libelle);
            $feuille->setCellValueExplicit("D{$ligne}", (string) $s->code, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $ligne++;
        }

        foreach (['A' => 20, 'B' => 18, 'C' => 42, 'D' => 24] as $col => $largeur) {
            $feuille->getColumnDimension($col)->setWidth($largeur);
        }

        return $classeur;
    }
}
