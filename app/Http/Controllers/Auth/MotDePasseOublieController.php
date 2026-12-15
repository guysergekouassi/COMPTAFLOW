<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\ReinitialisationImpossible;
use App\Notifications\ReinitialisationMotDePasse;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * « Mot de passe oublié » : demande d'un lien par email, puis choix d'un
 * nouveau mot de passe. Repose sur le broker de mots de passe de Laravel
 * (jeton haché dans `password_reset_tokens`, à usage unique, 60 minutes),
 * adapté à la colonne `email_adresse` des comptes.
 */
class MotDePasseOublieController extends Controller
{
    /** Demandes de lien : par adresse IP et par adresse email. */
    private const DEMANDES_PAR_IP = 5;
    private const DEMANDES_PAR_EMAIL = 3;
    /** Tentatives de réinitialisation (devinette de jeton) par adresse IP. */
    private const ESSAIS_PAR_IP = 10;
    private const FENETRE_SECONDES = 600;

    public const MESSAGE_NEUTRE = 'Si un compte ComptaFlow correspond à cette adresse, un email contenant un lien de réinitialisation vient de lui être envoyé. Pensez à vérifier vos courriers indésirables.';
    public const MESSAGE_LIEN_INVALIDE = 'Ce lien de réinitialisation est invalide ou a expiré. Demandez-en un nouveau.';

    public function demande()
    {
        return view('auth.mot_de_passe.demande');
    }

    public function envoyer(Request $request)
    {
        $request->merge(['email_adresse' => mb_strtolower(trim((string) $request->input('email_adresse')))]);
        $request->validate(
            ['email_adresse' => 'required|email|max:191'],
            [
                'email_adresse.required' => 'Indiquez votre adresse email.',
                'email_adresse.email' => "Cette adresse email n'est pas valide (exemple : vous@entreprise.com).",
            ]
        );
        $email = $request->input('email_adresse');

        $cles = [
            'mdp-oublie-ip|' . $request->ip() => self::DEMANDES_PAR_IP,
            'mdp-oublie-email|' . sha1($email) => self::DEMANDES_PAR_EMAIL,
        ];
        if ($refus = $this->limiter($cles)) {
            return $refus;
        }

        $user = User::with('company')->whereRaw('LOWER(email_adresse) = ?', [$email])->first();

        if ($user) {
            try {
                if ($motif = $user->motifBlocageConnexion()) {
                    // Pas de lien : le titulaire reçoit l'explication par email,
                    // la page reste la même que pour une adresse inconnue.
                    $user->notify(new ReinitialisationImpossible($motif));
                    $this->journal($request, $user, 'PASSWORD_RESET_REQUEST', 'Demande de réinitialisation refusée : compte bloqué ou désactivé');
                } else {
                    $statut = Password::broker()->sendResetLink(['email_adresse' => $user->email_adresse]);
                    if ($statut === Password::RESET_LINK_SENT) {
                        $this->journal($request, $user, 'PASSWORD_RESET_REQUEST', 'Lien de réinitialisation du mot de passe envoyé');
                    }
                }
            } catch (\Throwable $e) {
                // Mailer mal configuré : on le consigne, sans rien révéler.
                Log::error('Mot de passe oublié : envoi impossible — ' . $e->getMessage(), ['user_id' => $user->id]);
            }
        }

        return back()->with('status', self::MESSAGE_NEUTRE);
    }

    public function formulaire(Request $request, string $token)
    {
        $email = (string) $request->query('email', '');

        if (!$request->hasValidSignature() || $email === '') {
            return view('auth.mot_de_passe.lien_invalide');
        }

        $user = User::where('email_adresse', $email)->first();
        if (!$user || !Password::broker()->tokenExists($user, $token)) {
            return view('auth.mot_de_passe.lien_invalide');
        }

        return view('auth.mot_de_passe.nouveau', [
            'token' => $token,
            'email' => $email,
            'motif' => $user->motifBlocageConnexion(),
        ]);
    }

    public function reinitialiser(Request $request)
    {
        if ($refus = $this->limiter(['mdp-reinit-ip|' . $request->ip() => self::ESSAIS_PAR_IP])) {
            return $refus;
        }

        $request->validate([
            'token' => 'required|string',
            'email_adresse' => 'required|email',
            'password' => ['required', 'string', 'min:8', 'max:191', 'confirmed', self::regleMotDePasse()],
        ], [
            'password.required' => 'Choisissez un nouveau mot de passe.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.max' => 'Le mot de passe est trop long (191 caractères au plus).',
            'password.confirmed' => 'Les deux mots de passe ne correspondent pas.',
        ]);

        $broker = Password::broker();
        $user = User::with('company')->where('email_adresse', $request->input('email_adresse'))->first();

        if (!$user || !$broker->tokenExists($user, $request->input('token'))) {
            return back()->withErrors(['token' => self::MESSAGE_LIEN_INVALIDE]);
        }

        // Le lien est authentique : on peut dire clairement pourquoi on refuse.
        if ($motif = $user->motifBlocageConnexion()) {
            $broker->deleteToken($user);
            $this->journal($request, $user, 'PASSWORD_RESET', 'Réinitialisation refusée : compte bloqué ou désactivé');

            return back()->withErrors(['token' => $motif]);
        }

        $statut = $broker->reset(
            $request->only('email_adresse', 'password', 'password_confirmation', 'token'),
            function (User $user, string $motDePasse) use ($request) {
                $user->forceFill(['password' => Hash::make($motDePasse)]);
                if (Schema::hasColumn($user->getTable(), 'remember_token')) {
                    $user->setRememberToken(Str::random(60));
                }
                $user->save();

                $this->fermerLesSessions($user);
                event(new PasswordReset($user));
                $this->journal($request, $user, 'PASSWORD_RESET', 'Mot de passe réinitialisé par email');
            }
        );

        if ($statut !== Password::PASSWORD_RESET) {
            return back()->withErrors(['token' => self::MESSAGE_LIEN_INVALIDE]);
        }

        return redirect()->route('login')
            ->with('status', 'Votre mot de passe a été réinitialisé. Connectez-vous avec votre nouveau mot de passe.');
    }

    /** Même règle que la création des comptes : au moins 8 caractères, lettres et chiffres. */
    public static function regleMotDePasse(): \Closure
    {
        return function ($attribut, $valeur, $echec) {
            if (!preg_match('/[A-Za-z]/', (string) $valeur) || !preg_match('/\d/', (string) $valeur)) {
                $echec('Le mot de passe doit contenir des lettres et des chiffres.');
            }
        };
    }

    /**
     * Compte chaque clé ; renvoie la réponse de refus si l'une a dépassé sa
     * limite, sans compter la tentative refusée.
     */
    private function limiter(array $cles)
    {
        foreach ($cles as $cle => $max) {
            if (RateLimiter::tooManyAttempts($cle, $max)) {
                $minutes = max(1, (int) ceil(RateLimiter::availableIn($cle) / 60));

                return back()->withInput()->withErrors([
                    'email_adresse' => "Trop de tentatives. Réessayez dans {$minutes} minute" . ($minutes > 1 ? 's' : '') . '.',
                ]);
            }
        }
        foreach ($cles as $cle => $max) {
            RateLimiter::hit($cle, self::FENETRE_SECONDES);
        }

        return null;
    }

    /** Ferme toutes les sessions ouvertes du compte (pilote « database »). */
    private function fermerLesSessions(User $user): void
    {
        try {
            if (config('session.driver') === 'database') {
                $table = config('session.table', 'sessions');
                $connexion = config('session.connection');
                if (Schema::connection($connexion)->hasTable($table)) {
                    DB::connection($connexion)->table($table)->where('user_id', $user->id)->delete();
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Mot de passe oublié : sessions non fermées — ' . $e->getMessage(), ['user_id' => $user->id]);
        }
    }

    private function journal(Request $request, User $user, string $action, string $description): void
    {
        if (!class_exists(AuditLog::class) || !Schema::hasTable('audit_logs')) {
            return;
        }
        try {
            AuditLog::create([
                'user_id' => $user->id,
                'company_id' => $user->company_id,
                'action' => $action,
                'model_type' => User::class,
                'model_id' => $user->id,
                'description' => $description,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Mot de passe oublié : journal d\'audit non écrit — ' . $e->getMessage());
        }
    }
}
