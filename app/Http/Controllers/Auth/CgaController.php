<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Cga\CgaConnect;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class CgaController extends Controller
{
    /**
     * Connecter l'utilisateur dont l'id est donné et le rediriger vers son espace.
     * Route web, protégée par la signature du lien (middleware « signed »).
     */
    public function connexion(int $userId): RedirectResponse
    {
        // Liaison retirée : même un lien déjà émis n'ouvre plus rien.
        if (!CgaConnect::active()) {
            CgaConnect::journaliser('refus', $userId, 'Connexion avec la liaison retirée');
            self::retourLogin('La connexion par CGA Connect est désactivée.');
        }

        $user = User::with('company')->find($userId);

        // Mêmes règles que la connexion classique : un compte désactivé ne se connecte pas
        if ($motif = CgaConnect::refus($user)) {
            CgaConnect::journaliser('refus', $userId, $motif);
            self::retourLogin($motif);
        }

        Auth::login($user);
        $user->update(['is_online' => 1]);

        // Régénérer l'ID de session après connexion (protection contre la fixation de session)
        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        CgaConnect::journaliser('connexion', $user->id);
        CgaConnect::marquerUtilisation();

        // Comme après la connexion classique : chacun repart de son espace.
        return redirect()->route('accountant.space');
    }

    /**
     * Interrompre la connexion : retour sur la page de login, l'erreur affichée en alerte
     */
    public static function retourLogin(string $message): never
    {
        throw new HttpResponseException(
            redirect()->route('login')->with('error', $message)
        );
    }

    /**
     * Lien de connexion CGA signé pour l'utilisateur donné, valable 5 minutes.
     * Route API, réservée à l'application CGA (clé X-CGA-Key).
     */
    public function cgaGenerateLink(int $userId): JsonResponse
    {
        $user = User::with('company')->find($userId);

        if ($motif = CgaConnect::refus($user)) {
            CgaConnect::journaliser('refus', $userId, 'Lien refusé : ' . $motif);

            return response()->json(['message' => $motif], $user ? 403 : 404);
        }

        $lien = CgaConnect::lien($user->id);
        CgaConnect::journaliser('lien', $user->id);
        CgaConnect::marquerUtilisation();

        return response()->json([
            'url' => $lien['url'],
            'expire_le' => $lien['expire_le']->toIso8601String(),
            'duree_minutes' => CgaConnect::DUREE_LIEN_MINUTES,
        ]);
    }
}
