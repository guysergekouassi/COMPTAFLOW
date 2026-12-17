<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Essais de connexion ratés tolérés avant blocage, et durée du blocage.
     * Compté par email et par adresse IP : on freine celui qui essaie des mots
     * de passe (ou des codes d'entreprise) sans gêner les autres utilisateurs.
     */
    public const ESSAIS_MAX = 5;
    public const DUREE_BLOCAGE = 60; // secondes

    /**
     * Garde-fou plus large par adresse IP seule, pour la connexion par code
     * d'entreprise : sans mot de passe, c'est le code qu'on devinerait en
     * changeant d'email à chaque essai.
     */
    public const ESSAIS_MAX_PAR_IP = 20;

    public static function cleLimiteConnexion(string $type, ?string $email, string $ip): string
    {
        return 'connexion:' . $type . ':' . Str::lower(trim((string) $email)) . '|' . $ip;
    }

    public static function messageTropDEssais(int $secondes): string
    {
        $secondes = max(1, $secondes);

        return 'Trop de tentatives de connexion. Réessayez dans ' . $secondes
            . ' seconde' . ($secondes > 1 ? 's' : '') . '.';
    }

    public function login(Request $request)
    {
        $request->validate([
            'email_adresse' => 'required|email',
            'password' => 'required',
        ]);

        $cle = self::cleLimiteConnexion('web', $request->email_adresse, (string) $request->ip());
        // Par adresse IP seule aussi : sinon, en changeant d'email à chaque
        // essai, on essaie un mot de passe courant sur tous les comptes.
        $cleIp = 'connexion:web-ip:' . $request->ip();

        if (RateLimiter::tooManyAttempts($cle, self::ESSAIS_MAX)
            || RateLimiter::tooManyAttempts($cleIp, self::ESSAIS_MAX_PAR_IP)) {
            $secondes = max(RateLimiter::availableIn($cle), RateLimiter::availableIn($cleIp));

            return back()->withErrors([
                'email_adresse' => self::messageTropDEssais($secondes),
            ])->withInput($request->only('email_adresse'));
        }

        // Récupérer l'utilisateur
        $user = User::with('company')->where('email_adresse', $request->email_adresse)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            RateLimiter::hit($cle, self::DUREE_BLOCAGE);
            RateLimiter::hit($cleIp, self::DUREE_BLOCAGE);

            return back()->withErrors(['email_adresse' => 'Identifiants incorrects'])->withInput();
        }

        RateLimiter::clear($cle);

        // Vérifier si le compte est actif
        if (!$user->is_active) {
            return back()->withErrors([
                'email_adresse' => 'Compte désactivé.' // Message de validation pour le compte désactivé
            ])->withInput();
        }

        // Vérifier si l'entreprise est bloquée
        if ($user->company && $user->company->is_blocked) {
            return back()->withErrors([
                'email_adresse' => 'Votre entreprise est actuellement bloquée pour cause d’abonnement impayé.'
            ])->withInput();
        }

        // Authentifier manuellement, puis changer d'identifiant de session :
        // un identifiant connu avant la connexion ne doit plus rien ouvrir après.
        Auth::login($user);
        $request->session()->regenerate();
        $user->update(['is_online' => 1]);

        if ($user->isSuperAdmin()) {
            return redirect()->route('superadmin.dashboard');
        }

        // Chacun repart de son espace, offre comprise : il y retrouve ses
        // comptabilités. Le Pack Entreprise n'en tient qu'une, mais elle s'y
        // affiche comme les autres.
        //
        // Un compte sans rôle y va aussi : il n'a encore aucun dossier, et
        // c'est là qu'il en ouvre un — il en sera l'administrateur. L'envoyer
        // sur « non autorisé » l'enfermait dehors.
        return redirect()->route('accountant.space');
    }

    public function loginCompany(Request $request)
    {
        $request->validate([
            'email_adresse' => 'required|email',
            'company_code' => 'required|string',
        ]);

        // Pas de mot de passe sur cette connexion (décision du propriétaire) :
        // on limite au moins les essais, par email + IP et par IP seule.
        $cle = self::cleLimiteConnexion('entreprise', $request->email_adresse, (string) $request->ip());
        $cleIp = 'connexion:entreprise-ip:' . $request->ip();

        if (RateLimiter::tooManyAttempts($cle, self::ESSAIS_MAX)
            || RateLimiter::tooManyAttempts($cleIp, self::ESSAIS_MAX_PAR_IP)) {
            $secondes = max(RateLimiter::availableIn($cle), RateLimiter::availableIn($cleIp));

            return back()->withErrors([
                'company_code' => self::messageTropDEssais($secondes),
            ])->withInput($request->only('email_adresse'))->with('active_tab', 'entreprise');
        }

        $echec = function () use ($cle, $cleIp) {
            RateLimiter::hit($cle, self::DUREE_BLOCAGE);
            RateLimiter::hit($cleIp, self::DUREE_BLOCAGE);
        };

        // 1. Trouver l'entreprise par son code généré unique
        $company = \App\Models\Company::where('company_code', $request->company_code)->first();

        if (!$company) {
            $echec();

            return back()->withErrors(['company_code' => 'Code d’entreprise invalide.'])->withInput()->with('active_tab', 'entreprise');
        }

        if ($company->is_blocked) {
            $echec();

            return back()->withErrors(['company_code' => 'Cette entreprise est bloquée.'])->withInput()->with('active_tab', 'entreprise');
        }

        // 2. Trouver l'utilisateur lié à cette entreprise par email
        $user = User::where('email_adresse', $request->email_adresse)
            ->where(function ($query) use ($company) {
                $query->where('company_id', $company->id)
                      ->orWhereHas('companies', function ($q) use ($company) {
                          $q->where('companies.id', $company->id);
                      });
            })
            ->first();

        if (!$user) {
            $echec();

            return back()->withErrors(['email_adresse' => 'Aucun utilisateur avec cet email n’est associé à cette entreprise.'])->withInput()->with('active_tab', 'entreprise');
        }

        if (!$user->is_active) {
            return back()->withErrors(['email_adresse' => 'Ce compte utilisateur est désactivé.'])->withInput()->with('active_tab', 'entreprise');
        }

        // Le super administrateur ouvre toute la plateforme : il se connecte
        // avec son mot de passe, jamais avec un code d'entreprise et un email.
        if ($user->isSuperAdmin()) {
            $echec();

            return back()->withErrors(['email_adresse' => 'Ce compte se connecte avec son mot de passe.'])->withInput()->with('active_tab', 'entreprise');
        }

        RateLimiter::clear($cle);

        // 3. Connecter directement l'utilisateur, avec un nouvel identifiant de session
        Auth::login($user);
        $request->session()->regenerate();
        $user->update(['is_online' => 1]);

        // Définir la compagnie active en session
        session(['current_company_id' => $company->id]);

        if ($user->isSuperAdmin()) {
            return redirect()->route('superadmin.dashboard');
        }

        // La comptabilité est ouverte : c'est elle qui dit où aller. Celui qui
        // la tient — créateur ou affecté en administrateur — va au tableau de
        // bord d'administration, les autres au leur. Le rôle du compte ne
        // décide plus seul : un créateur sans rôle tient pourtant son dossier.
        return redirect()->route($user->gereLaComptabiliteCourante()
            ? 'admin.dashboard'
            : 'comptable.comptdashboard');
    }


    public function logout(Request $request)
    {
        try {
            /** @var \App\Models\User|null $user */
            $user = Auth::user();

            if ($user) {
                $user->update(['is_online' => 0]);
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', 'Vous avez été déconnecté avec succès.');
        } catch (\Throwable $e) {
            Log::error('Erreur lors de la déconnexion : ' . $e->getMessage());
            return redirect()->route('login')->withErrors([
                'email_adresse' => 'Erreur lors de la déconnexion. Veuillez réessayer.'
            ]);
        }
    }
}
