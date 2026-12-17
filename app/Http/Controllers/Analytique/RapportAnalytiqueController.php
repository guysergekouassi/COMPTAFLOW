<?php

namespace App\Http\Controllers\Analytique;

use App\Http\Controllers\Controller;
use App\Models\ExerciceComptable;
use App\Services\Analytique\RapportAnalytique;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Rapport analytique : le compte d'exploitation par axe puis par section, en
 * trois affichages au choix (A grand tableau, B compact tous axes, C tableau
 * de bord). Le PDF reprend l'affichage et le mode couleur / noir et blanc.
 */
class RapportAnalytiqueController extends Controller
{
    /** Couleurs d'identité des sections (validées daltonisme) ; au-delà, gris neutre. */
    public const COULEURS = ['#2563eb', '#0d9488', '#d97706', '#9333ea', '#db2777', '#0891b2', '#65a30d', '#475569'];

    public function __construct(private RapportAnalytique $rapport)
    {
    }

    public function index(Request $request)
    {
        return view('analytique.rapport.index', $this->donnees($request));
    }

    public function pdf(Request $request)
    {
        $d = $this->donnees($request);
        $d['mono'] = $request->input('couleur') === 'nb';

        $pdf = \PDF::loadView('analytique.rapport.pdf', $d)->setPaper('a4', 'landscape');

        return $pdf->download('rapport_analytique_' . $d['vue'] . '_' . date('Ymd') . '.pdf');
    }

    private function donnees(Request $request): array
    {
        $companyId = (int) session('current_company_id', Auth::user()->company_id);

        $exerciceId = session('current_exercice_id');
        $exercice = $exerciceId
            ? ExerciceComptable::where('company_id', $companyId)->find($exerciceId)
            : null;
        $exercice ??= ExerciceComptable::where('company_id', $companyId)->where('is_active', 1)->first()
            ?? ExerciceComptable::where('company_id', $companyId)->orderByDesc('date_debut')->first();

        // Dates du filtre : une date invalide est refusée (et non une erreur 500).
        $request->validate(['date_debut' => 'nullable|date', 'date_fin' => 'nullable|date']);
        $filtres = array_filter($request->only(['date_debut', 'date_fin']));
        $calcul = $this->rapport->calculer($companyId, $exercice?->id, $filtres);
        $axes = $calcul['axes'];

        $vue = in_array($request->input('vue'), ['a', 'b', 'c'], true) ? $request->input('vue') : 'a';
        $axe = collect($axes)->firstWhere('id', (int) $request->input('axe_id'))
            ?? collect($axes)->first(fn ($a) => $a['ventile'])
            ?? ($axes[0] ?? null);

        $couleurs = [];
        foreach ($axes as $a) {
            foreach ($a['sections'] as $i => $s) {
                $couleurs[$s['id']] = self::COULEURS[$i] ?? '#94a3b8';
            }
        }

        $nf = function ($v) {
            $v = round((float) $v);
            return $v == 0 ? '—' : ($v < 0 ? '-' : '') . number_format(abs($v), 0, ',', ' ');
        };

        return compact('axes', 'axe', 'vue', 'couleurs', 'exercice', 'filtres', 'nf');
    }
}
