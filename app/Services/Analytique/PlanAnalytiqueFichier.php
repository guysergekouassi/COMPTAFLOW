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
 * C'est le format « Comptes généraux/analytiques » de Sage : le fichier peut
 * être un Excel/CSV, un texte délimité (tabulation, point-virgule) ou un texte
 * à largeur fixe (N° plan 2 car., Abrégé 17, [Type 2,] Intitulé 35, Numéro compte 13).
 *
 * Une section se reconnaît à son axe et à son numéro, comme dans Sage :
 * « 4 / BOUTI » et « 5 / BOUTI » sont deux sections. Une section déjà présente
 * dans l'axe (« 0101 » valant « 101 ») est mise à jour ; les autres sont
 * créées. Rien n'est supprimé.
 */
class PlanAnalytiqueFichier
{
    public const ENTETES = ['N° plan analytique', 'Abrégé', 'Intitulé', 'N° compte analytique'];

    /**
     * @return array{crees: int, modifiees: int, ignorees: int, erreurs: array<int, string>}
     */
    /**
     * @param  int|array<int, int>|null $axesChoisis axes choisis à l'écran : chaque
     *         section du fichier y est posée ; aucun = l'axe du N° plan de la ligne
     */
    public function importer(string $chemin, int $companyId, int|array|null $axesChoisis, ?string $nomOriginal = null): array
    {
        return $this->importerLignes($this->lire($chemin, $nomOriginal), $companyId, $axesChoisis);
    }

    /**
     * Les lignes du fichier, chacune [plan, abrégé, intitulé, numéro].
     *
     * @return array<int, array<int, string>>
     */
    public function lire(string $chemin, ?string $nomOriginal = null): array
    {
        $extension = strtolower(pathinfo($nomOriginal ?? $chemin, PATHINFO_EXTENSION));
        if (!in_array($extension, ['txt', 'prn', 'dat', ''], true)) {
            return IOFactory::load($chemin)->getActiveSheet()->toArray(null, true, false, false);
        }

        $texte = (string) file_get_contents($chemin);
        if (!mb_check_encoding($texte, 'UTF-8')) {
            $texte = mb_convert_encoding($texte, 'UTF-8', 'Windows-1252');
        }
        $lignes = preg_split('/\r\n|\r|\n/', $texte);

        $separateur = null;
        foreach (["\t", ';', '|'] as $s) {
            if (str_contains($texte, $s)) {
                $separateur = $s;
                break;
            }
        }

        $lignes = array_values(array_filter($lignes, fn ($l) => trim($l) !== ''));
        $avecType = $separateur === null && self::porteLeType($lignes);

        $resultat = [];
        foreach ($lignes as $ligne) {
            $resultat[] = $separateur !== null
                ? array_map('trim', explode($separateur, $ligne))
                : self::largeurFixe($ligne, $avecType);
        }

        return $resultat;
    }

    /**
     * Format Sage à largeur fixe : N° plan (2), Abrégé (17), Intitulé (35),
     * Numéro (13) — positions 1, 3, 20 et 55.
     *
     * Le format peut aussi exporter le champ « Type » de la section (2 car.,
     * « AD ») entre l'abrégé et l'intitulé. Lu comme le reste, il collait à
     * l'intitulé : « ADAdministration » au lieu de « Administration »
     * (dossier NEYD, 08/12/2026).
     */
    private static function largeurFixe(string $ligne, bool $avecType = false): array
    {
        $decalage = $avecType ? 2 : 0;

        return [
            trim(mb_substr($ligne, 0, 2)),
            trim(mb_substr($ligne, 2, 17)),
            trim(mb_substr($ligne, 19 + $decalage, 35)),
            trim(mb_substr($ligne, 54 + $decalage)),
        ];
    }

    /**
     * Le fichier porte-t-il le champ « Type » ? Alors chaque ligne a deux
     * lettres majuscules en position 20, et deux blancs en position 55, là où
     * commencerait le numéro sans lui (l'intitulé occupe 35 caractères).
     */
    private static function porteLeType(array $lignes): bool
    {
        if ($lignes === []) {
            return false;
        }
        foreach ($lignes as $ligne) {
            if (mb_strlen(rtrim($ligne)) < 57
                || !preg_match('/^[A-Z]{2}$/', mb_substr($ligne, 19, 2))
                || mb_substr($ligne, 54, 2) !== '  ') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, array<int, mixed>> $lignes [plan, abrégé, intitulé, numéro]
     * @return array{crees: int, modifiees: int, ignorees: int, erreurs: array<int, string>}
     */
    public function importerLignes(array $lignes, int $companyId, int|array|null $axesChoisis): array
    {
        $axesChoisis = array_values(array_filter(array_map('intval', (array) $axesChoisis)));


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

        DB::transaction(function () use ($lignes, $axes, $nomsAxes, &$existantes, $companyId, $axesChoisis, &$bilan) {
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

                // Axes choisis à l'écran : la section va dans chacun.
                // Sinon : l'axe dont le code est le N° plan de la ligne.
                if ($axesChoisis) {
                    $axesLigne = $axesChoisis;
                } elseif ($axeLu !== '' && isset($axes[SectionAnalytique::cleDeCorrespondance($axeLu)])) {
                    $axesLigne = [$axes[SectionAnalytique::cleDeCorrespondance($axeLu)]];
                } else {
                    $bilan['erreurs'][] = $axeLu !== ''
                        ? "Ligne {$numero} : aucun axe n'a le code « {$axeLu} ». Créez-le (code {$axeLu}), ou choisissez les axes avant d'importer."
                        : "Ligne {$numero} : aucun N° plan analytique. Choisissez les axes avant d'importer.";
                    $bilan['ignorees']++;
                    continue;
                }

                $libelle = $intitule !== '' ? $intitule : ($abrege !== '' ? $abrege : $code);
                $cle = SectionAnalytique::cleDeCorrespondance($code);

                foreach ($axesLigne as $axeId) {
                    $section = $existantes[$axeId][$cle] ?? null;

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
            ->get(array_merge(
                ['a.code as axe_code', 'sections_analytiques.libelle', 'sections_analytiques.code'],
                SectionAnalytique::abregeDisponible() ? ['sections_analytiques.abrege'] : []
            ));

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
