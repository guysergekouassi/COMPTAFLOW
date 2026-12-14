<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\User;
use App\Services\Rattachements;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Gouvernance › Entreprises.
 *
 * Une seule page, deux onglets : les entreprises, et leurs exercices
 * comptables (anciennement « Comptabilités »). Les modifications s'ouvrent
 * dans une grande fenêtre ; les suppressions passent par une carte qui
 * annonce la cascade.
 */
class SuperAdminEntrepriseController extends Controller
{
    public const FORMES_JURIDIQUES = ['SARL', 'SARLU', 'SA', 'SAS', 'SASU', 'SNC', 'SCS', 'GIE', 'EI', 'Association', 'ONG', 'Autre'];

    public const REGIMES = ['RNI' => 'Réel normal (RNI)', 'RSI' => 'Réel simplifié (RSI)', 'TEE' => "Taxe d'État de l'entreprenant (TEE)", 'RME' => 'Microentreprise (RME)'];

    public function index(Request $request)
    {
        $onglet = $request->query('onglet') === 'exercices' ? 'exercices' : 'entreprises';

        $entreprises = Company::with(['parent:id,company_name', 'admin:id,name,last_name,email_adresse'])
            ->orderBy('company_name')
            ->get();

        $personnes = Rattachements::personnesDePlusieurs($entreprises);

        $nbExercices = ExerciceComptable::withoutGlobalScopes()
            ->selectRaw('company_id, COUNT(*) as n')->groupBy('company_id')->pluck('n', 'company_id');
        $nbEcritures = EcritureComptable::withoutGlobalScopes()
            ->selectRaw('company_id, COUNT(*) as n')->groupBy('company_id')->pluck('n', 'company_id');

        $exercices = ExerciceComptable::withoutGlobalScopes()
            ->with(['company' => fn ($q) => $q->withoutGlobalScopes()->select('id', 'company_name'), 'user:id,name,last_name,email_adresse'])
            ->whereIn('company_id', $entreprises->pluck('id'))
            ->orderByDesc('date_debut')
            ->get();
        $ecrituresParExercice = EcritureComptable::withoutGlobalScopes()
            ->selectRaw('exercices_comptables_id, COUNT(*) as n')
            ->whereNotNull('exercices_comptables_id')
            ->groupBy('exercices_comptables_id')->pluck('n', 'exercices_comptables_id');

        $utilisateurs = User::where(fn ($q) => $q->whereNull('role')->orWhere('role', '!=', 'super_admin'))
            ->orderBy('name')->get(['id', 'name', 'last_name', 'email_adresse', 'company_id']);

        $kpi = [
            'entreprises' => $entreprises->count(),
            'actives' => $entreprises->where('is_active', true)->where('is_blocked', '!=', true)->count(),
            'exercices' => $exercices->count(),
            'ouverts' => $exercices->where('cloturer', false)->count(),
            'corbeille' => Company::onlyTrashed()->count(),
        ];

        return view('superadmin.gouvernance.entreprises', [
            'titre' => 'Entreprises',
            'onglet' => $onglet,
            'entreprises' => $entreprises,
            'personnes' => $personnes,
            'nbExercices' => $nbExercices,
            'nbEcritures' => $nbEcritures,
            'exercices' => $exercices,
            'ecrituresParExercice' => $ecrituresParExercice,
            'utilisateurs' => $utilisateurs,
            'kpi' => $kpi,
            'formes' => self::FORMES_JURIDIQUES,
            'regimes' => self::REGIMES,
            'aOuvrir' => [
                'entreprise' => $request->integer('modifier') ?: null,
                'exercice' => $request->integer('modifier_exercice') ?: null,
                'nouvelExercice' => $request->boolean('nouvel_exercice'),
            ],
        ]);
    }
}
