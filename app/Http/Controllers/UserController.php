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
