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
    // METHODE MANQUANTE: create() - Le contrôleur original dans Super avait une méthode create().
    // Le contrôleur Root (utilisateur) N'EN AVAIT PAS, il avait 'store'.
    // Nous devons ajouter la méthode create() sinon la route Route::get(... 'create') va échouer.
    // Je copie celle du contrôleur Super original.
    public function create()
    {
        return view('superadmin.create_company');
    }

    // Le reste est le code de l'utilisateur (Root)

    public function store(Request $request)
    {
        Log::info('Données reçues :', $request->all());

        $request->validate([
            'company_name'        => 'required|string|max:255|unique:companies,company_name',
            'juridique_form'      => 'required|string|max:50',
            'activity'            => 'required|string|max:255',
            'adresse'             => 'nullable|string|max:255',
            'city'                => 'nullable|string|max:100',
            'country'             => 'nullable|string|max:100',
            'phone_number'        => 'nullable|string|max:30',
            'email_adresse'       => 'required|email|max:255|unique:users,email_adresse',
            'ncc'                 => 'nullable|string|max:50',
            'rccm'                => 'nullable|string|max:100',
            'compte_contribuable' => 'nullable|string|max:100',
            'regime'              => 'nullable|string|max:80',
            'cnps'                => 'nullable|string|max:50',
            'admin_nom'           => 'required|string|max:100',
            'admin_prenom'        => 'nullable|string|max:150',
            'admin_password'      => 'required|string|min:8|confirmed',
            // Il n'y a plus de mot de passe Selflow à saisir : le compte Selflow
            // est le compte Comptaflow, et c'est son empreinte qui part là-bas.
        ] + (\App\Services\Abonnements\GestionAbonnements::disponible()
            ? \App\Services\Abonnements\GestionAbonnements::reglesDeChoix()
            : []), \App\Services\Abonnements\GestionAbonnements::messagesDeChoix());
        
        DB::beginTransaction();
        try {
            // 1. Créer l'entreprise
            $company = Company::create([
                'company_name'        => $request->company_name,
                'is_active'           => $request->input('is_active', true),
                'juridique_form'      => $request->juridique_form,
                'activity'            => $request->activity,
                'user_id'             => 0, // sera mis à jour après
                'social_capital'      => 0,
                'adresse'             => $request->adresse,
                'code_postal'         => '',
                'city'                => $request->city ?? 'Abidjan',
                'country'             => $request->country ?? "Côte d'Ivoire",
                'phone_number'        => $request->phone_number,
                'email_adresse'       => $request->email_adresse,
                'ncc'                 => $request->ncc,
                'rccm'                => $request->rccm,
                'compte_contribuable' => $request->compte_contribuable,
                'regime'              => $request->regime,
                'cnps'                => $request->cnps,
            ]);

            // 2. Créer l'administrateur
            $adminUser = User::create([
                'name'          => $request->admin_nom,
                'last_name'     => $request->admin_prenom ?? '',
                'email_adresse' => $request->email_adresse,
                'password'      => Hash::make($request->admin_password),
                'role'          => 'admin',
                'company_id'    => $company->id,
                'is_active'     => true,
            ]);

            // 3. Lier l'admin à l'entreprise
            $company->update(['user_id' => $adminUser->id]);

            // 4. Catégories TFT obligatoires
            $tftCategories = [
                'I. Flux de trésorerie des activités opérationnelles',
                'II. Flux de trésorerie des activités d\'investissement',
                'III. Flux de trésorerie des activités de financement',
            ];
            foreach ($tftCategories as $catName) {
                TreasuryCategory::create(['name' => $catName, 'company_id' => $company->id]);
            }

            // 5. Abonnement choisi à la création : offre + mensuel / annuel,
            // qui fixent l'échéance (entreprise indépendante).
            app(\App\Services\Abonnements\GestionAbonnements::class)->souscrire(
                $company,
                $request->only(['offre_id', 'periodicite', 'date_debut_abonnement'])
            );

            DB::commit();

            // ── Liaison SELFLOW (si case cochée) ──
            $messageSupplement = '';
            if ($request->boolean('creer_compte_selflow')) {
                try {
                    // La clé de liaison vient d'un seul endroit désormais : elle
                    // est rangée hachée, et un `Str::random(40)` écrit en clair
                    // dans `selflow_sync_key` ne serait plus reconnu par personne.
                    $syncKey = $company->poserUneCleDeLiaison();
                    $selflowUrl = config('external_sync.selflow_api_url', 'http://127.0.0.1:8003');

                    $response = Http::timeout(15)->post($selflowUrl . '/api/external/register-enterprise', [
                        'secret'              => config('external_sync.external_sync_secret'),
                        'nom'                 => $company->company_name,
                        'forme_juridique'     => $company->juridique_form,
                        'email'               => $company->email_adresse,
                        'telephone'           => $company->phone_number,
                        'adresse'             => $company->adresse,
                        'ncc'                 => $company->ncc,
                        'rccm'                => $company->rccm,
                        'compte_contribuable' => $company->compte_contribuable,
                        'regime_imposition'   => $company->regime,
                        'gerant_nom'          => $request->admin_nom,
                        'gerant_prenom'       => $request->admin_prenom,
                        // L'empreinte du compte Comptaflow qui vient d'être créé,
                        // et non un second mot de passe. Le superadministrateur
                        // en choisissait un ici pour le compte d'un client, et il
                        // partait en clair dans le corps de la requête : le
                        // client se retrouvait avec deux mots de passe pour deux
                        // applications, dont un qu'il n'avait pas choisi.
                        'admin_password_hash'   => $adminUser->password,
                        'comptaflow_company_id' => $company->id,
                        'comptaflow_sync_key'   => $syncKey,
                    ]);

                    if ($response->successful() && $response->json('success')) {
                        $company->update([
                            'selflow_company_id'  => $response->json('company_id'),
                            'selflow_sync_status' => 'active',
                        ]);
                        $messageSupplement = ' Le compte SELFLOW a été créé et lié avec succès.'
                            . ' Le gérant s\'y connecte avec les mêmes identifiants qu\'ici.';
                    } else {
                        $messageSupplement = ' ⚠️ Avertissement : La création du compte SELFLOW a échoué (' . ($response->json('message') ?? 'Erreur inconnue') . ').';
                        Log::warning('SELFLOW register-enterprise failed', ['response' => $response->json()]);
                    }
                } catch (\Exception $e) {
                    $messageSupplement = ' ⚠️ Avertissement : Impossible de contacter SELFLOW (' . $e->getMessage() . ').';
                    Log::error('SELFLOW register-enterprise exception', ['error' => $e->getMessage()]);
                }
            }

            return redirect()->route('superadmin.entities')->with('success', 'Entreprise créée avec succès.' . $messageSupplement);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Erreur lors de la création : ' . $e->getMessage())->withInput();
        }
    }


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

    // METHODE MANQUANTE: edit() - Nécessaire pour resource controller ou route existante
     public function edit($id)
    {
        $company = Company::findOrFail($id);
        return view('superadmin.edit_company', compact('company'));
    }

public function update(Request $request, Company $company)
{
    $adminUser = $company->admin_user;
    $adminId = $adminUser ? $adminUser->id : 0;

    // 1. Validation des données
    $request->validate([
        'company_name' => 'required|string|max:255|unique:companies,company_name,' . $company->id,
        'admin_name' => 'required|string|max:255',
        'admin_last_name' => 'required|string|max:255',
        'admin_email_adresse' => 'required|email|unique:users,email_adresse,' . $adminId,
        'admin_password' => 'nullable|string|min:8|confirmed',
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
    ]);

    DB::beginTransaction();
    try {
        // 2. Mise à jour de la compagnie
        $company->update([
            'company_name' => $request->company_name,
            'juridique_form' => $request->juridique_form,
            'activity' => $request->activity,
            'social_capital' => $request->social_capital,
            'is_active' => $request->boolean('is_active') || $request->input('is_active') == '1',
            'adresse' => $request->adresse,
            'code_postal' => $request->code_postal,
            'city' => $request->city,
            'country' => $request->country,
            'phone_number' => $request->phone_number,
            'email_adresse' => $request->email_adresse,
            'identification_TVA' => $request->identification_TVA,
            'parent_company_id' => $request->parent_company_id ?: null,
        ]);

        // 3. Mise à jour de l'admin associé
        if ($adminUser) {
            $userData = [
                'name' => $request->admin_name,
                'last_name' => $request->admin_last_name,
                'email_adresse' => $request->admin_email_adresse,
            ];

            // Mise à jour du mot de passe si fourni
            if ($request->filled('admin_password')) {
                $userData['password'] = Hash::make($request->admin_password);
            }

            // Habilitations envoyées dans la requête
            $requestedHabilitations = $request->input('habilitations', []);
            $formattedHabilitations = [];
            foreach ($requestedHabilitations as $key => $value) {
                $formattedHabilitations[$key] = "1";
            }
            $userData['habilitations'] = $formattedHabilitations;

            $adminUser->update($userData);

            if (!$company->user_id) {
                $company->user_id = $adminUser->id;
                $company->save();
            }
        }

        DB::commit();
        return redirect()->route('superadmin.entities')->with('success', 'La compagnie « ' . $company->company_name . ' » et son administrateur ont été mis à jour avec succès.');

    } catch (\Exception $e) {
        DB::rollBack();
        return back()->with('error', 'Erreur lors de la mise à jour : ' . $e->getMessage());
    }
}
}
