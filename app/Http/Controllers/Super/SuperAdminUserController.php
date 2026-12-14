<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use App\Services\Gouvernance\CascadeSuppression;
use App\Services\Rattachements;
use App\Support\EquipeDossier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Gouvernance › Utilisateurs.
 *
 * La liste, la grande fenêtre de modification (identité, accès, rattachement
 * et habilitations sur l'entreprise choisie) et la suppression annoncée par
 * sa cascade réelle. La création passe par « Nouvel utilisateur ».
 */
class SuperAdminUserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query()->orderByRaw("CASE WHEN role = 'super_admin' THEN 0 WHEN role = 'admin' THEN 1 ELSE 2 END")->orderBy('name');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email_adresse', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $request->role === 'aucun'
                ? $query->whereNull('role')
                : $query->where('role', $request->role);
        }

        // Les personnes vraiment rattachées au dossier, son créateur compris.
        if ($request->filled('company_id')) {
            $dossier = Company::find($request->integer('company_id'));
            $rattachees = $dossier ? Rattachements::personnesDe($dossier)->pluck('id')->all() : [];
            $query->whereIn('id', $rattachees ?: [0]);
        }

        if ($request->filled('statut')) {
            match ($request->statut) {
                'actif' => $query->where('is_active', 1)->where(fn ($q) => $q->whereNull('is_blocked')->orWhere('is_blocked', 0)),
                'desactive' => $query->where('is_active', 0),
                'suspendu' => $query->where('is_blocked', 1),
                default => null,
            };
        }

        $users = $query->paginate(20)->appends($request->query());

        $companies = Company::orderBy('company_name')->get(['id', 'company_name']);
        $nomsEntreprises = $companies->pluck('company_name', 'id');

        $rattachements = [];
        $titres = [];
        $fiches = [];
        foreach ($users as $u) {
            $rattachements[$u->id] = Rattachements::nomsDesComptabilitesDe($u);
            $titres[$u->id] = Rattachements::libelleDuRole($u);
            $fiches[$u->id] = $this->fiche($u, $rattachements[$u->id]->keys()->all());
        }

        $kpi = [
            'total' => User::count(),
            'admins' => User::where('role', 'admin')->count(),
            'collaborateurs' => User::whereNull('role')->orWhere('role', 'comptable')->count(),
            'actifs' => User::where('is_active', 1)->count(),
            'suspendus' => User::where('is_blocked', 1)->count(),
        ];

        return view('superadmin.gouvernance.utilisateurs', [
            'titre' => 'Utilisateurs',
            'users' => $users,
            'companies' => $companies,
            'rattachements' => $rattachements,
            'titres' => $titres,
            'fiches' => $fiches,
            'kpi' => $kpi,
            'sections' => EquipeDossier::sections(),
            'aOuvrir' => $request->integer('modifier') ?: null,
        ]);
    }

    /**
     * Ce que la fenêtre de modification affiche d'un compte : identité, et ses
     * droits sur chacune de ses comptabilités.
     */
    private function fiche(User $u, array $comptabilites): array
    {
        $droits = [];
        foreach ($comptabilites as $id) {
            $company = Company::find($id);
            if (!$company) {
                continue;
            }
            $equipe = new EquipeDossier($company);
            $d = $equipe->droits($u);
            $type = $equipe->type($u);
            $droits[$id] = [
                'type' => $type === 'proprietaire' ? 'administrateur' : $type,
                'proprietaire' => $type === 'proprietaire',
                'cles' => $d['cles'],
            ];
        }

        return [
            'id' => $u->id,
            'name' => $u->name,
            'last_name' => $u->last_name,
            'email_adresse' => $u->email_adresse,
            'is_active' => (bool) $u->is_active,
            'is_blocked' => (bool) $u->is_blocked,
            'super_admin' => $u->isSuperAdmin(),
            'company_id' => $u->company_id && isset($droits[$u->company_id]) ? (int) $u->company_id : (array_key_first($droits) ?: null),
            'droits' => $droits,
            'action' => route('superadmin.users.update', $u->id),
        ];
    }

    /** Anciennes URL de création : tout passe par « Nouvel utilisateur ». */
    public function create()
    {
        return redirect()->route('superadmin.creation.utilisateur', ['type' => 'collaborateur']);
    }

    public function createAdmin()
    {
        return redirect()->route('superadmin.creation.utilisateur', ['type' => 'administrateur']);
    }

    /** La modification s'ouvre dans la grande fenêtre de la liste. */
    public function edit($id)
    {
        $user = User::findOrFail($id);

        return redirect()->route('superadmin.users', ['modifier' => $user->id, 'search' => $user->email_adresse]);
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->merge(['email_adresse' => mb_strtolower(trim((string) $request->input('email_adresse')))]);

        $donnees = $request->validate([
            'name' => 'required|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'email_adresse' => ['required', 'email', 'max:191', Rule::unique('users', 'email_adresse')->ignore($user->id)],
            'password' => 'nullable|string|min:8|confirmed',
            'is_active' => 'required|boolean',
            'company_id' => 'nullable|exists:companies,id',
            'type' => ['nullable', Rule::in(array_keys(EquipeDossier::TYPES))],
            'habilitations' => 'nullable|array',
            'habilitations.*' => 'string',
        ], [
            'name.required' => 'Le prénom est obligatoire.',
            'email_adresse.required' => "L'adresse email est obligatoire.",
            'email_adresse.email' => "Cette adresse email n'est pas valide (exemple : jean.dupont@entreprise.ci).",
            'email_adresse.unique' => 'Un autre compte utilise déjà cette adresse email.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'Les deux mots de passe ne correspondent pas.',
            'company_id.exists' => "Cette entreprise n'existe pas.",
            'type.in' => 'Type de compte inconnu.',
        ]);

        $type = $donnees['type'] ?? null;
        $cles = $type && $type !== 'administrateur' ? array_keys(EquipeDossier::filtrer($donnees['habilitations'] ?? [])) : null;
        if ($type && $type !== 'administrateur' && !$user->isSuperAdmin() && !empty($donnees['company_id']) && $cles === []) {
            return $this->refus($request, 'habilitations', 'Cochez au moins une habilitation pour ce type de compte.');
        }

        DB::transaction(function () use ($user, $donnees, $type, $cles) {
            $champs = [
                'name' => $donnees['name'],
                'last_name' => $donnees['last_name'] ?? '',
                'email_adresse' => $donnees['email_adresse'],
                'is_active' => (bool) $donnees['is_active'],
            ];
            if (!empty($donnees['password'])) {
                $champs['password'] = Hash::make($donnees['password']);
            }

            // Un super administrateur garde son rôle : le formulaire ne le
            // propose pas, et l'enregistrer le dégraderait au passage.
            if (!$user->isSuperAdmin()) {
                if (!empty($donnees['company_id'])) {
                    $champs['company_id'] = (int) $donnees['company_id'];
                }
                if ($type) {
                    $champs['role'] = $type === 'collaborateur' ? null : 'admin';
                }
            }
            $user->forceFill($champs)->save();

            if (!$user->isSuperAdmin() && $type && !empty($donnees['company_id'])) {
                $company = Company::findOrFail($donnees['company_id']);
                (new EquipeDossier($company))->enregistrerDroits($user->fresh(), $type === 'administrateur' ? null : $cles);
            }
        });

        $message = 'Le compte de ' . trim($user->name . ' ' . $user->last_name) . ' a été mis à jour.';
        if ($request->expectsJson()) {
            session()->flash('success', $message);

            return response()->json(['ok' => true, 'message' => $message]);
        }

        return redirect()->route('superadmin.users')->with('success', $message);
    }

    private function refus(Request $request, string $champ, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'errors' => [$champ => [$message]]], 422);
        }

        return back()->withErrors([$champ => $message])->withInput();
    }

    /** Ce que la suppression de ce compte emporterait, lu dans la base. */
    public function apercuSuppression($id)
    {
        $user = User::findOrFail($id);
        if ($user->isSuperAdmin()) {
            return response()->json(['message' => 'Un super administrateur ne se supprime pas ici : voyez « Supervision interne ».'], 422);
        }

        return response()->json(['cascade' => CascadeSuppression::pourUtilisateur($user)]);
    }

    public function destroy(Request $request, $id)
    {
        $user = User::findOrFail($id);

        if ($user->isSuperAdmin()) {
            return redirect()->route('superadmin.users')
                ->with('error', 'Impossible de supprimer un super administrateur depuis cette page.');
        }

        $apercu = CascadeSuppression::pourUtilisateur($user);
        if ($apercu['saisie'] !== null && mb_strtolower(trim((string) $request->input('confirmation'))) !== mb_strtolower($apercu['saisie'])) {
            return redirect()->route('superadmin.users')
                ->with('error', "Suppression annulée : saisissez l'adresse « {$apercu['saisie']} » pour confirmer.");
        }

        $nom = $apercu['objet'];
        $user->delete();

        return redirect()->route('superadmin.users')->with('success', "Le compte de {$nom} a été supprimé.");
    }
}
