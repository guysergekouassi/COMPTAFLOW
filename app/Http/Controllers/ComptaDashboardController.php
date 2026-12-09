<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\ExerciceComptable;
use App\Services\TableauDeBordService;

class ComptaDashboardController extends Controller
{
    public function index(TableauDeBordService $service)
    {
        $user = auth()->user();
        abort_unless($user, 403);

        $companyId = (int) session('current_company_id', $user->company_id);
        $exercice = self::exerciceActif($companyId);

        return view('comptable.comptdashboard', array_merge(
            $service->calculer($companyId, $exercice, $user->id),
            [
                'currentCompany' => Company::find($companyId),
                'exerciceEnCours' => $exercice,
                'mode' => 'perso',
            ]
        ));
    }

    /** Exercice résolu par le middleware, à défaut l'exercice actif ou le dernier ouvert. */
    public static function exerciceActif(int $companyId): ?ExerciceComptable
    {
        $id = session('exercice_actif_id') ?? session('current_exercice_id');

        return ($id ? ExerciceComptable::where('company_id', $companyId)->find($id) : null)
            ?? ExerciceComptable::where('company_id', $companyId)->where('is_active', 1)->first()
            ?? ExerciceComptable::where('company_id', $companyId)->where('cloturer', 0)->orderByDesc('date_debut')->first()
            ?? ExerciceComptable::where('company_id', $companyId)->orderByDesc('date_debut')->first();
    }
}
