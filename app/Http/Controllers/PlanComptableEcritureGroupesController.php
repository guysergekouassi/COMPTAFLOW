<?php

namespace App\Http\Controllers;

use App\Models\JournalSaisi;
use App\Models\PlanTiers;
use Illuminate\Http\Request;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use App\Models\PlanComptable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;




class PlanComptableEcritureGroupesController extends Controller
{
    use \App\Traits\MetAJourDesLignesSousControle;



    //
    public function index(Request $request)
    {
        // dd($request->all());
        $user = Auth::user();
        $data = $request->all();

        // Année en cours
        $anneeEnCours = date('Y');
        $debutExercice = $request->input('date_debut') ?? date('Y') . '-01-01';
        $finExercice = $request->input('date_fin') ?? date('Y') . '-12-31';

        $plansComptables = PlanComptable::where('company_id', $user->company_id)
            ->select('id', 'numero_de_compte', 'intitule')
            ->get();

        $plansTiers = PlanTiers::where('company_id', $user->company_id)
            ->select('id', 'numero_de_tiers', 'intitule')
            ->get();

        $JournauxSaisi = JournalSaisi::where('company_id', $user->company_id)
            ->select('id', 'annee', 'mois', 'code_journals_id')
            ->get();



        $query = EcritureComptable::where('company_id', $user->company_id)
            ->whereBetween('date', [$debutExercice, $finExercice]) // <-- Filtre sur l'année
            ->orderBy('created_at', 'desc');

        // ⚠️ Ajout du filtre n_saisie
        if (!empty($data['n_saisie'])) {
            $query->where('n_saisie', $data['n_saisie']);
        }


        // Ajouter le filtre sur plan_comptable_id si fourni
        if (!empty($data['id_plan_comptable'])) {
            $query->where('plan_comptable_id', $data['id_plan_comptable']);
        }

        // Cloner la requête pour la somme
        $queryForSum = clone $query;

        $ecritures = $query->with(['planComptable', 'planTiers', 'codeJournal', 'JournauxSaisis'])->get();

        $totalDebit = $queryForSum->sum('debit');
        $totalCredit = $queryForSum->sum('credit');

        return view('plan_comptable_ecritures_groupes', compact(
            'data',
            'ecritures',
            'totalDebit',
            'totalCredit',
            'debutExercice',
            'finExercice',
            'plansTiers',
            'plansComptables',
            'JournauxSaisi'
        ));
    }

    // miseAJourMassive : voir App\Traits\MetAJourDesLignesSousControle
    // (contrôle commun des écritures).
}
