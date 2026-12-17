<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ComptaDashboardController;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\TableauDeBordService;

class PerformanceController extends Controller
{
    public function index(TableauDeBordService $service)
    {
        $user = auth()->user();
        $companyId = (int) session('current_company_id', $user->company_id);
        $exercice = ComptaDashboardController::exerciceActif($companyId);

        return view('admin.performance.index', array_merge(
            $service->calculer($companyId, $exercice),
            [
                'currentCompany' => Company::find($companyId),
                'exerciceEnCours' => $exercice,
                'mode' => 'admin',
            ]
        ));
    }
}
