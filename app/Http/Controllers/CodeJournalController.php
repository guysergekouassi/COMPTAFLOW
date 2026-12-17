<?php

namespace App\Http\Controllers;

use App\Models\CodeJournal;
use App\Models\PlanComptable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\tresoreries\Tresoreries;
use App\Traits\ManagesCompany;
class CodeJournalController extends Controller
{
    use ManagesCompany;

    public function store(Request $request)
    {
        $digits = auth()->user()->company->journal_code_digits ?? 4;
        
        $request->validate([
            'code_journal' => ['required', 'string', 'max:'.$digits, 'regex:/^[A-Z0-9]{1,'.$digits.'}$/'],
            'intitule' => 'required|string|max:255',
            'traitement_analytique' => 'required|in:oui,non',
            'type' => 'nullable|string',
            'compte_de_contrepartie' => 'nullable|string',
            'rapprochement_sur' => 'nullable|in:Manuel,Automatique',
            'poste_tresorerie' => 'nullable|string',
        ], [
            'code_journal.regex' => "Le code journal doit contenir entre 1 et $digits caractères alphanumériques en majuscules",
            'code_journal.max' => "Le code journal ne peut pas dépasser $digits caractères"
        ]);

        try {
            $user             = Auth::user();
            $currentCompanyId = session('current_company_id', $user->company_id);

            $existing = CodeJournal::where('company_id', $currentCompanyId)
                ->where('code_journal', strtoupper($request->code_journal))
                ->first();

            if ($existing) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ce code journal existe déjà pour votre entreprise.'
                ], 422);
            }

            $intitule_formate = ucfirst(strtolower($request->intitule));

            $compteId = null;
            if ($request->compte_de_contrepartie) {
                $compteId = PlanComptable::where('company_id', $currentCompanyId)
                    ->where('numero_de_compte', $request->compte_de_contrepartie)
                    ->value('id');
            }

            $posteTresorerie = $request->poste_tresorerie_autre ?: $request->poste_tresorerie;

            $journal = CodeJournal::create([
                'code_journal' => strtoupper($request->code_journal),
                'intitule' => $intitule_formate,
                'traitement_analytique' => $request->traitement_analytique === 'oui' ? 1 : 0,
                'type' => $request->type,
                'compte_de_tresorerie' => $compteId,
                'compte_de_contrepartie' => $request->compte_de_contrepartie,
                'rapprochement_sur' => $request->rapprochement_sur,
                'poste_tresorerie' => $posteTresorerie,
                'user_id' => $user->id,
                'company_id' => $currentCompanyId,
            ]);

            // Si c'est un journal de trésorerie, créer/mettre à jour l'entrée dans la table tresoreries
            if ($request->type === 'Tresorerie') {
                $categorie = Tresoreries::where('poste_tresorerie', $posteTresorerie)
                    ->whereNotNull('categorie')
                    ->value('categorie');

                Tresoreries::updateOrCreate(
                    ['code_journal' => strtoupper($request->code_journal)],
                    [
                        'intitule'               => $intitule_formate,
                        'compte_de_contrepartie' => $compteId,
                        'poste_tresorerie'       => $posteTresorerie,
                        'categorie'              => $categorie,
                        'user_id'                => $user->id,
                        'company_id'             => $currentCompanyId,
                    ]
                );
            }

            // Pour l'affichage AJAX sans rechargement
            $journal->code_tresorerie_display = $journal->compte_de_contrepartie; 

            return response()->json([
                'success' => true,
                'message' => 'Code journal enregistré avec succès',
                'journal' => $journal
            ]);
        } catch (\Exception $e) {
            \Log::error('Erreur store journal: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue : ' . $e->getMessage()
            ], 500);
        }
    }



    public function update(Request $request, $id)
    {
        $digits = auth()->user()->company->journal_code_digits ?? 4;

        $validated = $request->validate([
            'code_journal' => ['required', 'string', 'max:'.$digits, 'regex:/^[A-Z0-9]{1,'.$digits.'}$/'],
            'intitule' => 'required|string|max:255',
            'traitement_analytique' => 'nullable|in:0,1',
            'type' => 'nullable|string',
            'compte_de_contrepartie' => 'nullable|string',
            'compte_de_tresorerie' => ['nullable', \App\Support\ReferentielSociete::compte(\App\Support\ReferentielSociete::courante())],
            'poste_tresorerie' => 'nullable|string',
            'rapprochement_sur' => 'nullable|in:Manuel,Automatique',
        ], [
            'code_journal.regex' => "Le code journal doit contenir entre 1 et $digits caractères alphanumériques en majuscules",
            'code_journal.max' => "Le code journal ne peut pas dépasser $digits caractères"
        ]);

        try {
            $user = Auth::user();
            $companyId = session('current_company_id', $user->company_id);
            $journal = CodeJournal::where('company_id', $companyId)->findOrFail($id);
            
            // Unicité
            $exists = CodeJournal::where('company_id', $journal->company_id)
                ->where('code_journal', strtoupper($request->code_journal))
                ->where('id', '!=', $id)
                ->exists();

            if ($exists) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ce code journal existe déjà pour votre entreprise.'
                ], 422);
            }
            
            $posteTresorerie = $request->poste_tresorerie_autre ?: $request->poste_tresorerie;
            $compteId = null;
            if ($request->compte_de_contrepartie) {
                $compteId = PlanComptable::where('company_id', $journal->company_id)
                    ->where('numero_de_compte', $request->compte_de_contrepartie)
                    ->value('id');
            }
            $validated['poste_tresorerie'] = $posteTresorerie;
            $validated['compte_de_tresorerie'] = $compteId;

            $journal->update($validated);

            // Si c'est un journal de trésorerie, créer/mettre à jour l'entrée dans la table tresoreries
            if ($journal->type === 'Tresorerie') {
                $tresorerie = Tresoreries::where('code_journal', $journal->code_journal)->first();
                
                $data = [
                    'code_journal' => $journal->code_journal,
                    'intitule' => $journal->intitule,
                    'compte_de_contrepartie' => $compteId,
                    'poste_tresorerie' => $posteTresorerie,
                    'company_id' => $this->getCurrentCompanyId(),
                ];
                
                if ($tresorerie) {
                    $tresorerie->update($data);
                } else {
                    Tresoreries::create($data);
                }
            }

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Code journal mis à jour avec succès.'
                ]);
            }

            return redirect()->back()->with('success', 'Code journal mis à jour avec succès.');
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Une erreur est survenue : ' . $e->getMessage()
                ], 500);
            }
            return redirect()->back()->withInput()->with('error', 'Une erreur est survenue : ' . $e->getMessage());
        }
    }





    public function destroy($id)
    {
        try {
            $user = Auth::user();
            $companyId = session('current_company_id', $user->company_id);
            $journal = CodeJournal::where('company_id', $companyId)->findOrFail($id);

            $utilise = \App\Models\EcritureComptable::where('company_id', $companyId)
                ->where('code_journal_id', $id)
                ->exists();

            if ($utilise) {
                return redirect()->back()->with('error', 'Impossible de supprimer ce journal car il contient des écritures. Veuillez supprimer toutes les écritures associées avant de tenter la suppression.');
            }

            $journal->delete();

            return redirect()->back()->with('success', 'Code journal supprimé avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Une erreur est survenue lors de la suppression : ' . $e->getMessage());
        }
    }

    public function getCompteTreso($id)
    {
        try {
            $user = Auth::user();
            $companyId = session('current_company_id', $user->company_id);
            $journal = CodeJournal::where('company_id', $companyId)->find($id);
            if (!$journal) {
                return response()->json(['success' => false, 'message' => 'Journal non trouvé'], 404);
            }

            $compte = $journal->account; // Relation belongsTo PlanComptable
            if (!$compte) {
                return response()->json(['success' => false, 'message' => 'Aucun compte de trésorerie associé'], 404);
            }

            return response()->json([
                'success' => true,
                'compte' => $compte
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function getNextSequentialCode(Request $request)
    {
        try {
            $prefix = strtoupper($request->prefix);
            $user = Auth::user();
            $companyId = session('current_company_id', $user->company_id);
            $company = \App\Models\Company::findOrFail($companyId);
            $digits = $company->journal_code_digits ?? 4;

            // Chercher les codes existants qui commencent par le préfixe dans les deux tables
            $codesInJournals = CodeJournal::where('company_id', $companyId)
                ->where('code_journal', 'LIKE', $prefix . '%')
                ->pluck('code_journal')
                ->toArray();

            $codesInTresorerie = Tresoreries::where('company_id', $companyId)
                ->where('code_journal', 'LIKE', $prefix . '%')
                ->pluck('code_journal')
                ->toArray();

            $codes = array_unique(array_merge($codesInJournals, $codesInTresorerie));

            $maxNum = 0;
            foreach ($codes as $code) {
                // Extraire la partie numérique après le préfixe
                $suffix = substr($code, strlen($prefix));
                if (is_numeric($suffix)) {
                    $maxNum = max($maxNum, (int)$suffix);
                }
            }

            $nextNum = $maxNum + 1;
            
            $numStr = (string)$nextNum;
            $numLen = strlen($numStr);
            
            if ($numLen >= $digits) {
                // Le nombre à lui seul prend toute la place
                $nextCode = substr($numStr, -$digits);
            } else {
                // On garde la partie du préfixe qui rentre
                $maxPrefixLen = $digits - $numLen;
                $actualPrefix = substr($prefix, 0, $maxPrefixLen);
                
                // Si le préfixe original était plus court que l'espace max, on pad avec des 0
                $nextCode = $actualPrefix . str_pad($numStr, $digits - strlen($actualPrefix), '0', STR_PAD_LEFT);
            }

            return response()->json([
                'success' => true,
                'code' => $nextCode
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
