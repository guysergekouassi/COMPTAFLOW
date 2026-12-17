<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    /**
     * Redirect the user to Google OAuth.
     * $type can be: login, cabinet, entreprise, comptable
     */
    public function redirectToGoogle(string $type = 'login')
    {
        session(['google_register_type' => $type]);

        return Socialite::driver('google')
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    /**
     * Handle the Google OAuth callback.
     */
    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            return redirect()->route('login')->withErrors(['google' => 'Echec de la connexion Google. Veuillez reessayer.']);
        }

        $type = session('google_register_type', 'login');
        session()->forget('google_register_type');

        // Split Google name into name / last_name
        $nameParts = explode(' ', trim((string) $googleUser->getName()), 2);
        $prenom    = $nameParts[0] ?? '';
        $nom       = $nameParts[1] ?? '';

        // Try to find an existing user by google_id or email
        $user = User::where('google_id', $googleUser->getId())->first()
             ?? User::where('email_adresse', $googleUser->getEmail())->first();

        if (!$user) {
            // Nouveau venu : même parcours que l'inscription classique. On ne
            // crée rien et on n'envoie aucun courriel avant qu'il ait donné le
            // nom de son entreprise et choisi son pack.
            session([\App\Services\Inscription\InscriptionGoogle::SESSION => [
                'google_id' => (string) $googleUser->getId(),
                'email'     => (string) $googleUser->getEmail(),
                'avatar'    => $googleUser->getAvatar(),
                'prenom'    => $prenom,
                'nom'       => $nom,
                'type'      => $type,
            ]]);

            return redirect()->route('inscription.google.entreprise');
        }

        if (!$user->is_active && $user->inscription_en_attente_at) {
            return redirect()->route('login')->withErrors([
                'google' => 'Votre inscription est bien prise en compte et en cours de validation. Vous recevrez un email dès que votre accès sera ouvert.',
            ]);
        }

        $user->update([
            'google_id' => $googleUser->getId(),
            'avatar'    => $googleUser->getAvatar(),
            'is_online' => 1,
        ]);

        if (!$user->is_active) {
            return redirect()->route('login')->withErrors(['google' => 'Votre compte est desactive.']);
        }

        Auth::login($user);

        if ($user->role === 'super_admin') {
            return redirect()->route('superadmin.dashboard');
        }

        return redirect()->route('accountant.space');
    }
}
