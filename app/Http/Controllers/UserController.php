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

    // La gestion de l'équipe (liste, création, habilitations) est dans
    // Admin\EquipeController ; l'état des comptes dans Admin\AccessController.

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
    
    public function profile()
    {
        $user = Auth::user();
        $company = $user->company;

        // --- NOUVELLE LOGIQUE : Masquage SuperAdmin en bypass mode ---
        if (session('is_super_admin_bypassing') && session('current_company_id')) {
            $switchedCompany = Company::find(session('current_company_id'));
            if ($switchedCompany) {
                $company = $switchedCompany;
                // On cherche "celui qui l'a créé" (user_id de la compagnie)
                $owner = User::find($company->user_id);
                if ($owner) {
                    $user = $owner;
                }
            }
        }
        
        // Calcul des statistiques réelles
        $totalEntries = \App\Models\EcritureComptable::where('user_id', $user->id)->count();
        
        // Calcul de l'activité - 7 derniers jours
        $activityData = [];
        $activityLabels = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $count = \App\Models\EcritureComptable::where('user_id', $user->id)
                ->whereDate('created_at', $date)
                ->count();
            
            $activityData[] = $count;
            $activityLabels[] = $date->translatedFormat('D'); // Lun, Mar...
        }

        $stats = [
            'total_entries' => $totalEntries,
            'member_since' => $user->created_at,
            'last_activity' => $user->updated_at,
            'activity_data' => $activityData,
            'activity_labels' => $activityLabels,
        ];

        if (!in_array($user->role, ['admin', 'super_admin'], true)) {
             $stats['habilitations_count'] = count(array_filter($user->habilitations ?? []));
        }

        $habilitations = $user->habilitations ?? [];

        return view('user.profile', compact('user', 'company', 'stats', 'habilitations'));
    }

    public function settings()
    {
        $user = Auth::user();

        // --- Masquage SuperAdmin en bypass mode ---
        if (session('is_super_admin_bypassing') && session('current_company_id')) {
            $company = Company::find(session('current_company_id'));
            if ($company && $company->user_id) {
                $owner = User::find($company->user_id);
                if ($owner) {
                    $user = $owner;
                }
            }
        }

        $habilitations = $user->habilitations ?? [];
        return view('user.settings', compact('user', 'habilitations'));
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
