<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\ImportStaging;
use App\Services\Import\AnnulationImport;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Gouvernance › Annulation d'imports : retirer les écritures d'un ou plusieurs
 * imports validés, sans toucher à ce qui existait avant.
 */
class AnnulationImportController extends Controller
{
    private function entrepriseId(): ?int
    {
        $id = session('current_company_id', Auth::user()->company_id);

        return $id ? (int) $id : null;
    }

    public function index(Request $request)
    {
        $entrepriseId = $this->entrepriseId();
        $company = Company::find($entrepriseId);

        $imports = ImportStaging::with('user')
            ->where('company_id', $entrepriseId)
            ->whereIn('status', ['committed', 'annule'])
            ->whereNotIn('type', AnnulationImport::SANS_ECRITURES)
            ->orderByDesc('updated_at')
            ->select(['id', 'company_id', 'user_id', 'exercice_id', 'type', 'file_name', 'status', 'metadata', 'error_log', 'created_at', 'updated_at'])
            ->paginate(25);

        // Les imports validés en même temps se retrouvent ensemble : on le
        // signale sur chaque ligne pour qu'on les coche ensemble.
        $avec = [];
        foreach ($imports as $import) {
            if ($import->status === 'committed') {
                $avec[$import->id] = AnnulationImport::validesEnMemeTemps(collect([$import]));
            }
        }

        return view('admin.imports_annulation.index', compact('company', 'imports', 'avec'));
    }

    public function apercu(Request $request)
    {
        return response()->json(AnnulationImport::apercu($this->choisis($request)));
    }

    public function annuler(Request $request)
    {
        $imports = $this->choisis($request);
        try {
            $fait = AnnulationImport::annuler($imports, Auth::id());
        } catch (\Throwable $e) {
            return back()->with('error', 'Annulation impossible : ' . $e->getMessage());
        }

        return back()->with('success', sprintf(
            'Import n° %s annulé : %s écriture(s) et %s ventilation(s) retirée(s). Les écritures enregistrées avant sont intactes.',
            implode(', ', $fait['imports']),
            number_format($fait['retirees'], 0, ',', ' '),
            number_format($fait['ventilations'], 0, ',', ' ')
        ));
    }

    /** Les imports cochés, limités à l'entreprise ouverte. */
    private function choisis(Request $request): Collection
    {
        $ids = array_values(array_filter(array_map('intval', (array) $request->input('imports', []))));

        return ImportStaging::where('company_id', $this->entrepriseId())
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get();
    }
}
