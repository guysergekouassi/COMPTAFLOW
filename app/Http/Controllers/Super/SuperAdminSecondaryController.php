<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Gouvernance\CascadeSuppression;
use App\Support\DroitsSuperAdmin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Gouvernance › Supervision interne : les super admins secondaires.
 *
 * Un super admin secondaire ne supervise pas une entreprise : c'est un super
 * admin aux droits limités. On lui confie des espaces de la console
 * (DroitsSuperAdmin::ESPACES) ; le middleware `superadmin` refuse tout le
 * reste. Seul le super admin principal gère cette page.
 */
class SuperAdminSecondaryController extends Controller
{
    private function reserveAuPrincipal(): void
    {
        abort_unless(Auth::user()?->isPrimarySuperAdmin(), 403, 'Réservé au super administrateur principal.');
    }

    public function index(Request $request)
    {
        $this->reserveAuPrincipal();

        $admins = User::where('role', 'super_admin')->where('super_admin_type', 'secondary')->orderBy('name')->get();

        return view('superadmin.gouvernance.supervision', [
            'titre' => 'Supervision interne',
            'admins' => $admins,
            'espaces' => DroitsSuperAdmin::ESPACES,
            'principaux' => User::where('role', 'super_admin')->where(fn ($q) => $q->whereNull('super_admin_type')->orWhere('super_admin_type', 'primary'))->get(),
            'nouveau' => $request->boolean('nouveau'),
        ]);
    }

    public function create()
    {
        return redirect()->route('superadmin.secondary.index', ['nouveau' => 1]);
    }

    private function valider(Request $request, ?User $user = null): array
    {
        $request->merge(['courriel' => mb_strtolower(trim((string) $request->input('courriel')))]);

        return $request->validate([
            'prenom' => 'required|string|max:100',
            'nom' => 'nullable|string|max:150',
            'courriel' => ['required', 'email', 'max:191', Rule::unique('users', 'email_adresse')->ignore($user?->id)],
            'secret' => [$user ? 'nullable' : 'required', 'string', 'min:10', 'max:191', 'confirmed', function ($a, $v, $echec) {
                if (!preg_match('/[A-Za-z]/', (string) $v) || !preg_match('/\d/', (string) $v)) {
                    $echec('Le mot de passe doit contenir des lettres et des chiffres.');
                }
            }],
            'espaces' => 'required|array|min:1',
            'espaces.*' => [Rule::in(DroitsSuperAdmin::cles())],
            'is_active' => 'nullable|boolean',
        ], [
            'prenom.required' => 'Le prénom est obligatoire.',
            'courriel.required' => "L'adresse email est obligatoire.",
            'courriel.email' => "Cette adresse email n'est pas valide (exemple : prenom.nom@comptaflow.ci).",
            'courriel.unique' => 'Un compte utilise déjà cette adresse email.',
            'secret.required' => 'Le mot de passe est obligatoire.',
            'secret.min' => 'Le mot de passe doit contenir au moins 10 caractères.',
            'secret.confirmed' => 'Les deux mots de passe ne correspondent pas.',
            'espaces.required' => 'Cochez au moins un espace à lui confier.',
            'espaces.min' => 'Cochez au moins un espace à lui confier.',
            'espaces.*.in' => 'Espace inconnu.',
        ]);
    }

    private function reponse(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            session()->flash('success', $message);

            return response()->json(['ok' => true, 'message' => $message, 'redirection' => route('superadmin.secondary.index')]);
        }

        return redirect()->route('superadmin.secondary.index')->with('success', $message);
    }

    public function store(Request $request)
    {
        $this->reserveAuPrincipal();
        $d = $this->valider($request);

        $user = new User();
        $user->forceFill([
            'name' => $d['prenom'],
            'last_name' => $d['nom'] ?? '',
            'email_adresse' => $d['courriel'],
            'password' => Hash::make($d['secret']),
            'role' => 'super_admin',
            'super_admin_type' => 'secondary',
            'supervised_companies' => [],
            'habilitations' => DroitsSuperAdmin::filtrer($d['espaces']),
            'company_id' => null,
            'is_active' => true,
            'created_by_id' => Auth::id(),
        ])->save();

        return $this->reponse($request, sprintf('%s est super admin secondaire, avec %d espace(s) confié(s).', trim($user->name . ' ' . $user->last_name), count($d['espaces'])));
    }

    public function update(Request $request, $id)
    {
        $this->reserveAuPrincipal();
        $user = User::findOrFail($id);
        abort_unless($user->isSecondarySuperAdmin(), 404);
        $d = $this->valider($request, $user);

        $champs = [
            'name' => $d['prenom'],
            'last_name' => $d['nom'] ?? '',
            'email_adresse' => $d['courriel'],
            'habilitations' => DroitsSuperAdmin::filtrer($d['espaces']),
            'is_active' => $request->boolean('is_active'),
        ];
        if (!empty($d['secret'])) {
            $champs['password'] = Hash::make($d['secret']);
        }
        $user->forceFill($champs)->save();

        return $this->reponse($request, 'Les droits de ' . trim($user->name . ' ' . $user->last_name) . ' sont à jour.');
    }

    public function apercuSuppression($id)
    {
        $this->reserveAuPrincipal();
        $user = User::findOrFail($id);
        abort_unless($user->isSecondarySuperAdmin(), 404);

        $c = CascadeSuppression::pourUtilisateur($user);
        $c['titre'] = 'Supprimer le super admin secondaire « ' . $c['objet'] . ' »';

        return response()->json(['cascade' => $c]);
    }

    public function destroy(Request $request, $id)
    {
        $this->reserveAuPrincipal();
        $user = User::findOrFail($id);
        abort_unless($user->isSecondarySuperAdmin(), 404);

        $c = CascadeSuppression::pourUtilisateur($user);
        if ($c['saisie'] !== null && mb_strtolower(trim((string) $request->input('confirmation'))) !== mb_strtolower($c['saisie'])) {
            return back()->with('error', "Suppression annulée : saisissez l'adresse « {$c['saisie']} » pour confirmer.");
        }

        $nom = $c['objet'];
        $user->delete();

        return redirect()->route('superadmin.secondary.index')->with('success', "Le super admin secondaire {$nom} a été supprimé.");
    }
}
