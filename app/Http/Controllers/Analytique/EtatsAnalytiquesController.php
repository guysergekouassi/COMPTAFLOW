<?php

namespace App\Http\Controllers\Analytique;

use App\Http\Controllers\Controller;
use App\Models\ExerciceComptable;
use App\Services\Analytique\EtatsAnalytiques;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * États analytiques : une page qui regroupe tous les états par onglets
 * (/analytique/etats), et chaque état sur sa propre page
 * (/analytique/etats/{etat}). Le PDF reprend l'écran, en couleur ou en noir
 * et blanc.
 */
class EtatsAnalytiquesController extends Controller
{
    public function __construct(private EtatsAnalytiques $etats)
    {
    }

    /** Page regroupée : l'état courant est choisi par l'onglet. */
    public function index(Request $request)
    {
        return view('analytique.etats.index', $this->donnees($request, $request->input('onglet'), true));
    }

    /** Un état sur sa propre page. */
    public function show(Request $request, string $etat)
    {
        abort_unless(isset(EtatsAnalytiques::ETATS[$etat]), 404);

        return view('analytique.etats.index', $this->donnees($request, $etat, false));
    }

    public function pdf(Request $request)
    {
        $d = $this->donnees($request, $request->input('etat'), false);
        $d['mono'] = $request->input('couleur') === 'nb';
        $paysage = $d['etat'] === 'exploitation';

        return \PDF::loadView('analytique.etats.pdf', $d)
            ->setPaper('a4', $paysage ? 'landscape' : 'portrait')
            ->download('etat_analytique_' . $d['etat'] . '_' . date('Ymd') . '.pdf');
    }

    private function donnees(Request $request, ?string $etat, bool $regroupe): array
    {
        $etat = isset(EtatsAnalytiques::ETATS[$etat]) ? $etat : 'balance';
        $companyId = (int) session('current_company_id', Auth::user()->company_id);

        $exerciceId = session('current_exercice_id');
        $exercice = $exerciceId ? ExerciceComptable::where('company_id', $companyId)->find($exerciceId) : null;
        $exercice ??= ExerciceComptable::where('company_id', $companyId)->where('is_active', 1)->first()
            ?? ExerciceComptable::where('company_id', $companyId)->orderByDesc('date_debut')->first();

        $axes = DB::table('axes_analytiques')->where('company_id', $companyId)->whereNull('deleted_at')
            ->orderBy('code')->get(['id', 'code', 'libelle']);
        $axe = $axes->firstWhere('id', (int) $request->input('axe_id')) ?? $axes->first();
        $sections = $axe
            ? DB::table('sections_analytiques')->where('company_id', $companyId)->where('axe_id', $axe->id)
                ->whereNull('deleted_at')->orderBy('code')->get(['id', 'code', 'libelle'])
            : collect();
        $section = $sections->firstWhere('id', (int) $request->input('section_id'));

        // Dates du filtre : une date invalide est refusée (et non une erreur 500).
        $request->validate(['date_debut' => 'nullable|date', 'date_fin' => 'nullable|date']);
        $filtres = array_filter($request->only(['date_debut', 'date_fin']));
        $detail = $request->boolean('detail');
        $r = $axe ? $this->etats->calculer($etat, $companyId, $exercice, (int) $axe->id, $section?->id, $filtres) : null;

        $nf = function ($v) {
            $v = round((float) $v);
            return $v == 0 ? '—' : ($v < 0 ? '-' : '') . number_format(abs($v), 0, ',', ' ');
        };

        return [
            'etat' => $etat, 'etats' => EtatsAnalytiques::ETATS, 'regroupe' => $regroupe,
            'exercice' => $exercice, 'axes' => $axes, 'axe' => $axe, 'sections' => $sections, 'section' => $section,
            'consolide' => $section === null, 'filtres' => $filtres, 'detail' => $detail, 'r' => $r, 'nf' => $nf,
        ];
    }
}
