<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\ArchivedRecord;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\User;
use App\Services\Gouvernance\CascadeSuppression;
use App\Services\SuppressionTracee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Exercices comptables (anciennement « Comptabilités »).
 *
 * La liste vit dans l'onglet « Exercices comptables » de la page
 * Entreprises ; création et modification s'y font dans une fenêtre.
 */
class SuperAdminComptaController extends Controller
{
    /** Ancienne page « Comptabilités » : c'est désormais un onglet. */
    public function index()
    {
        return redirect()->route('superadmin.entreprises.index', ['onglet' => 'exercices']);
    }

    public function create()
    {
        return redirect()->route('superadmin.entreprises.index', ['onglet' => 'exercices', 'nouvel_exercice' => 1]);
    }

    /** La modification s'ouvre directement dans la fenêtre de l'onglet. */
    public function edit($id)
    {
        $exercice = ExerciceComptable::withoutGlobalScopes()->findOrFail($id);

        return redirect()->route('superadmin.entreprises.index', ['onglet' => 'exercices', 'modifier_exercice' => $exercice->id]);
    }

    private function regles(): array
    {
        return [[
            'company_id' => 'required|exists:companies,id',
            'user_id' => 'nullable|exists:users,id',
            'intitule' => 'required|string|max:255',
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after:date_debut',
        ], [
            'company_id.required' => "Choisissez l'entreprise.",
            'company_id.exists' => "Cette entreprise n'existe pas.",
            'intitule.required' => "L'intitulé de l'exercice est obligatoire.",
            'date_debut.required' => 'La date de début est obligatoire.',
            'date_debut.date' => "La date de début n'est pas valide.",
            'date_fin.required' => 'La date de fin est obligatoire.',
            'date_fin.date' => "La date de fin n'est pas valide.",
            'date_fin.after' => 'La date de fin doit être postérieure à la date de début.',
        ]];
    }

    /** Responsable par défaut : celui qui tient l'entreprise. */
    private function responsable(Company $company, ?int $userId): int
    {
        return $userId ?: (int) ($company->user_id ?: optional($company->admin_user)->id ?: auth()->id());
    }

    private function chevauche(int $companyId, string $debut, string $fin, ?int $sauf = null): bool
    {
        return ExerciceComptable::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->when($sauf, fn ($q) => $q->where('id', '!=', $sauf))
            ->whereDate('date_debut', '<=', $fin)
            ->whereDate('date_fin', '>=', $debut)
            ->exists();
    }

    private function reponse(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            session()->flash('success', $message);

            return response()->json(['ok' => true, 'message' => $message,
                'redirection' => route('superadmin.entreprises.index', ['onglet' => 'exercices'])]);
        }

        return redirect()->route('superadmin.entreprises.index', ['onglet' => 'exercices'])->with('success', $message);
    }

    public function store(Request $request)
    {
        [$regles, $messages] = $this->regles();
        $donnees = $request->validate($regles, $messages);

        $company = Company::findOrFail($donnees['company_id']);
        if ($this->chevauche($company->id, $donnees['date_debut'], $donnees['date_fin'])) {
            return $this->refus($request, 'date_debut', 'Cette période chevauche un exercice existant de cette entreprise.');
        }

        $exercice = new ExerciceComptable();
        $exercice->forceFill([
            'company_id' => $company->id,
            'user_id' => $this->responsable($company, $donnees['user_id'] ?? null),
            'intitule' => $donnees['intitule'],
            'date_debut' => $donnees['date_debut'],
            'date_fin' => $donnees['date_fin'],
            'nombre_journaux_saisis' => 0,
            'cloturer' => false,
        ])->save();

        if (method_exists($exercice, 'syncJournaux')) {
            try { $exercice->syncJournaux(); } catch (\Throwable $e) { /* sans journaux, l'exercice reste utilisable */ }
        }
        \App\Services\ExerciceActif::garantirParDefaut($company->id);

        return $this->reponse($request, "L'exercice « {$exercice->intitule} » de « {$company->company_name} » a été créé.");
    }

    public function update(Request $request, $id)
    {
        $exercice = ExerciceComptable::withoutGlobalScopes()->findOrFail($id);

        [$regles, $messages] = $this->regles();
        $donnees = $request->validate($regles, $messages);

        if ($this->chevauche((int) $donnees['company_id'], $donnees['date_debut'], $donnees['date_fin'], $exercice->id)) {
            return $this->refus($request, 'date_debut', 'Cette période chevauche un autre exercice de cette entreprise.');
        }

        $company = Company::findOrFail($donnees['company_id']);
        $exercice->forceFill([
            'company_id' => $company->id,
            'user_id' => $this->responsable($company, $donnees['user_id'] ?? $exercice->user_id),
            'intitule' => $donnees['intitule'],
            'date_debut' => $donnees['date_debut'],
            'date_fin' => $donnees['date_fin'],
            'cloturer' => $request->boolean('cloturer'),
        ])->save();

        return $this->reponse($request, "L'exercice « {$exercice->intitule} » a été mis à jour.");
    }

    private function refus(Request $request, string $champ, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'errors' => [$champ => [$message]]], 422);
        }

        return back()->withErrors([$champ => $message])->withInput();
    }

    /** Ce que la suppression de l'exercice emporterait. */
    public function apercuSuppression($id)
    {
        $exercice = ExerciceComptable::withoutGlobalScopes()->findOrFail($id);

        return response()->json(['cascade' => CascadeSuppression::pourExercice($exercice)]);
    }

    /**
     * Supprime un exercice : ses écritures passent d'abord par l'archive des
     * suppressions (une seule opération), puis la base emporte journaux de
     * saisie et rapprochements.
     */
    public function destroy(Request $request, $id)
    {
        $exercice = ExerciceComptable::withoutGlobalScopes()->findOrFail($id);
        $apercu = CascadeSuppression::pourExercice($exercice);

        if ($apercu['saisie'] !== null && trim((string) $request->input('confirmation')) !== $apercu['saisie']) {
            return back()->with('error', "Suppression annulée : saisissez exactement « {$apercu['saisie']} » pour confirmer.");
        }

        $nom = $apercu['objet'];
        $ecritures = 0;
        DB::transaction(function () use ($exercice, &$ecritures) {
            $lot = ArchivedRecord::nouveauLot();
            $ecritures = SuppressionTracee::supprimer(
                EcritureComptable::withoutGlobalScopes()->where('exercices_comptables_id', $exercice->id), $lot);
            $exercice->delete();
        });

        return redirect()->route('superadmin.entreprises.index', ['onglet' => 'exercices'])->with('success',
            "L'exercice « {$nom} » a été supprimé" . ($ecritures ? " ; {$ecritures} écriture(s) sont dans l'archive des suppressions." : '.'));
    }
}
