<?php

namespace App\Http\Controllers;

use App\Models\PlanTiers;
use App\Support\PieceJustificative;
use Illuminate\Http\Request;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use App\Models\PlanComptable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;




class PlanComptableEcritureController extends Controller
{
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



        $query = EcritureComptable::where('company_id', $user->company_id)
            ->whereBetween('date', [$debutExercice, $finExercice]) // <-- Filtre sur l'année
            ->orderBy('created_at', 'desc');


        // Ajouter le filtre sur plan_comptable_id si fourni
        if (!empty($data['id_plan_comptable'])) {
            $query->where('plan_comptable_id', $data['id_plan_comptable']);
        }

        // Cloner la requête pour la somme
        $queryForSum = clone $query;

        $ecritures = $query->with(['planComptable', 'planTiers', 'codeJournal'])->get();

        $totalDebit = $queryForSum->sum('debit');
        $totalCredit = $queryForSum->sum('credit');

        $solde = $totalDebit - $totalCredit;

        return view('plan_comptable_ecritures', compact(
            'data',
            'ecritures',
            'totalDebit',
            'totalCredit',
            'debutExercice',
            'finExercice',
            'solde' 
        ));
    }


    public function update(Request $request, $id)
    {
        // dd($request->all());

        // Ligne et comptes de la société consultée uniquement : une ligne d'un
        // autre dossier répond 404, un compte d'un autre dossier est refusé.
        $companyId = \App\Support\ReferentielSociete::courante();
        $ecriture = EcritureComptable::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'description_operation' => 'required|string|max:255',
            'reference_piece' => 'nullable|string|max:255',
            'compte_general' => ['required', \App\Support\ReferentielSociete::compte($companyId)],
            'plan_tiers_id' => ['nullable', \App\Support\ReferentielSociete::tiers($companyId)],
            'plan_analytique' => 'required|in:0,1',
            'debit' => 'nullable|numeric|min:0',
            'credit' => 'nullable|numeric|min:0',
            'piece_justificatif' => PieceJustificative::regle(),
        ], [
            'compte_general.exists' => "Ce compte n'appartient pas à la société.",
            'plan_tiers_id.exists' => "Ce tiers n'appartient pas à la société.",
        ] + PieceJustificative::messages());

        // Contrôle commun : exercice ouvert, 2 décimales, pièce équilibrée.
        $erreurControle = \App\Services\ControleEcriture::erreurModificationLigne($ecriture, [
            'date' => null,
            'debit' => $request->input('debit'),
            'credit' => $request->input('credit'),
            'plan_comptable_id' => $request->input('compte_general'),
        ]);
        if ($erreurControle) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $erreurControle], 422)
                : redirect()->back()->withErrors(['ecriture' => $erreurControle])->with('error', $erreurControle)->withInput();
        }

        try {

            $ecriture->description_operation = $request->description_operation;
            $ecriture->reference_piece = $request->reference_piece;
            $ecriture->plan_comptable_id = $request->compte_general;
            $ecriture->plan_tiers_id = $request->plan_tiers_id;
            $ecriture->plan_analytique = $request->plan_analytique;
            $ecriture->debit = $request->debit;
            $ecriture->credit = $request->credit;

            $message = 'Écriture mise à jour avec succès.';

            // Nouvelle pièce : PDF ou image (validé plus haut), rangée hors du
            // dossier public sous un nom aléatoire, servie par la route authentifiée.
            if ($request->hasFile('piece_justificatif')) {
                $ecriture->piece_justificatif = PieceJustificative::ranger(
                    $request->file('piece_justificatif'), (int) $ecriture->company_id);
                $message = 'Écriture mise à jour avec une nouvelle pièce justificative.';
            }

            $ecriture->save();

            return redirect()->back()->with('success', $message);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour de l\'écriture : ' . $e->getMessage());

            return redirect()->back()->with('error', 'Une erreur est survenue : ' . $e->getMessage());
        }
    }







}
