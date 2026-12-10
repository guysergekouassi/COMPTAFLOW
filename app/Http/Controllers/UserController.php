<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Company;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

use App\Models\PlanComptable;
use App\Models\ExerciceComptable;
// Assurez-vous que ces modèles existent pour les KPI


class UserController extends Controller
{


    /**
     * Get all available permissions from config (flattened)
     */
    private function getAllPermissions(): array
    {
        $groupedPermissions = config('accounting_permissions.permissions', []);
        $flatPermissions = [];
        
        foreach ($groupedPermissions as $group => $permissions) {
            if (is_array($permissions)) {
                $flatPermissions = array_merge($flatPermissions, array_keys($permissions));
            }
        }
        
        return $flatPermissions;
    }



    private function processHabilitations(?string $role, array $input, ?int $companyId = null): array
    {
        $groupedPermissions = config('accounting_permissions.permissions', []);
        $finalHabilitations = [];
        
        // Contexte de l'entreprise (Fusion)
        $company = $companyId ? Company::find($companyId) : null;
        $isSubCompany = $company && $company->parent_company_id;

        foreach ($groupedPermissions as $section => $perms) {
            $isSuperAdminSection = str_contains($section, 'Super Admin');
            $isFusionSection = str_contains($section, 'Fusion & Démarrage');

            foreach ($perms as $key => $label) {
                // Règle 1 : Super Admin
                if ($isSuperAdminSection) {
                    $finalHabilitations[$key] = "0";
                    continue;
                }

                // Règle 2 : Fusion
                if ($isFusionSection && !$isSubCompany) {
                    $finalHabilitations[$key] = "0";
                    continue;
                }

                // Règle 3 : Attribution
                if ($role === 'admin' && !isset($input[$key])) {
                    // Pour un admin principal (storeAdmin), on met tout par défaut s'il n'y a pas d'input spécifique
                    // Mais si c'est un storeSecondaryAdmin, l'input sera présent.
                    $finalHabilitations[$key] = "1";
                } else {
                    $finalHabilitations[$key] = isset($input[$key]) ? "1" : "0";
                }
            }
        }
        
        return $finalHabilitations;
    }

    // NOUVELLE MÉTHODE : Pour les statistiques du Tableau de Bord Administrateur
    public function dashboardStats()
    {
        $adminUser = Auth::user();

        if (!$adminUser->isAdmin()) {
            return redirect()->route('comptable.comptdashboard');
        }

        $companyId = $adminUser->company_id;

        // --- KPI 1: Total Utilisateurs rattachés ---
        $managedCompanyIds = Company::where('id', $companyId)
                                   ->orWhere('parent_company_id', $companyId)
                                   ->pluck('id');

        $totalUsers = User::whereIn('company_id', $managedCompanyIds)->count();

        // --- KPI 2: Utilisateurs en ligne ---
        $connectedUsers = User::whereIn('company_id', $managedCompanyIds)
                              ->where('is_online', true)
                              ->count();

        // --- KPI 3: Volume d'écritures (Total) ---
        $totalEntries = \App\Models\EcritureComptable::whereIn('company_id', $managedCompanyIds)->count();

        // --- KPI 4: Écritures du jour ---
        $entriesToday = \App\Models\EcritureComptable::whereIn('company_id', $managedCompanyIds)
                                      ->whereDate('created_at', today())
                                      ->count();

        // Statistiques de l'équipe pour les graphiques
        $teamStats = User::whereIn('company_id', $managedCompanyIds)
                        // L'équipe, c'est-à-dire tout le monde sauf les
                        // administrateurs : un collaborateur n'a plus de rôle,
                        // la colonne est vide pour lui.
                        ->where(fn ($q) => $q->whereNull('role')->orWhere('role', 'comptable'))
                        ->withCount(['ecritures' => function($query) {
                            $query->whereMonth('created_at', now()->month);
                        }])
                        ->get();

        // Récupérer les habilitations (compatibilité sidebar)
        $habilitations = $adminUser->habilitations ?? [];
        if ($adminUser->isAdmin()) {
            $allPermissions = $this->getAllPermissions();
            $habilitations = array_fill_keys($allPermissions, true);
        }

        // Récupérer les comptes comptabilité de l'admin
        $comptaAccounts = Company::where('user_id', $adminUser->id)
                                 ->orWhere('parent_company_id', $adminUser->company_id)
                                 ->get();

        return view('admin.dashboard', compact(
            'totalUsers',
            'connectedUsers',
            'totalEntries',
            'entriesToday',
            'teamStats',
            'habilitations',
            'comptaAccounts'
        ));
    }


   // app/Http/Controllers/UserController.php

public function stat_online()
    {

        $authUser = auth()->user();
        $allHabilitations = $this->getAllPermissions();
        $user = Auth::user();
        $userCompanyId = $user->company_id;

        $currentContextId = session('current_company_id', $authUser->company_id);

        // 1. Déterminer la liste des IDs de TOUTES les compagnies gérées (mère + enfants)
        // Ceci inclut la compagnie principale de l'Admin ET toutes les sous-compagnies qu'il a créées.
        $managedCompanyIds = Company::where('id', $userCompanyId)
                           ->orWhere('parent_company_id', $userCompanyId)
                           ->orWhere('user_id', $user->id) // NOUVELLE RÈGLE D'AFFICHAGE
                           ->pluck('id')
                           ->toArray();

        // 2. Récupérer les objets Company pour le sélecteur dans la vue (la liste des comptabilités)
        $managedCompanies = Company::with('parent')->whereIn('id', $managedCompanyIds)->get();

        $filteredUsers = User::with('company')
        ->where('company_id', $currentContextId) // C'est ici que la magie opère
        ->where('id', '!=', $authUser->id)
        ->orderBy('created_at', 'desc')
        ->get();


        //  $users = User::with('company')
        //             ->whereIn('company_id', $managedCompanyIds)
        //             ->where('id', '!=', $authUser->id)
        //             ->orderBy('created_at', 'desc')
        //             ->get();

        // 3. Récupérer TOUS les utilisateurs de CES compagnies gérées pour les tableaux
        // C'est ici que l'utilisateur nouvellement créé est inclus.
        // $allUsers = User::with('company')
        //     ->where('company_id', $managedCompanyIds)
        //     ->where('id', '!=', $authUser->id)
        //     ->get();

        // 4. Filtrer les collections pour les Admins et les Comptables
        $adminUsers =$filteredUsers->where('role', 'admin');
        $comptableUsers = $filteredUsers->filter(
            fn ($u) => !in_array($u->role, ['admin', 'super_admin'], true)
        );

        // 5. Récupérer les habilitations de l'utilisateur connecté
        $habilitations = $user->habilitations ?? [];

        // 6. Statistiques :
        $totalUsers = $filteredUsers->count();
        $connectedUsers = $filteredUsers->where('is_online', true)->count();
        $offlineUsers = $totalUsers - $connectedUsers;
        // La variable $companies = Company::all(); est retirée car $managedCompanies est la source correcte.

        //Nouveau filtre par compagnie: comptables des compagnies sélectionnées


        // 7. Retourner la vue en passant toutes les variables nécessaires.
        return view('user_management', [
            // Variables principales de la vue :
            'users' => $filteredUsers,
            'totalUsers' => $totalUsers,
            // 'user' => $users,
            'connectedUsers' => $connectedUsers,
            'offlineUsers' => $offlineUsers,
            'habilitations' => $habilitations,

            // Variables pour les listes séparées :
            'admins' => $adminUsers,
            'comptables' => $comptableUsers,
            'managedCompanies' => $managedCompanies,
            'userCompanyId' => $userCompanyId,
            'allHabilitations' => $this->getAllPermissions(),
        ]);
    }

    public function create()
    {
        $admin = Auth::user();

        // Récupérer les entreprises gérées
        $managedCompanyIds = $this->getManagedCompanyIds($admin);
        $companies = Company::with('parent')->whereIn('id', $managedCompanyIds)->get();

        // Récupérer les permissions disponibles
        $permissions = config('accounting_permissions.permissions');

        return view('admin.users.create', compact('companies', 'permissions'));
    }

    public function store(Request $request)
{
    $admin = Auth::user();

    // 1. Déterminer les compagnies que l'Admin a le droit de modifier


    $allowedCompanyIds = Company::where('id', $admin->company_id)
                            ->orWhere('parent_company_id', $admin->company_id)
                            // AJOUT DE LA NOUVELLE CONDITION
                            ->orWhere('user_id', $admin->id)
                            ->pluck('id')
                            ->toArray();

    // Ajoutez 'new' pour permettre la création d'une nouvelle compagnie
    $allowedCompanyIds[] = 'new';



    // Vérification d'autorisation
    if ($admin->role !== 'admin') {
        // Rediriger avec une erreur si l'utilisateur n'est pas un admin
        return back()->with('error', 'Seul un administrateur peut créer des comptes utilisateurs.');
    }
    // dd($allowedCompanyIds);
    // 2. Validation des données de la requête
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'last_name' => 'required|string|max:255',
        'email_adresse' => 'required|email|unique:users,email_adresse',
        'password' => 'required|string|min:8',
        'role' => 'nullable|in:admin',
        'is_active' => 'required|boolean',
        'company_id' => 'required|in:'. implode(',', $allowedCompanyIds),
        'habilitations' => 'nullable|array',
        'habilitations.*' => 'string',
        'new_company_name' => 'required_if:company_id,new|nullable|string|max:255',
    ]);

    // Si la validation réussit, le script continue ici.
    $targetCompanyId = null;

    // 3. Logique de création de la nouvelle compagnie ou d'affectation
    if ($validated['company_id'] === 'new') {

        if (empty($validated['new_company_name'])) {
            return back()->with('error', 'Le nom de la nouvelle compagnie est requis.')->withInput();
        }

        // Création de la nouvelle compagnie
        $newCompany = Company::create([
            'company_name' => $validated['new_company_name'],
            'parent_company_id' => $admin->company_id,
            'user_id' => $admin->id,
        ]);
        $targetCompanyId = $newCompany->id;

    } else {
        // L'utilisateur est associé à une compagnie existante
        $targetCompanyId = $validated['company_id'];
    }

    // 4. Préparation des données pour l'enregistrement
    $validated['company_id'] = $targetCompanyId;
    $validated['password'] = Hash::make($validated['password']);

    // Traitement des habilitations
    $validated['role'] = $validated['role'] ?? null;
    $validated['habilitations'] = $this->processHabilitations(
        $validated['role'],
        $request->input('habilitations', []),
        $validated['company_id'] != 'new' ? $validated['company_id'] : null
    );

    //  dd($validated);
    // 5. Création de l'utilisateur
$validated['created_by_id'] = $admin->id;
User::create($validated);

    return redirect()->route('user_management')->with('success', 'Utilisateur créé avec succès.');
}

    /**
     * Affiche le formulaire de création d'un administrateur (Vue Premium Style SuperAdmin)
     */
    public function createAdmin()
    {
        $admin = Auth::user();
        $managedCompanyIds = $this->getManagedCompanyIds($admin);
        $companies = Company::with('parent')->whereIn('id', $managedCompanyIds)->get(); // Renommé $companies pour correspondre à la vue
        
        return view('admin.users.create_admin', compact('companies'));
    }

    /**
     * Affiche le formulaire de création d'un administrateur secondaire avec habilitations.
     */
    public function createSecondaryAdmin()
    {
        $admin = Auth::user();
        $managedCompanyIds = $this->getManagedCompanyIds($admin);
        $companies = Company::with('parent')->whereIn('id', $managedCompanyIds)->get();
        
        return view('admin.users.create_secondary_admin', compact('companies'));
    }

    /**
     * Enregistre un nouvel administrateur avec toutes les habilitations par défaut
     */
    public function storeAdmin(Request $request)
    {
        $admin = Auth::user();
        
        // Validation stricte
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email_adresse' => 'required|email|max:191|unique:users,email_adresse',
            'password' => 'required|string|min:8',
            'company_id' => 'required|exists:companies,id',
        ]);

        // Vérification des droits sur la compagnie cible
        $managedCompanyIds = $this->getManagedCompanyIds($admin);
        if (!in_array($validated['company_id'], $managedCompanyIds)) {
            return back()->with('error', 'Vous n\'avez pas les droits sur cette entreprise.')->withInput();
        }

        // Un administrateur a toutes les habilitations par défaut (filtrées)
        $habilitations = $this->processHabilitations('admin', [], $validated['company_id']);

        User::create([
            'name' => $validated['name'],
            'last_name' => $validated['last_name'],
            'email_adresse' => $validated['email_adresse'],
            'password' => Hash::make($validated['password']),
            'company_id' => $validated['company_id'],
            'role' => 'admin',
            'is_active' => true,
            'habilitations' => $habilitations,
            // Sans created_by_id, User::isPrincipalAdmin() renvoyait true par défaut :
            // tout admin créé ici devenait "administrateur principal".
            'created_by_id' => $admin->id,
        ]);

        return redirect()->route('user_management')
            ->with('success', 'Administrateur créé avec toutes les habilitations.');
    }

    /**
     * Enregistre un administrateur secondaire avec des habilitations personnalisées.
     */
    public function storeSecondaryAdmin(Request $request)
    {
        $admin = Auth::user();
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email_adresse' => 'required|email|max:191|unique:users,email_adresse',
            'password' => 'required|string|min:8',
            'company_id' => 'required|exists:companies,id',
            'habilitations' => 'required|array',
            'habilitations.*' => 'in:1',
        ]);

        $managedCompanyIds = $this->getManagedCompanyIds($admin);
        if (!in_array($validated['company_id'], $managedCompanyIds)) {
            return back()->with('error', 'Vous n\'avez pas les droits sur cette entreprise.')->withInput();
        }

        // Normalisation des habilitations
        $habilitations = $this->processHabilitations('admin', $validated['habilitations'], $validated['company_id']);

        User::create([
            'name' => $validated['name'],
            'last_name' => $validated['last_name'],
            'email_adresse' => $validated['email_adresse'],
            'password' => Hash::make($validated['password']),
            'company_id' => $validated['company_id'],
            'role' => 'admin',
            'is_active' => true,
            'habilitations' => $habilitations,
            // Indispensable : sans created_by_id, isPrincipalAdmin() renvoie true et
            // l'admin "secondaire" récupérait toutes les habilitations au lieu de
            // celles choisies dans le formulaire.
            'created_by_id' => $admin->id,
        ]);

        return redirect()->route('user_management')
            ->with('success', 'Administrateur secondaire créé avec succès.');
    }

    private function getManagedCompanyIds(User $admin): array
    {
        // L'Admin peut gérer :
        // 1. Sa compagnie principale ($admin->company_id)
        // 2. Toutes les compagnies qui ont sa compagnie principale comme parent_company_id

        // La comptabilité ouverte compte aussi : un collaborateur habilité y gère l'équipe.
        $dossierOuvert = session('current_company_id');

        $allowedCompanyIds = Company::where('id', $admin->company_id)
                                    ->when($dossierOuvert, fn ($q) => $q->orWhere('id', $dossierOuvert))
                                    ->orWhere('parent_company_id', $admin->company_id)
                                    ->orWhere('user_id', $admin->id)
                                    ->pluck('id')
                                    ->toArray();

        // Cas d'urgence : Si la compagnie principale de l'Admin n'est pas dans la liste (par exemple, si parent_company_id est set à autre chose),
        // on s'assure qu'elle y est pour qu'il puisse au moins se gérer.
        if (!in_array($admin->company_id, $allowedCompanyIds)) {
            $allowedCompanyIds[] = $admin->company_id;
        }

        // Ajoutez 'new' pour permettre la création d'une nouvelle sous-compagnie via le même formulaire
        $allowedCompanyIds[] = 'new';

        return array_unique($allowedCompanyIds);
    }

    /**
     * Vérifie que l'utilisateur connecté a le droit d'administrer $target.
     *
     * Les actions update()/destroy() étaient totalement ouvertes : n'importe quel
     * compte authentifié (y compris un comptable) pouvait appeler PUT /users/{id}
     * pour se promouvoir "admin" avec toutes les habilitations, ou DELETE /users/{id}
     * pour supprimer un utilisateur d'une AUTRE entreprise. Ce garde-fou centralise
     * les règles.
     */
    private function assertCanManageUser(User $target, string $action = 'modifier'): void
    {
        $actor = Auth::user();

        // 1. Administrer des comptes relève de l'habilitation « Équipe & Permissions ».
        if (!$actor->isSuperAdmin() && !$actor->hasPermission('user_management')) {
            abort(403, "Vous n'êtes pas autorisé à {$action} un utilisateur.");
        }

        // 2. Un super admin primaire n'est jamais administrable depuis cet écran.
        if ($target->isPrimarySuperAdmin()) {
            abort(403, "Le compte Super Administrateur principal ne peut pas être {$action}.");
        }

        // 3. Le super admin travaille sur l'ensemble du périmètre qu'il supervise.
        if ($actor->isSuperAdmin()) {
            if ($actor->isPrimarySuperAdmin() || $target->company_id === null) {
                return;
            }

            if (!$actor->canManageCompany((int) $target->company_id)) {
                abort(403, "Cette entreprise ne fait pas partie de votre périmètre.");
            }

            return;
        }

        // 4. Un admin d'entreprise ne sort pas de son entreprise ni de ses sous-entreprises.
        if (!in_array($target->company_id, $this->getManagedCompanyIds($actor), true)) {
            abort(403, "Cet utilisateur n'appartient pas à votre entreprise.");
        }

        // 5. Un admin ne peut pas administrer un super admin.
        if ($target->isSuperAdmin()) {
            abort(403, "Vous n'êtes pas autorisé à {$action} un Super Administrateur.");
        }
    }



    public function show(string $id)
    {
        //
    }

        public function edit(string $id)
    {
        //
    }


    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $this->assertCanManageUser($user, 'modifier');

        // Un utilisateur ne modifie pas son propre rôle / ses propres habilitations
        // depuis cet écran (sinon élévation de privilèges).
        if ($user->id === Auth::id()) {
            return redirect()->back()
                ->with('error', "Vous ne pouvez pas modifier votre propre rôle ni vos propres habilitations.");
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email_adresse' => 'required|email|unique:users,email_adresse,' . $id,
            'role' => 'nullable|in:admin',
            'habilitations' => 'nullable|array',
            'habilitations.*' => 'string', // Accept any string value
        ]);

        // Traitement des habilitations (Utilise le même helper que pour store)
        // On passe la company de la CIBLE : les règles dépendantes du contexte
        // (Fusion réservée aux sous-entreprises) étaient auparavant évaluées sans
        // company_id, donc systématiquement désactivées.
        // Sans case « administrateur », le compte n'a aucun rôle. Un super
        // administrateur garde le sien : le formulaire ne propose pas cette
        // valeur, et l'enregistrer le dégraderait au passage.
        $validated['role'] = $user->role === 'super_admin'
            ? 'super_admin'
            : ($validated['role'] ?? null);

        $validated['habilitations'] = $this->processHabilitations(
            $validated['role'],
            $request->input('habilitations', []),
            $user->company_id
        );

        $user->update($validated);

        return redirect()->back()->with('success', 'Utilisateur mis à jour avec succès.');
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        $this->assertCanManageUser($user, 'supprimer');

        if ($user->id === Auth::id()) {
            return redirect()->back()->with('error', "Vous ne pouvez pas supprimer votre propre compte.");
        }

        $user->delete();

        return redirect()->back()->with('success', 'Utilisateur supprimé avec succès.');
    }
    public function getAllHabilitations(): array
    {
        return $this->getAllPermissions();
    }

    public function switchCompany(Request $request, $companyId)
    {
        $user = Auth::user();

        // Règle NB3 : seul celui qui répond d'une comptabilité en change. Le
        // rôle enregistré ne suffit plus à le dire — un compte sans rôle peut
        // très bien avoir ouvert le dossier, et c'est alors le sien. La
        // vérification de hiérarchie ci-dessous garde le dernier mot.
        if (!$user->isAdmin() && !Company::where('user_id', $user->id)->exists()) {
            return redirect()->back()->with('error', 'Accès refusé : vous ne pouvez pas changer de dossier comptable.');
        }

        // 1. Sécurité: Trouver l'ID de la compagnie mère de l'Admin
        $admin_primary_company_id = $user->company_id;

        // 2. Trouver la compagnie cible
        $company = Company::find($companyId);

        if (!$company) {
            return redirect()->back()->with('error', 'Compagnie introuvable.');
        }

        // 3. Vérification des permissions (Hiérarchie)
        $is_super_admin = ($user->role === 'super_admin');
        
        // Un Admin peut switcher si :
        // - C'est sa propre compagnie
        // - C'est une sous-compagnie rattachée (parent_company_id)
        // - C'est une compagnie qu'il a lui-même créée (user_id)
        $is_admin_manager = (
            $company->id == $admin_primary_company_id || 
            $company->parent_company_id == $admin_primary_company_id ||
            $company->user_id == $user->id
        );

        if (!$is_super_admin && !$is_admin_manager) {
            return redirect()->back()->with('error', 'Accès non autorisé à cette comptabilité.');
        }

        // 4. Basculer le contexte dans la session
        session(['current_company_id' => $companyId]);

        // 5. Redirection intelligente
        if ($is_super_admin) {
            return redirect()->route('superadmin.dashboard')->with('success', 'Contexte SuperAdmin changé : ' . $company->company_name);
        }

        return redirect()->route('admin.dashboard')->with('success', 'Contexte Admin changé : ' . $company->company_name);
    }

    /**
     * Quitter le mode switch (revenir à la vue par défaut de l'admin)
     */
    public function resetContext()
    {
        // Retour à l'écran d'où venait le switch : Mon Espace si la comptabilité
        // y a été ouverte, la passerelle administrative sinon.
        $retour = session()->pull('context_return_url');

        session()->forget('current_company_id');

        if ($retour) {
            return redirect($retour)->with('success', 'Vous avez quitté la comptabilité et êtes revenu à votre espace.');
        }

        // Par defaut on renvoie vers Mon Espace : c'est la page qui regroupe les
        // comptabilites que la personne gere, et non la liste des entreprises.
        return redirect()->route('accountant.space', ['page' => 'companies'])
            ->with('success', 'Vous avez quitté la comptabilité.');
    }


public function impersonate(User $user)
    {
        // Seul un Admin / Super Admin peut le faire, ET uniquement sur un compte
        // de son propre périmètre : sans ce contrôle, un admin de l'entreprise A
        // pouvait se connecter en tant qu'utilisateur de l'entreprise B.
        $this->assertCanManageUser($user, 'impersonnaliser');

        // 1. Stocker l'ID de l'administrateur original dans la session
        session()->put('original_admin_id', Auth::id());

        // 2. Déconnecter l'utilisateur actuel (l'administrateur) et reconnecter en tant que cible
        Auth::login($user);

        // 3. Rediriger l'administrateur vers le tableau de bord du comptable
        return redirect()->route('comptable.comptdashboard')->with('impersonating', true)->with('success',
            "Vous êtes maintenant connecté en tant que {$user->name} {$user->last_name}. Cliquez sur le bouton 'Quitter' pour revenir à votre compte Admin.");
    }

    /**
     * Permet à l'administrateur de revenir à son compte original.
     */
    public function leaveImpersonation()
    {
        // 1. Récupérer et supprimer l'ID de l'administrateur original de la session
        $originalAdminId = session()->pull('original_admin_id');

        if (!$originalAdminId) {
            // Si pas d'ID original, l'impersonation n'était pas active
            return redirect()->route('app.dashboard')->with('error', "Session d'impersonation non active.");
        }

        $originalAdmin = User::find($originalAdminId);

        if (!$originalAdmin) {
            // Si l'admin original n'existe plus, on déconnecte la session actuelle.
            Auth::logout();
            return redirect('/login')->with('error', "Compte administrateur original introuvable ou supprimé.");
        }

        // 2. Déconnecter l'utilisateur actuel et reconnecter l'administrateur
        Auth::logout();
        Auth::login($originalAdmin);

        // 3. Rediriger l'administrateur vers la page de gestion des utilisateurs
        return redirect()->route('user_management')->with('success',
            "Vous êtes revenu à votre compte d'administrateur.");
    }
    
    /**
     * Le compte consulté : le sien, ou — super admin en consultation d'un
     * dossier — celui de la personne qui a créé ce dossier.
     */
    private function compteConsulte(): array
    {
        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);
        $company = $companyId ? Company::find($companyId) : null;

        if (session('is_super_admin_bypassing') && $company && $company->user_id) {
            $user = User::find($company->user_id) ?? $user;
        }

        return [$user, $company];
    }

    /** « Comptabilité gérée par le cabinet X », si un cabinet porte le dossier. */
    private function cabinetDuDossier(?Company $company): ?\App\Models\Cabinet
    {
        if (!$company || !\Illuminate\Support\Facades\Schema::hasColumn('companies', 'cabinet_id') || !$company->cabinet_id) {
            return null;
        }

        return \App\Models\Cabinet::find($company->cabinet_id);
    }

    /**
     * Les sessions ouvertes de ce compte, quand elles sont gardées en base.
     * Avec un autre mode de stockage, on ne sait pas les lister : on n'invente rien.
     */
    private function sessionsOuvertes(User $user): ?\Illuminate\Support\Collection
    {
        if (config('session.driver') !== 'database' || !\Illuminate\Support\Facades\Schema::hasTable(config('session.table', 'sessions'))) {
            return null;
        }

        $courante = session()->getId();

        return \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->limit(10)
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn ($s) => [
                'courante' => $s->id === $courante,
                'ip' => $s->ip_address ?: '—',
                'appareil' => self::decrireAppareil((string) $s->user_agent),
                'derniere_activite' => \Carbon\Carbon::createFromTimestamp($s->last_activity),
            ]);
    }

    /** « Chrome sur Windows », lisible plutôt que la chaîne brute du navigateur. */
    private static function decrireAppareil(string $ua): string
    {
        $navigateur = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Navigateur',
        };
        $systeme = match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'appareil inconnu',
        };

        return $navigateur . ' sur ' . $systeme;
    }

    /**
     * Mon profil : identité, photo, rôle, entreprise, mot de passe et sessions.
     * Rien d'autre : ni compteurs sans signification, ni liste brute d'habilitations.
     */
    public function profile()
    {
        [$user, $company] = $this->compteConsulte();

        return view('user.profile', [
            'user' => $user,
            'company' => $company,
            'cabinet' => $this->cabinetDuDossier($company),
            'titre' => $company ? $user->titreSurLaComptabiliteCourante() : ($user->isAdmin() ? 'Gérant' : 'Collaborateur'),
            'sessions' => $this->sessionsOuvertes($user),
            'consultation' => (bool) session('is_super_admin_bypassing'),
        ]);
    }

    /**
     * Paramètres du dossier ouvert : fiche entreprise, identification fiscale
     * et liaison avec les outils externes.
     */
    public function settings(Request $request)
    {
        [$user, $company] = $this->compteConsulte();
        $moi = Auth::user();

        $peutGererEntreprise = $company && ($moi->hasPermission('compagny_information') || $moi->isAdmin());

        $onglets = ['compte' => 'Mon compte'];
        if ($peutGererEntreprise) {
            $onglets = [
                'entreprise' => 'Entreprise',
                'fiscal' => 'Identification fiscale',
                'liaison' => 'Liaison',
            ] + $onglets;
        }

        $onglet = $request->query('onglet');
        if (!isset($onglets[$onglet])) {
            $onglet = array_key_first($onglets);
        }

        return view('user.settings', [
            'user' => $user,
            'company' => $company,
            'cabinet' => $this->cabinetDuDossier($company),
            'onglets' => $onglets,
            'onglet' => $onglet,
            'peutGererEntreprise' => $peutGererEntreprise,
            'liaisons' => $peutGererEntreprise ? $this->etatDesLiaisons($company) : [],
        ]);
    }

    /**
     * L'état des liaisons avec les outils externes qui déversent leurs écritures.
     *
     * La clé de liaison ne s'affiche jamais : elle désigne le dossier et reste
     * rangée chiffrée. On montre seulement si elle existe, son empreinte courte
     * pour la reconnaître, et sa date de pose.
     */
    private function etatDesLiaisons(Company $company): array
    {
        $colonnes = \Illuminate\Support\Facades\Schema::getColumnListing('companies');
        $a = fn (string $c) => in_array($c, $colonnes, true);
        $date = fn ($v) => $v ? \Carbon\Carbon::parse($v) : null;

        $liaisons = [];

        if ($a('selflow_company_id')) {
            $revoquee = $a('selflow_sync_key_revoked_at') ? $date($company->selflow_sync_key_revoked_at) : null;
            $hash = $a('selflow_sync_key_hash') ? $company->selflow_sync_key_hash : null;
            $liee = (bool) $company->selflow_company_id && !$revoquee;
            $liaisons[] = [
                'nom' => 'SELFLOW',
                'description' => 'ERP opérationnel : ventes, achats et règlements déversés en écritures.',
                'liee' => $liee,
                'statut' => $revoquee ? 'coupee' : ($liee ? 'active' : 'aucune'),
                'reference' => $company->selflow_company_id ? '#' . $company->selflow_company_id : null,
                'cle' => $hash ? ($revoquee ? 'Révoquée' : 'Active') : 'Aucune',
                'empreinte' => $hash ? strtoupper(substr($hash, 0, 8)) : null,
                'depuis' => $a('selflow_linked_at') ? $date($company->selflow_linked_at) : null,
                'coupee_le' => $revoquee,
                'derniere_reception' => $a('selflow_last_deposit_at') ? $date($company->selflow_last_deposit_at) : null,
            ];
        }

        if ($a('gestionsites_company_id')) {
            $revoquee = $a('gestionsites_sync_key_revoked_at') ? $date($company->gestionsites_sync_key_revoked_at) : null;
            $hash = $a('gestionsites_sync_key_hash') ? $company->gestionsites_sync_key_hash : null;
            $liee = (bool) $company->gestionsites_company_id && !$revoquee;
            $liaisons[] = [
                'nom' => 'Gestion de sites',
                'description' => 'Exploitation des sites : recettes et dépenses déversées en écritures.',
                'liee' => $liee,
                'statut' => $revoquee ? 'coupee' : ($liee ? 'active' : 'aucune'),
                'reference' => $company->gestionsites_company_id ? '#' . $company->gestionsites_company_id : null,
                'cle' => $hash ? ($revoquee ? 'Révoquée' : 'Active') : 'Aucune',
                'empreinte' => $hash ? strtoupper(substr($hash, 0, 8)) : null,
                'depuis' => $a('gestionsites_linked_at') ? $date($company->gestionsites_linked_at) : null,
                'coupee_le' => $revoquee,
                'derniere_reception' => $a('gestionsites_last_deposit_at') ? $date($company->gestionsites_last_deposit_at) : null,
            ];
        }

        return $liaisons;
    }

    /** La photo de profil, servie par l'application (lien « storage » ou pas). */
    public function photo()
    {
        [$user] = $this->compteConsulte();
        $disque = \Illuminate\Support\Facades\Storage::disk('public');

        if (!$user->profile_photo_path || !$disque->exists($user->profile_photo_path)) {
            abort(404);
        }

        return $disque->response($user->profile_photo_path, null, ['Cache-Control' => 'private, max-age=3600']);
    }

    /** Ferme les autres sessions ouvertes de ce compte (sessions gardées en base). */
    public function deconnecterAutresSessions()
    {
        if (session('is_super_admin_bypassing')) {
            return back()->with('error', 'Modification interdite en mode consultation.');
        }

        if (config('session.driver') !== 'database' || !\Illuminate\Support\Facades\Schema::hasTable(config('session.table', 'sessions'))) {
            return back()->with('error', "Les sessions ne sont pas suivies sur ce serveur : rien à fermer.");
        }

        $fermees = \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))
            ->where('user_id', Auth::id())
            ->where('id', '!=', session()->getId())
            ->delete();

        return back()->with('success', $fermees
            ? "{$fermees} autre(s) session(s) fermée(s). Seule celle-ci reste ouverte."
            : "Aucune autre session ouverte.");
    }

    public function updateAccount(Request $request)
    {
        if (session('is_super_admin_bypassing')) {
            return back()->with('error', 'Modification interdite en mode consultation.');
        }
        $user = Auth::user();
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email_adresse' => 'required|email|unique:users,email_adresse,' . $user->id,
        ]);

        $user->update($validated);

        return back()->with('success', 'Informations mises à jour avec succès.');
    }

    public function updatePassword(Request $request)
    {
        if (session('is_super_admin_bypassing')) {
            return back()->with('error', 'Modification interdite en mode consultation.');
        }
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Mot de passe modifié avec succès.');
    }

    public function updateAvatar(Request $request)
    {
        if (session('is_super_admin_bypassing')) {
            return back()->with('error', 'Modification interdite en mode consultation.');
        }
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = Auth::user();

        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');
            
            // Delete old avatar if exists (optional)
            
            $user->update(['profile_photo_path' => $path]);
        }

        return back()->with('success', 'Avatar mis à jour.');
    }
}
