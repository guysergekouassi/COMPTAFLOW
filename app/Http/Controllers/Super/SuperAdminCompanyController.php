<?php

namespace App\Http\Controllers\Super; // CORRECT NAMESPACE

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Company;
use App\Http\Controllers\UserController; // Import Controller from Root
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use App\Models\TreasuryCategory;

class SuperAdminCompanyController extends Controller
{
    public function toggleStatus(Company $company)
    {
        $company->is_active = !$company->is_active;
        $company->save();

        // 1. Cascade aux utilisateurs de la compagnie elle-même
        User::where('company_id', $company->id)->update([
            'is_active' => $company->is_active
        ]);

        // 2. Cascade aux sous-compagnies (si c'est une mère)
        if (!$company->parent_company_id) {
            $childrenIds = Company::where('parent_company_id', $company->id)->pluck('id');
            
            // Bloquer toutes les sous-compagnies
            Company::whereIn('id', $childrenIds)->update(['is_active' => $company->is_active]);

            // Bloquer tous les utilisateurs de toutes les sous-compagnies
            User::whereIn('company_id', $childrenIds)->update(['is_active' => $company->is_active]);
        }

        $status = $company->is_active ? 'activée' : 'désactivée';
        return back()->with('success', "La compagnie **{$company->company_name}** et toutes ses dépendances ont été {$status} avec succès.");
    }


    /**
     * Ce que la suppression d'une entreprise va emporter.
     *
     * Sert a l'ecran de confirmation : on annonce avant, on n'explique pas
     * apres. Les comptes utilisateurs n'y figurent pas — ils survivent.
     *
     * @return array<string, mixed>
     */
    public function apercuSuppression(Company $company)
    {
        $ids = Company::where('id', $company->id)
            ->orWhere('parent_company_id', $company->id)
            ->pluck('id');

        return response()->json([
            'entreprise' => $company->company_name,
            'filiales' => max(0, $ids->count() - 1),
            'ecritures' => \App\Models\EcritureComptable::whereIn('company_id', $ids)->count(),
            'exercices' => \App\Models\ExerciceComptable::whereIn('company_id', $ids)->count(),
            'journaux' => \App\Models\CodeJournal::whereIn('company_id', $ids)->count(),
            'comptes' => \App\Models\PlanComptable::whereIn('company_id', $ids)->count(),
            'utilisateurs' => User::whereIn('company_id', $ids)->count(),
            'cascade' => \App\Services\Gouvernance\CascadeSuppression::pourEntreprise($company),
        ]);
    }

    public function destroy(Company $company)
    {
        DB::beginTransaction();
        try {
            $ids = Company::where('id', $company->id)
                ->orWhere('parent_company_id', $company->id)
                ->pluck('id');

            $nom = $company->company_name;
            $compte = \App\Models\EcritureComptable::whereIn('company_id', $ids)->count();

            // Les COMPTES UTILISATEURS survivent a l'entreprise.
            //
            // La suppression les emportait : un collaborateur qui travaillait
            // sur plusieurs dossiers perdait son acces a tous parce qu'un seul
            // avait ete ferme. On coupe seulement le rattachement.
            $liberes = User::whereIn('company_id', $ids)->update(['company_id' => null]);
            DB::table('company_user')->whereIn('company_id', $ids)->delete();

            // La comptabilite RESTE EN PLACE. L'entreprise part en corbeille :
            // elle disparait de toutes les listes, mais trente jours durant on
            // peut la remettre — une erreur de clic ne coute plus une
            // comptabilite entiere.
            Company::whereIn('id', $ids)->delete();

            DB::commit();

            return back()->with('success', sprintf(
                '« %s » est en corbeille avec sa comptabilite (%s ecriture(s)). '
                . 'Recuperable %d jours. %d compte(s) utilisateur conserves.',
                $nom, number_format($compte, 0, ',', ' '), Company::CORBEILLE_JOURS, $liberes
            ));
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Erreur lors de la suppression : ' . $e->getMessage());
        }
    }

    /**
     * La corbeille : ce qui a ete supprime et reste recuperable.
     */
    public function corbeille()
    {
        $entreprises = Company::onlyTrashed()
            ->orderByDesc('deleted_at')
            ->get()
            ->map(function ($c) {
                $reste = Company::CORBEILLE_JOURS - $c->deleted_at->diffInDays(now());

                return [
                    'modele' => $c,
                    'ecritures' => \App\Models\EcritureComptable::where('company_id', $c->id)->count(),
                    'exercices' => \App\Models\ExerciceComptable::where('company_id', $c->id)->count(),
                    'jours_restants' => max(0, (int) $reste),
                    'expire_le' => $c->deleted_at->copy()->addDays(Company::CORBEILLE_JOURS),
                ];
            });

        return view('superadmin.corbeille', compact('entreprises'));
    }

    /**
     * Remet une entreprise en place, avec sa comptabilite.
     */
    public function restaurer($id)
    {
        $company = Company::onlyTrashed()->findOrFail($id);

        Company::onlyTrashed()
            ->where(fn ($q) => $q->where('id', $company->id)->orWhere('parent_company_id', $company->id))
            ->restore();

        return back()->with('success', sprintf(
            '« %s » est de nouveau en place, avec sa comptabilite. '
            . 'Les acces des collaborateurs sont a redonner depuis la page des affectations.',
            $company->company_name
        ));
    }

    /**
     * Efface definitivement une entreprise de la corbeille.
     */
    public function supprimerDefinitivement($id)
    {
        $company = Company::onlyTrashed()->findOrFail($id);
        $nom = $company->company_name;

        $ids = Company::onlyTrashed()
            ->where(fn ($q) => $q->where('id', $company->id)->orWhere('parent_company_id', $company->id))
            ->pluck('id');

        DB::transaction(function () use ($ids) {
            // Un seul lot d'archive : l'ecran des suppressions le montre comme
            // une seule operation.
            $lot = \App\Models\ArchivedRecord::nouveauLot();

            \App\Services\SuppressionTracee::supprimer(
                \App\Models\EcritureComptable::whereIn('company_id', $ids), $lot);

            \App\Models\ExerciceComptable::whereIn('company_id', $ids)->delete();
            \App\Models\CodeJournal::whereIn('company_id', $ids)->delete();
            \App\Models\PlanComptable::whereIn('company_id', $ids)->delete();

            Company::onlyTrashed()->whereIn('id', $ids)->forceDelete();
        });

        return back()->with('success', "« $nom » a ete effacee definitivement.");
    }

    /**
     * Modification d'une entreprise et de son administrateur (grande fenêtre de la page Entreprises).
     */
    public function update(Request $request, Company $company)
    {
        $adminUser = $company->admin_user;
        $adminId = $adminUser ? $adminUser->id : 0;

        $request->validate([
            'company_name' => 'required|string|max:255|unique:companies,company_name,' . $company->id,
            'juridique_form' => 'required|string|max:255',
            'activity' => 'required|string|max:255',
            'social_capital' => 'nullable|numeric|min:0',
            'adresse' => 'nullable|string|max:255',
            'code_postal' => 'nullable|string|max:20',
            'city' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'phone_number' => 'nullable|string|max:30',
            'email_adresse' => 'nullable|email|max:255',
            'identification_TVA' => 'nullable|string|max:50',
            'ncc' => 'nullable|string|max:50',
            'rccm' => 'nullable|string|max:100',
            'regime' => 'nullable|string|max:80',
            'parent_company_id' => 'nullable|integer|exists:companies,id|not_in:' . $company->id,
            'admin_name' => $adminUser ? 'required|string|max:255' : 'nullable',
            'admin_last_name' => 'nullable|string|max:255',
            'admin_email_adresse' => $adminUser ? 'required|email|max:191|unique:users,email_adresse,' . $adminId : 'nullable',
            'admin_password' => 'nullable|string|min:8|confirmed',
        ], [
            'company_name.required' => "Le nom de l'entreprise est obligatoire.",
            'company_name.unique' => 'Une autre entreprise porte déjà ce nom.',
            'juridique_form.required' => 'La forme juridique est obligatoire.',
            'activity.required' => "L'activité est obligatoire.",
            'social_capital.numeric' => 'Le capital social doit être un nombre.',
            'email_adresse.email' => "L'adresse email de l'entreprise n'est pas valide.",
            'parent_company_id.not_in' => 'Une entreprise ne peut pas être sa propre société mère.',
            'admin_name.required' => "Le prénom de l'administrateur est obligatoire.",
            'admin_email_adresse.required' => "L'adresse email de l'administrateur est obligatoire.",
            'admin_email_adresse.email' => "L'adresse email de l'administrateur n'est pas valide.",
            'admin_email_adresse.unique' => 'Un autre compte utilise déjà cette adresse email.',
            'admin_password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'admin_password.confirmed' => 'Les deux mots de passe ne correspondent pas.',
        ]);

        DB::transaction(function () use ($request, $company, $adminUser) {
            $company->update([
                'company_name' => $request->company_name,
                'juridique_form' => $request->juridique_form,
                'activity' => $request->activity,
                'social_capital' => $request->social_capital ?? 0,
                'is_active' => $request->boolean('is_active'),
                'adresse' => $request->adresse,
                'code_postal' => $request->code_postal,
                'city' => $request->city,
                'country' => $request->country,
                'phone_number' => $request->phone_number,
                'email_adresse' => $request->email_adresse,
                'identification_TVA' => $request->identification_TVA,
                'ncc' => $request->ncc,
                'rccm' => $request->rccm,
                'regime' => $request->regime,
                'parent_company_id' => $request->parent_company_id ?: null,
            ]);

            if ($adminUser) {
                $donnees = [
                    'name' => $request->admin_name,
                    'last_name' => $request->admin_last_name ?? '',
                    'email_adresse' => mb_strtolower(trim($request->admin_email_adresse)),
                ];
                if ($request->filled('admin_password')) {
                    $donnees['password'] = Hash::make($request->admin_password);
                }
                // Les habilitations ne sont touchées que si le formulaire les envoie :
                // la fenêtre de modification ne les montre pas, et ne doit pas les effacer.
                if ($request->has('habilitations')) {
                    $donnees['habilitations'] = array_fill_keys(array_keys((array) $request->input('habilitations', [])), '1');
                }
                $adminUser->update($donnees);

                if (!$company->user_id) {
                    $company->user_id = $adminUser->id;
                    $company->save();
                }
            }
        });

        $message = '« ' . $company->company_name . ' » a été mise à jour.';
        if ($request->expectsJson()) {
            session()->flash('success', $message);

            return response()->json(['ok' => true, 'message' => $message]);
        }

        return redirect()->route('superadmin.entreprises.index')->with('success', $message);
    }
}
