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

        return view('analytique.sections.index', compact('sections', 'axes', 'totalSections'));
    }

    /**
     * Crée une section, dans un ou plusieurs axes à la fois.
     *
     * Une même section (même code, même nom) peut servir à plusieurs axes :
     * elle est posée dans chacun. La ventilation se fait axe par axe, chacun à
     * 100 % : chaque axe garde donc sa propre fiche de la section.
     */
    public function store(Request $request)
    {
        $companyId = Session::get('current_company_id') ?? auth()->user()->company_id;

        // L'ancien formulaire envoyait un seul axe_id : on l'accepte encore.
        if (!$request->filled('axe_ids') && $request->filled('axe_id')) {
            $request->merge(['axe_ids' => [$request->input('axe_id')]]);
        }

        $request->validate([
            'axe_ids' => 'required|array|min:1',
            'axe_ids.*' => [Rule::exists('axes_analytiques', 'id')->where('company_id', $companyId)],
            'code' => 'required|string|max:20',
            'abrege' => 'nullable|string|max:50',
            'libelle' => 'required|string|max:255'
        ], [
            'axe_ids.required' => 'Choisissez au moins un axe.',
        ]);

        $cle = SectionAnalytique::cleDeCorrespondance($request->code);
        $creees = [];
        $deja = [];

        foreach (array_unique($request->axe_ids) as $axeId) {
            $axe = AxeAnalytique::find($axeId);
            $existe = SectionAnalytique::where('company_id', $companyId)
                ->where('axe_id', $axeId)
                ->get(['code'])
                ->contains(fn ($s) => SectionAnalytique::cleDeCorrespondance($s->code) === $cle);

            if ($existe) {
                $deja[] = $axe->libelle;
                continue;
            }

            SectionAnalytique::create([
                'axe_id' => $axeId,
                'code' => trim($request->code),
                'abrege' => $request->abrege ? trim($request->abrege) : null,
                'libelle' => $request->libelle,
                'company_id' => $companyId
            ]);
            $creees[] = $axe->libelle;
        }

        if (!$creees) {
            return redirect()->back()->with('error', 'Cette section existe déjà dans : ' . implode(', ', $deja) . '.');
        }

        return redirect()->route('analytique.sections.index')->with('success', sprintf(
            'Section %s créée dans %s.%s',
            $request->code,
            implode(', ', $creees),
            $deja ? ' Déjà présente dans : ' . implode(', ', $deja) . '.' : ''
        ));
    }

    /** Importe le plan analytique (4 colonnes) dans l'axe choisi. */
    public function import(Request $request, PlanAnalytiqueFichier $fichier)
    {
        $companyId = Session::get('current_company_id') ?? auth()->user()->company_id;

        $request->validate([
            'axe_id' => ['nullable', Rule::exists('axes_analytiques', 'id')->where('company_id', $companyId)],
            'fichier' => 'required|file|mimes:xlsx,xls,csv,txt|max:10240',
        ], [
            'fichier.required' => 'Choisissez le fichier du plan analytique.',
            'fichier.mimes' => 'Le fichier doit être un Excel (.xlsx, .xls) ou un CSV.',
        ]);

        $bilan = $fichier->importer(
            $request->file('fichier')->getRealPath(),
            (int) $companyId,
            $request->axe_id ? (int) $request->axe_id : null
        );

        $message = sprintf('%d section(s) créée(s), %d mise(s) à jour.', $bilan['crees'], $bilan['modifiees']);
        if ($bilan['ignorees']) {
            $message .= sprintf(' %d ligne(s) ignorée(s).', $bilan['ignorees']);
        }

        return redirect()->route('analytique.sections.index', array_filter(['axe_id' => $request->axe_id]))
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

        // Check uniqueness excluding current
        $exists = SectionAnalytique::where('company_id', $companyId)
            ->where('axe_id', $request->axe_id)
            ->where('code', $request->code)
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            return redirect()->back()->with('error', 'Une section avec ce code existe déjà dans cet axe.');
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
