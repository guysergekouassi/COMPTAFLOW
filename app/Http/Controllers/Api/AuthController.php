<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\AuthController as WebAuthController;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/login",
     *     summary="Connecter un utilisateur mobile",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email", "password"},
     *             @OA\Property(property="email", type="string", format="email", example="user@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password123")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Succès"),
     *     @OA\Response(response=422, description="Erreur de validation")
     * )
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'device_name' => 'required',
        ]);

        $cle = WebAuthController::cleLimiteConnexion('api', $request->email, (string) $request->ip());
        $cleIp = 'connexion:api-ip:' . $request->ip();

        if (RateLimiter::tooManyAttempts($cle, WebAuthController::ESSAIS_MAX)
            || RateLimiter::tooManyAttempts($cleIp, WebAuthController::ESSAIS_MAX_PAR_IP)) {
            $secondes = max(RateLimiter::availableIn($cle), RateLimiter::availableIn($cleIp));

            return response()->json([
                'message' => WebAuthController::messageTropDEssais($secondes),
                'retry_after' => $secondes,
            ], 429)->header('Retry-After', (string) $secondes);
        }

        $user = User::where('email_adresse', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            RateLimiter::hit($cle, WebAuthController::DUREE_BLOCAGE);
            RateLimiter::hit($cleIp, WebAuthController::DUREE_BLOCAGE);

            throw ValidationException::withMessages([
                'email' => ['Les identifiants sont incorrects.'],
            ]);
        }

        RateLimiter::clear($cle);

        if ($user->is_blocked) {
            return response()->json([
                'message' => 'Votre compte est bloqué.',
                'reason' => $user->block_reason
            ], 403);
        }

        // Mêmes refus qu'à la connexion web : compte désactivé (ou pas encore
        // activé), entreprise bloquée. Un jeton n'était refusé qu'au blocage.
        if ($motif = $user->motifBlocageConnexion()) {
            return response()->json(['message' => $motif], 403);
        }

        $token = $user->createToken($request->device_name)->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'last_name' => $user->last_name,
                'email' => $user->email_adresse,
                'role' => $user->role,
                'company_id' => $user->company_id,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnecté avec succès']);
    }
}
