<?php

namespace App\Http\Controllers\Analytique;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SectionAnalytique;
use App\Models\AxeAnalytique;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use App\Services\Analytique\PlanAnalytiqueFichier;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SectionAnalytiqueController extends Controller
{
    public function index(Request $request)
    {
        $companyId = Session::get('current_company_id') ?? auth()->user()->company_id;
        
        $query = SectionAnalytique::where('company_id', $companyId)->with('axe');
        
        if ($request->has('axe_id') && $request->axe_id != '') {
            $query->where('axe_id', $request->axe_id);
        }
        
        $sections = $query->get();
        $axes = AxeAnalytique::where('company_id', $companyId)->get();
        
        $totalSections = $sections->count();

        // Liste du N° compte analytique : le plan comptable, puis les numéros
        // de section déjà saisis hors plan comptable.
        $comptes = \App\Models\PlanComptable::where('company_id', $companyId)
            ->orderBy('numero_de_compte')
            ->get(['numero_de_compte', 'intitule']);
        $dejaListes = $comptes->pluck('numero_de_compte')->map(fn ($n) => SectionAnalytique::cleDeCorrespondance($n))->flip();
        $numerosLibres = SectionAnalytique::where('company_id', $companyId)
            ->orderBy('code')
            ->get(['code', 'libelle'])
            ->unique(fn ($s) => SectionAnalytique::cleDeCorrespondance($s->code))
            ->reject(fn ($s) => $dejaListes->has(SectionAnalytique::cleDeCorrespondance($s->code)))
            ->values();

        return view('analytique.sections.index', compact('sections', 'axes', 'totalSections', 'comptes', 'numerosLibres'));
    }

    /**
     * Crée la section dans un ou plusieurs axes (plans analytiques).
     *
     * Comme dans Sage, une section se reconnaît à son plan et à son numéro :
     * « 4 / BOUTI » et « 5 / BOUTI » sont deux sections distinctes. Le même
     * numéro peut donc servir dans plusieurs axes ; il est unique dans un axe.
     */
    public function store(Request $request)
    {
        $companyId = Session::get('current_company_id') ?? auth()->user()->company_id;

        // Formulaire : un numéro, un abrégé, un intitulé, et les axes cochés.
        if (!$request->filled('sections')) {
            $axeIds = $request->input('axe_ids', $request->filled('axe_id') ? [$request->input('axe_id')] : []);
            $request->merge(['sections' => collect((array) $axeIds)->mapWithKeys(fn ($id) => [
                $id => ['code' => $request->input('code'), 'abrege' => $request->input('abrege')],
            ])->all()]);
        }

        $request->validate([
            'sections' => 'required|array|min:1',
            'sections.*.code' => 'required|string|max:20',
            'sections.*.abrege' => 'nullable|string|max:50',
            'libelle' => 'required|string|max:255',
        ], [
            'sections.required' => 'Choisissez au moins un axe.',
            'sections.*.code.required' => 'Donnez le N° de compte analytique.',
        ]);

        $axes = AxeAnalytique::where('company_id', $companyId)
            ->whereIn('id', array_keys($request->sections))
            ->get()->keyBy('id');
        if ($axes->count() !== count($request->sections)) {
            return back()->withInput()->with('error', 'Axe analytique inconnu.');
        }

        $creees = [];
        $deja = [];
        foreach ($request->sections as $axeId => $saisie) {
            $code = trim($saisie['code']);
            $axe = $axes[$axeId];
            $nom = $axe->code . ' / ' . $code;

            if (SectionAnalytique::existeDansLAxe($companyId, $axeId, $code)) {
                $deja[] = $nom;
                continue;
            }

            SectionAnalytique::create([
                'axe_id' => $axeId,
                'code' => $code,
                'abrege' => !empty($saisie['abrege']) ? trim($saisie['abrege']) : null,
                'libelle' => $request->libelle,
                'company_id' => $companyId,
            ]);
            $creees[] = $nom;
        }

        if (!$creees) {
            return back()->withInput()->with('error', 'Section déjà présente : ' . implode(', ', $deja) . '.');
        }

        return redirect()->route('analytique.sections.index')->with('success', sprintf(
            'Section « %s » créée : %s.%s',
            $request->libelle,
            implode(', ', $creees),
            $deja ? ' Déjà présente : ' . implode(', ', $deja) . '.' : ''
        ));
    }

    /** Importe le plan analytique (4 colonnes) dans l'axe choisi. */
    public function import(Request $request, PlanAnalytiqueFichier $fichier)
    {
        $companyId = Session::get('current_company_id') ?? auth()->user()->company_id;

        if ($request->filled('axe_id') && !$request->filled('axe_ids')) {
            $request->merge(['axe_ids' => [$request->input('axe_id')]]);
        }
        $request->validate([
            'axe_ids' => 'nullable|array',
            'axe_ids.*' => [Rule::exists('axes_analytiques', 'id')->where('company_id', $companyId)],
            'fichier' => 'required|file|max:10240',
        ], [
            'fichier.required' => 'Choisissez le fichier du plan analytique.',
        ]);
        $extension = strtolower($request->file('fichier')->getClientOriginalExtension());
        if (!in_array($extension, ['xlsx', 'xls', 'csv', 'txt', 'prn', 'dat'], true)) {
            return back()->with('error', 'Le fichier doit être un Excel (.xlsx, .xls), un CSV ou un texte Sage (.txt).');
        }

        $bilan = $fichier->importer(
            $request->file('fichier')->getRealPath(),
            (int) $companyId,
            array_map('intval', (array) $request->input('axe_ids', [])),
            $request->file('fichier')->getClientOriginalName()
        );

        $message = sprintf('%d section(s) créée(s), %d mise(s) à jour.', $bilan['crees'], $bilan['modifiees']);
        if ($bilan['ignorees']) {
            $message .= sprintf(' %d ligne(s) ignorée(s).', $bilan['ignorees']);
        }

        return redirect()->route('analytique.sections.index')
            ->with($bilan['crees'] + $bilan['modifiees'] ? 'success' : 'error', $message)
            ->with('erreurs_import', array_slice($bilan['erreurs'], 0, 50));
    }

    /** Exporte le plan analytique au format d'import. */
    public function export(Request $request, PlanAnalytiqueFichier $fichier)
    {
        $companyId = Session::get('current_company_id') ?? auth()->user()->company_id;
        $axeId = $request->filled('axe_id')
            ? AxeAnalytique::where('company_id', $companyId)->findOrFail($request->axe_id)->id
            : null;

        $classeur = $fichier->exporter((int) $companyId, $axeId);
        $nom = 'plan_analytique_' . now()->format('Ymd') . '.xlsx';

        return response()->streamDownload(function () use ($classeur) {
            IOFactory::createWriter($classeur, 'Xlsx')->save('php://output');
        }, $nom, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Un modèle vide, avec l'en-tête et un exemple. */
    public function modele()
    {
        $classeur = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $feuille = $classeur->getActiveSheet();
        $feuille->fromArray([PlanAnalytiqueFichier::ENTETES, ['AX1', 'NORD', 'Département Nord', 'S01']], null, 'A1');
        $feuille->getStyle('A1:D1')->getFont()->setBold(true);

        return response()->streamDownload(function () use ($classeur) {
            IOFactory::createWriter($classeur, 'Xlsx')->save('php://output');
        }, 'modele_plan_analytique.xlsx');
    }

    public function update(Request $request, $id)
    {
        $companyId = Session::get('current_company_id') ?? auth()->user()->company_id;
        $section = SectionAnalytique::where('company_id', $companyId)->findOrFail($id);

        $request->validate([
            'axe_id' => ['required', Rule::exists('axes_analytiques', 'id')->where('company_id', $companyId)],
            'code' => 'required|string|max:20',
            'abrege' => 'nullable|string|max:50',
            'libelle' => 'required|string|max:255'
        ]);

        if (SectionAnalytique::existeDansLAxe($companyId, $request->axe_id, $request->code, $section->id)) {
            return redirect()->back()->with('error', "Le N° {$request->code} existe déjà dans cet axe.");
        }

        $section->update([
            'axe_id' => $request->axe_id,
            'code' => $request->code,
            'abrege' => $request->abrege ? trim($request->abrege) : null,
            'libelle' => $request->libelle
        ]);

        return redirect()->route('analytique.sections.index')->with('success', 'Section analytique mise à jour.');
    }

    public function destroy($id)
    {
        $companyId = Session::get('current_company_id') ?? auth()->user()->company_id;
        $section = SectionAnalytique::where('company_id', $companyId)->findOrFail($id);

        $hasVentilations = \App\Models\VentilationAnalytique::where('section_id', $id)->exists();
        $hasRules = \App\Models\RegleVentilation::where('section_id', $id)->exists();
        if ($hasVentilations || $hasRules) {
            return redirect()->back()->with('error', 'Cette section ne peut pas être supprimée car elle est utilisée dans des écritures analytiques ou des règles de ventilation.');
        }

        $section->delete();

        return redirect()->route('analytique.sections.index')->with('success', 'Section analytique supprimée.');
    }
}
