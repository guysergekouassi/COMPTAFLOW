<?php

namespace App\Http\Controllers\Analytique;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AxeAnalytique;
use App\Models\SectionAnalytique;
use App\Models\ExerciceComptable;
use App\Models\RapportGrandLivreAnalytique;
use App\Models\RapportBalanceAnalytique;
use App\Services\Analytique\AnalyticalReportingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\Analytique\AnalyticalBalanceExport;
use App\Exports\Analytique\AnalyticalGrandLivreExport;
use App\Exports\Analytique\AnalyticalResultatExport;

class AnalyticalReportController extends Controller
{
    protected $reportingService;

    public function __construct(AnalyticalReportingService $reportingService)
    {
        $this->reportingService = $reportingService;
    }

    // =========================================================================
    //  BALANCE ANALYTIQUE
    // =========================================================================

    /**
     * Page principale — liste des rapports Balance Analytique générés.
     */
    public function balance(Request $request)
    {
        $user      = Auth::user();
        $companyId = session('current_company_id', $user->company_id);

        $exerciceId  = session('current_exercice_id');
        $exerciceActif = $exerciceId
            ? ExerciceComptable::find($exerciceId)
            : ExerciceComptable::where('company_id', $companyId)->where('is_active', 1)->first();
        $exerciceActif = $exerciceActif
            ?? ExerciceComptable::where('company_id', $companyId)->where('cloturer', 0)->orderByDesc('date_debut')->first();

        $axes = AxeAnalytique::where('company_id', $companyId)->get();

        $rapports = RapportBalanceAnalytique::where('company_id', $companyId)
            ->with('user')
            ->orderByDesc('created_at')
            ->get();

        $sections = SectionAnalytique::where('company_id', $companyId)->orderBy('code')->get(['id', 'axe_id', 'code', 'libelle']);

        return view('analytique.reports.balance', [
            'axes'          => $axes,
            'sections'      => $sections,
            'rapports'      => $rapports,
            'exerciceActif' => $exerciceActif,
        ]);
    }

    /**
     * Génère et stocke un rapport Balance Analytique (PDF ou Excel).
     */
    public function generateBalance(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '512M');

        try {
            $user      = Auth::user();
            $companyId = session('current_company_id', $user->company_id);
            $exerciceId = session('current_exercice_id')
                ?? ExerciceComptable::where('company_id', $companyId)->where('is_active', 1)->first()?->id;

            $tousAxes = (bool) $request->input('tous_axes', false);
            $axeId  = $tousAxes ? null : $request->input('axe_id');
            $sectionId = $request->input('section_id');
            $toutesSections = (bool) $request->input('toutes_sections', false);
            $format = $request->input('format', 'pdf');
            $toutePeriode = (bool) $request->input('toute_periode', false);

            $dateDebut = $toutePeriode ? null : $request->input('date_debut');
            $dateFin   = $toutePeriode ? null : $request->input('date_fin');

            $axe     = $tousAxes ? null : AxeAnalytique::find($axeId);
            $results = $this->reportingService->getBalanceData(
                $companyId, $tousAxes ? null : $axeId, $exerciceId,
                [
                    'date_debut' => $dateDebut,
                    'date_fin'   => $dateFin,
                    'detail'     => $request->boolean('detail'),
                ]
            );

            // Filtrer par section spécifique si non-toutesSections
            if (!$toutesSections && $sectionId) {
                $results = $results->filter(fn($r) => $r->section_id == $sectionId);
            }

            // ── Stockage ────────────────────────────────────────────────────
            $dir = \App\Support\RapportsEnregistres::dossier('rapports_analytiques');
            if (!file_exists($dir)) {
                mkdir($dir, 0777, true);
            }

            $filename = 'balance_analytique_' . now()->format('YmdHis') . '.' . ($format === 'excel' ? 'xlsx' : 'pdf');

            if ($format === 'excel') {
                Excel::store(new AnalyticalBalanceExport($results, $tousAxes ? 'Tous les axes' : ($axe?->libelle)), $filename, 'rapports_analytiques');
            } else {
                $this->pdfAnalytique('balance', $results, $request, $companyId, $exerciceId, $dateDebut, $dateFin)
                    ->save($dir . '/' . $filename);
            }

            RapportBalanceAnalytique::create([
                'company_id'        => $companyId,
                'user_id'           => $user->id,
                'axe_analytique_id' => $tousAxes ? null : $axeId,
                'tous_axes'         => $tousAxes,
                'axe_libelle'       => $tousAxes ? 'Tous les axes' : ($axe?->libelle),
                'section_id'        => $toutesSections ? null : $sectionId,
                'section_libelle'   => $toutesSections ? 'Toutes les sections' : (SectionAnalytique::find($sectionId)?->code . ' - ' . SectionAnalytique::find($sectionId)?->libelle),
                'toutes_sections'   => $toutesSections,
                'date_debut'        => $dateDebut,
                'date_fin'          => $dateFin,
                'toute_periode'     => $toutePeriode,
                'format'            => $format,
                'fichier'           => $filename,
            ]);

            return redirect()->route('analytique.balance')
                ->with('success', 'Balance Analytique générée avec succès !');

        } catch (\Exception $e) {
            Log::error('Balance Analytique generate: ' . $e->getMessage());
            return redirect()->route('analytique.balance')
                ->with('error', 'Erreur lors de la génération : ' . $e->getMessage());
        }
    }

    /**
     * Prévisualise un rapport Balance Analytique.
     */
    public function previewBalance(Request $request)
    {
        try {
            $user      = Auth::user();
            $companyId = session('current_company_id', $user->company_id);
            $exerciceId = session('current_exercice_id')
                ?? ExerciceComptable::where('company_id', $companyId)->where('is_active', 1)->first()?->id;

            $tousAxes = (bool) $request->input('tous_axes', false);
            $axeId  = $tousAxes ? null : $request->input('axe_id');
            $sectionId = $request->input('section_id');
            $toutesSections = (bool) $request->input('toutes_sections', false);
            $toutePeriode = (bool) $request->input('toute_periode', false);

            $dateDebut = $toutePeriode ? null : $request->input('date_debut');
            $dateFin   = $toutePeriode ? null : $request->input('date_fin');

            $axe     = $tousAxes ? null : AxeAnalytique::find($axeId);
            $results = $this->reportingService->getBalanceData(
                $companyId, $tousAxes ? null : $axeId, $exerciceId,
                [
                    'date_debut' => $dateDebut,
                    'date_fin'   => $dateFin,
                    'detail'     => $request->boolean('detail'),
                ]
            );

            if (!$toutesSections && $sectionId) {
                $results = $results->filter(fn($r) => $r->section_id == $sectionId);
            }

            $pdf = $this->pdfAnalytique('balance', $results, $request, $companyId, $exerciceId, $dateDebut, $dateFin);

            // Aperçu rangé hors du dossier public, nom aléatoire, route authentifiée.
            $fileName = \App\Support\RapportPrive::enregistrer($pdf->output(), (int) $companyId, 'pdf');

            return response()->json(['success' => true, 'url' => \App\Support\RapportPrive::url($fileName)]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Ce que la balance analytique demandée contient, à l'écran.
     *
     * Mêmes paramètres que la génération (axe ou tous, section ou toutes,
     * période) : on montre le tableau sans produire de fichier.
     */
    public function apercuBalance(Request $request)
    {
        [$companyId, $exercice] = $this->contexte();

        $tousAxes = $request->boolean('tous_axes');
        $axeId = $tousAxes ? null : $request->input('axe_id');
        $toutesSections = $request->boolean('toutes_sections');
        $sectionId = $toutesSections ? null : $request->input('section_id');
        $toutePeriode = $request->boolean('toute_periode');
        $dateDebut = $toutePeriode ? null : $request->input('date_debut');
        $dateFin = $toutePeriode ? null : $request->input('date_fin');

        $results = $this->reportingService->getBalanceData($companyId, $axeId, $exercice?->id, [
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
            'detail' => $request->boolean('detail'),
        ]);
        if ($sectionId) {
            $results = $results->filter(fn ($r) => $r->section_id == $sectionId)->values();
        }

        $axe = $axeId ? AxeAnalytique::find($axeId) : null;

        return view('analytique.reports.partials.apercu_balance', [
            'parAxe' => $results->groupBy(fn ($r) => $r->axe_libelle ?? 'Sans axe'),
            'results' => $results,
            'titre' => $tousAxes || !$axe ? 'Tous les axes' : $axe->libelle,
            'periode' => $this->libellePeriode($dateDebut, $dateFin, $exercice),
        ]);
    }

    /** Le grand livre analytique demandé, à l'écran. */
    public function apercuGrandLivre(Request $request)
    {
        [$companyId, $exercice] = $this->contexte();

        $tousAxes = $request->boolean('tous_axes');
        $axeId = $tousAxes ? null : $request->input('axe_id');
        $toutesSections = $request->boolean('toutes_sections');
        $sectionDeId = $toutesSections ? null : $request->input('section_de_id');
        $sectionAId = $toutesSections ? null : $request->input('section_a_id');
        $toutePeriode = $request->boolean('toute_periode');
        $dateDebut = $toutePeriode ? null : $request->input('date_debut');
        $dateFin = $toutePeriode ? null : $request->input('date_fin');

        $results = $this->reportingService->getGrandLivreData(
            $companyId,
            ($sectionDeId && !$sectionAId) ? $sectionDeId : 'all',
            $exercice?->id,
            ['axe_id' => $axeId, 'date_debut' => $dateDebut, 'date_fin' => $dateFin]
        );

        if ($sectionDeId && $sectionAId) {
            $codeDe = SectionAnalytique::find($sectionDeId)?->code;
            $codeA = SectionAnalytique::find($sectionAId)?->code;
            if ($codeDe !== null && $codeA !== null) {
                [$codeDe, $codeA] = strcmp($codeDe, $codeA) <= 0 ? [$codeDe, $codeA] : [$codeA, $codeDe];
                $results = $results->filter(fn ($r) => strcmp($r->section_code, $codeDe) >= 0
                    && strcmp($r->section_code, $codeA) <= 0)->values();
            }
        }

        $axe = $axeId ? AxeAnalytique::find($axeId) : null;

        return view('analytique.reports.partials.apercu_grand_livre', [
            'parSection' => $results->groupBy(fn ($r) => $r->section_id),
            'results' => $results,
            'titre' => $tousAxes || !$axe ? 'Tous les axes' : $axe->libelle,
            'periode' => $this->libellePeriode($dateDebut, $dateFin, $exercice),
        ]);
    }

    /** @return array{0: int, 1: ?ExerciceComptable} */
    private function contexte(): array
    {
        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);
        $exerciceId = session('current_exercice_id')
            ?? ExerciceComptable::where('company_id', $companyId)->where('is_active', 1)->first()?->id;

        return [$companyId, $exerciceId ? ExerciceComptable::withoutGlobalScopes()->find($exerciceId) : null];
    }

    private function libellePeriode($debut, $fin, $exercice): string
    {
        $debut = $debut ?: $exercice?->date_debut;
        $fin = $fin ?: $exercice?->date_fin;

        return $debut && $fin
            ? \Carbon\Carbon::parse($debut)->format('d/m/Y') . ' au ' . \Carbon\Carbon::parse($fin)->format('d/m/Y')
            : 'Toute la période';
    }

    /**
     * Supprime un rapport Balance Analytique.
     */
    public function destroyBalance($id)
    {
        // Un rapport d'une autre société : 404, rien n'est supprimé.
        $companyId = session('current_company_id', Auth::user()->company_id);
        $rapport = RapportBalanceAnalytique::where('company_id', $companyId)->findOrFail($id);

        try {
            $path    = \App\Support\RapportsEnregistres::dossier('rapports_analytiques') . '/' . $rapport->fichier;
            if (File::exists($path)) {
                File::delete($path);
            }
            $rapport->delete();
            return redirect()->route('analytique.balance')->with('success', 'Rapport supprimé.');
        } catch (\Exception $e) {
            Log::error('Balance destroy: ' . $e->getMessage());
            return redirect()->route('analytique.balance')->with('error', 'Erreur lors de la suppression.');
        }
    }

    // =========================================================================
    //  GRAND LIVRE ANALYTIQUE
    // =========================================================================

    /**
     * Page principale — liste des rapports Grand Livre Analytique générés.
     */
    public function grandLivre(Request $request)
    {
        $user      = Auth::user();
        $companyId = session('current_company_id', $user->company_id);

        $exerciceId  = session('current_exercice_id');
        $exerciceActif = $exerciceId
            ? ExerciceComptable::find($exerciceId)
            : ExerciceComptable::where('company_id', $companyId)->where('is_active', 1)->first();
        $exerciceActif = $exerciceActif
            ?? ExerciceComptable::where('company_id', $companyId)->where('cloturer', 0)->orderByDesc('date_debut')->first();

        $axes     = AxeAnalytique::where('company_id', $companyId)->get();
        $sections = SectionAnalytique::whereIn('axe_id', $axes->pluck('id'))->orderBy('code')->get();

        $rapports = RapportGrandLivreAnalytique::where('company_id', $companyId)
            ->with('user')
            ->orderByDesc('created_at')
            ->get();

        return view('analytique.reports.grand_livre', [
            'axes'          => $axes,
            'sections'      => $sections,
            'rapports'      => $rapports,
            'exerciceActif' => $exerciceActif,
        ]);
    }

    /**
     * Génère et stocke un rapport Grand Livre Analytique (PDF ou Excel).
     */
    public function generateGrandLivre(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '512M');

        try {
            $user      = Auth::user();
            $companyId = session('current_company_id', $user->company_id);
            $exerciceId = session('current_exercice_id')
                ?? ExerciceComptable::where('company_id', $companyId)->where('is_active', 1)->first()?->id;

            $tousAxes = (bool) $request->input('tous_axes', false);
            $axeId  = $tousAxes ? null : $request->input('axe_id');
            $sectionDeId  = $request->input('section_de_id'); // null = depuis début
            $sectionAId   = $request->input('section_a_id');  // null = jusqu'à fin
            $toutesSections = (bool) $request->input('toutes_sections', false);
            $format       = $request->input('format', 'pdf');
            $toutePeriode = (bool) $request->input('toute_periode', false);

            $dateDebut = $toutePeriode ? null : $request->input('date_debut');
            $dateFin   = $toutePeriode ? null : $request->input('date_fin');

            $axe       = $tousAxes ? null : AxeAnalytique::find($axeId);
            $sectionDe = $toutesSections ? null : SectionAnalytique::find($sectionDeId);
            $sectionA  = $toutesSections ? null : SectionAnalytique::find($sectionAId);

            // Résolution des sections à inclure
            if ($toutesSections) {
                $selectedSectionId = 'all';
            } elseif ($sectionDeId && $sectionAId) {
                $selectedSectionId = 'all'; // on filtre plus bas via les données
            } else {
                $selectedSectionId = $sectionDeId ?? 'all';
            }

            $results = $this->reportingService->getGrandLivreData(
                $companyId,
                $selectedSectionId,
                $exerciceId,
                [
                    'axe_id'     => $tousAxes ? null : $axeId,
                    'date_debut' => $dateDebut,
                    'date_fin'   => $dateFin,
                    'detail'     => $request->boolean('detail'),
                ]
            );

            // Filtre plage De → A si non-null
            if (!$toutesSections && $sectionDeId && $sectionAId) {
                $codeDe = SectionAnalytique::find($sectionDeId)?->code;
                $codeA  = SectionAnalytique::find($sectionAId)?->code;
                if ($codeDe && $codeA) {
                    $results = $results->filter(function($r) use ($codeDe, $codeA) {
                        $c = $r->section_code ?? '';
                        return strcmp($c, $codeDe) >= 0 && strcmp($c, $codeA) <= 0;
                    });
                }
            }

            $nbMouvements = $results->count();

            // ── Stockage ────────────────────────────────────────────────────
            $dir = \App\Support\RapportsEnregistres::dossier('rapports_analytiques');
            if (!file_exists($dir)) {
                mkdir($dir, 0777, true);
            }

            $filename = 'gl_analytique_' . now()->format('YmdHis') . '.' . ($format === 'excel' ? 'xlsx' : 'pdf');

            if ($format === 'excel') {
                $label = $toutesSections ? 'Toutes sections' : (($sectionDe?->libelle ?? '') . ' → ' . ($sectionA?->libelle ?? ''));
                Excel::store(new AnalyticalGrandLivreExport($results, $label), $filename, 'rapports_analytiques');
            } else {
                $this->pdfAnalytique('grand_livre', $results, $request, $companyId, $exerciceId, $dateDebut, $dateFin)
                    ->save($dir . '/' . $filename);
            }

            RapportGrandLivreAnalytique::create([
                'company_id'          => $companyId,
                'user_id'             => $user->id,
                'axe_analytique_id'   => $tousAxes ? null : $axeId,
                'tous_axes'           => $tousAxes,
                'section_de_id'       => $toutesSections ? null : $sectionDeId,
                'section_a_id'        => $toutesSections ? null : $sectionAId,
                'axe_libelle'         => $tousAxes ? 'Tous les axes' : ($axe?->libelle),
                'section_de_libelle'  => $toutesSections ? null : ($sectionDe?->code . ' - ' . $sectionDe?->libelle),
                'section_a_libelle'   => $toutesSections ? null : ($sectionA?->code . ' - ' . $sectionA?->libelle),
                'toutes_sections'     => $toutesSections,
                'date_debut'          => $dateDebut,
                'date_fin'            => $dateFin,
                'toute_periode'       => $toutePeriode,
                'format'              => $format,
                'fichier'             => $filename,
                'nb_mouvements'       => $nbMouvements,
            ]);

            return redirect()->route('analytique.grand_livre')
                ->with('success', "Grand Livre Analytique généré ({$nbMouvements} mouvements).");

        } catch (\Exception $e) {
            Log::error('GL Analytique generate: ' . $e->getMessage());
            return redirect()->route('analytique.grand_livre')
                ->with('error', 'Erreur lors de la génération : ' . $e->getMessage());
        }
    }

    /**
     * Prévisualise un rapport Grand Livre Analytique.
     */
    public function previewGrandLivre(Request $request)
    {
        try {
            $user      = Auth::user();
            $companyId = session('current_company_id', $user->company_id);
            $exerciceId = session('current_exercice_id')
                ?? ExerciceComptable::where('company_id', $companyId)->where('is_active', 1)->first()?->id;

            $tousAxes = (bool) $request->input('tous_axes', false);
            $axeId  = $tousAxes ? null : $request->input('axe_id');
            $sectionDeId  = $request->input('section_de_id'); // null = depuis début
            $sectionAId   = $request->input('section_a_id');  // null = jusqu'à fin
            $toutesSections = (bool) $request->input('toutes_sections', false);
            $toutePeriode = (bool) $request->input('toute_periode', false);

            $dateDebut = $toutePeriode ? null : $request->input('date_debut');
            $dateFin   = $toutePeriode ? null : $request->input('date_fin');

            if ($toutesSections) {
                $selectedSectionId = 'all';
            } elseif ($sectionDeId && $sectionAId) {
                $selectedSectionId = 'all';
            } else {
                $selectedSectionId = $sectionDeId ?? 'all';
            }

            $results = $this->reportingService->getGrandLivreData(
                $companyId,
                $selectedSectionId,
                $exerciceId,
                [
                    'axe_id'     => $tousAxes ? null : $axeId,
                    'date_debut' => $dateDebut,
                    'date_fin'   => $dateFin,
                    'detail'     => $request->boolean('detail'),
                ]
            );

            if (!$toutesSections && $sectionDeId && $sectionAId) {
                $codeDe = SectionAnalytique::find($sectionDeId)?->code;
                $codeA  = SectionAnalytique::find($sectionAId)?->code;
                if ($codeDe && $codeA) {
                    $results = $results->filter(function($r) use ($codeDe, $codeA) {
                        $c = $r->section_code ?? '';
                        return strcmp($c, $codeDe) >= 0 && strcmp($c, $codeA) <= 0;
                    });
                }
            }

            $pdf = $this->pdfAnalytique('grand_livre', $results, $request, $companyId, $exerciceId, $dateDebut, $dateFin);

            // Aperçu rangé hors du dossier public, nom aléatoire, route authentifiée.
            $fileName = \App\Support\RapportPrive::enregistrer($pdf->output(), (int) $companyId, 'pdf');

            return response()->json(['success' => true, 'url' => \App\Support\RapportPrive::url($fileName)]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Supprime un rapport Grand Livre Analytique.
     */
    public function destroyGrandLivre($id)
    {
        // Un rapport d'une autre société : 404, rien n'est supprimé.
        $companyId = session('current_company_id', Auth::user()->company_id);
        $rapport = RapportGrandLivreAnalytique::where('company_id', $companyId)->findOrFail($id);

        try {
            $path    = \App\Support\RapportsEnregistres::dossier('rapports_analytiques') . '/' . $rapport->fichier;
            if (File::exists($path)) {
                File::delete($path);
            }
            $rapport->delete();
            return redirect()->route('analytique.grand_livre')->with('success', 'Rapport supprimé.');
        } catch (\Exception $e) {
            Log::error('GL destroy: ' . $e->getMessage());
            return redirect()->route('analytique.grand_livre')->with('error', 'Erreur lors de la suppression.');
        }
    }

    // =========================================================================
    //  RÉSULTAT ANALYTIQUE
    // =========================================================================

    /**
     * Analytical Result Report (Charges vs Products).
     */
    public function resultat(Request $request)
    {
        // Dates du filtre : une date invalide est refusée (et non une erreur 500).
        $request->validate(['date_debut' => 'nullable|date', 'date_fin' => 'nullable|date']);
        $user      = Auth::user();
        $companyId = session('current_company_id', $user->company_id);

        $exerciceId  = session('current_exercice_id');
        $exerciceActif = $exerciceId
            ? ExerciceComptable::find($exerciceId)
            : ExerciceComptable::where('company_id', $companyId)->where('is_active', 1)->first();
        $exerciceId = $exerciceActif?->id;

        $axes          = AxeAnalytique::where('company_id', $companyId)->get();
        $selectedAxeId = $request->get('axe_id', $axes->first()?->id);

        $results = collect([]);
        if ($selectedAxeId) {
            $results = $this->reportingService->getResultData($companyId, $selectedAxeId, $exerciceId, $request->all());
        }

        return view('analytique.reports.resultat', [
            'axes'          => $axes,
            'selectedAxeId' => $selectedAxeId,
            'results'       => $results,
            'exerciceActif' => $exerciceActif,
            'data'          => $request->all(),
        ]);
    }

    public function exportResultatExcel(Request $request)
    {
        $user      = Auth::user();
        $companyId = session('current_company_id', $user->company_id);
        $exerciceId = $request->get('exercice_id') ?? session('current_exercice_id');
        $axes       = AxeAnalytique::where('company_id', $companyId)->get();
        $selectedAxeId = $request->get('axe_id', $axes->first()?->id);

        $results = $this->reportingService->getResultData($companyId, $selectedAxeId, $exerciceId, $request->all());
        $axe     = AxeAnalytique::find($selectedAxeId);

        return Excel::download(new AnalyticalResultatExport($results, $axe?->libelle), 'resultat_analytique_' . date('Ymd') . '.xlsx');
    }

    public function exportResultatPdf(Request $request)
    {
        $user      = Auth::user();
        $companyId = session('current_company_id', $user->company_id);
        $exerciceId = $request->get('exercice_id') ?? session('current_exercice_id');
        $axes       = AxeAnalytique::where('company_id', $companyId)->get();
        $selectedAxeId = $request->get('axe_id', $axes->first()?->id);

        $results = $this->reportingService->getResultData($companyId, $selectedAxeId, $exerciceId, $request->all());
        $axe     = AxeAnalytique::find($selectedAxeId);

        $pdf = Pdf::loadView('analytique.reports.pdf.resultat', [
            'results'  => $results,
            'axe'      => $axe,
            'exercice' => ExerciceComptable::find($exerciceId),
            'company'  => \App\Models\Company::find($companyId),
        ]);

        return $pdf->download('resultat_analytique_' . date('Ymd') . '.pdf');
    }

    /**
     * Le PDF d'un état analytique, présenté comme son pendant de la
     * comptabilité générale : même en-tête, même filigrane, même pied de page.
     */
    private function pdfAnalytique(string $etat, $results, Request $request, int $companyId, ?int $exerciceId, ?string $dateDebut, ?string $dateFin)
    {
        $axe = $request->boolean('tous_axes') ? null : AxeAnalytique::find($request->input('axe_id'));
        $nomSection = fn ($id) => ($s = $id ? SectionAnalytique::find($id) : null) ? $s->code . ' - ' . $s->libelle : null;

        if ($request->boolean('toutes_sections')) {
            $sections = null;
        } elseif ($etat === 'balance') {
            $sections = $nomSection($request->input('section_id'));
        } else {
            $de = $nomSection($request->input('section_de_id'));
            $a = $nomSection($request->input('section_a_id'));
            $sections = $de && $a && $de !== $a ? "De la section {$de} à la section {$a}" : ($de ?: $a);
        }

        $pdf = Pdf::loadView('analytique.reports.pdf.' . $etat, [
            'results' => $results,
            'exercice' => ExerciceComptable::find($exerciceId),
            'company_name' => \App\Models\Company::find($companyId)?->company_name ?? '',
            'user_name' => Auth::user()->name ?? '',
            'axe_libelle' => $axe ? 'Axe ' . $axe->code . ' - ' . $axe->libelle : 'Tous les axes',
            'section_libelle' => $sections,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
            'detail' => $request->boolean('detail'),
        ])->setPaper('A4', 'portrait');
        $pdf->getDomPDF()->set_option('isPhpEnabled', true);

        return $pdf;
    }
}
