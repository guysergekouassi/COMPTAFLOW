<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\EquipeDossier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * « Équipe & accès » : une seule page, trois onglets.
 *
 *  - Membres       : les utilisateurs de l'entreprise ouverte   (user_management)
 *  - Habilitations : ce que chacun peut ouvrir, par rubrique    (admin.habilitations.index)
 *  - Ajouter       : créer un administrateur ou un collaborateur (admin.admins.create)
 *
 * Tout se rapporte à l'entreprise de la session : on n'y voit, ni n'y crée,
 * ni n'y modifie personne d'une autre entreprise.
 */
class EquipeController extends Controller
{
    public const ONGLETS = [
        'membres' => 'user_management',
        'habilitations' => 'admin.habilitations.index',
        'ajouter' => 'admin.admins.create',
    ];

    public function index(Request $request)
    {
        $moi = Auth::user();
        $equipe = EquipeDossier::courante();

        $onglets = array_filter(self::ONGLETS, fn ($cle) => $moi->hasPermission($cle));
        $onglet = array_key_exists($request->query('onglet'), $onglets)
            ? $request->query('onglet')
            : array_key_first($onglets);

        $membres = $equipe ? $equipe->membres() : collect();
        $activites = $equipe ? $equipe->dernieresActivites($membres) : [];

        $lignes = $membres->map(function (User $u) use ($equipe, $activites, $moi) {
            $droits = $equipe->droits($u);
            $type = $equipe->type($u);

            return [
                'user' => $u,
                'type' => $type,
                'libelle_type' => EquipeDossier::libelleType($type),
                'statut' => EquipeDossier::statut($u),
                'droits' => $droits,
                'derniere' => $activites[$u->id] ?? null,
                'moi' => $u->id === $moi->id,
                'modifiable' => $u->id !== $moi->id && !$equipe->estProprietaire($u),
                'rattache' => $equipe->compteRattache($u),
            ];
        });

        $mesDroits = $equipe ? $equipe->droits($moi) : ['total' => false, 'cles' => []];

        return view('admin.equipe.index', [
            'entreprise' => $equipe?->entreprise,
            'onglets' => $onglets,
            'onglet' => $onglet,
            'lignes' => $lignes,
            'sections' => EquipeDossier::sections(),
            'pages' => config('accounting_permissions.pages', []),
            'pagesLibres' => config('accounting_permissions.pages_libres', []),
            'preregles' => config('accounting_permissions.role_permissions_map', []),
            'types' => EquipeDossier::TYPES,
            'mesDroits' => $mesDroits,
            'utilisateurChoisi' => (int) $request->query('utilisateur'),
        ]);
    }

    /** Création d'un utilisateur, toujours dans l'entreprise ouverte. */
    public function store(Request $request)
    {
        $equipe = $this->equipeOuEchec();
        $moi = Auth::user();

        $request->merge(['nouveau_courriel' => mb_strtolower(trim((string) $request->input('nouveau_courriel')))]);

        $donnees = $request->validate([
            'prenom' => 'required|string|max:255',
            'nom' => 'required|string|max:255',
            'nouveau_courriel' => ['required', 'email', 'max:191', Rule::unique('users', 'email_adresse')],
            'nouveau_secret' => ['required', 'string', 'min:10', 'max:191', 'confirmed', function ($attr, $valeur, $echec) {
                if (!preg_match('/[a-z]/', $valeur) || !preg_match('/[A-Z]/', $valeur)) {
                    $echec('Le mot de passe doit contenir au moins une minuscule et une majuscule.');
                }
                if (!preg_match('/\d/', $valeur)) {
                    $echec('Le mot de passe doit contenir au moins un chiffre.');
                }
                if (!preg_match('/[^A-Za-z0-9]/', $valeur)) {
                    $echec('Le mot de passe doit contenir au moins un caractère spécial (ex. ! ? # @).');
                }
            }],
            'type' => ['required', Rule::in(array_keys(EquipeDossier::TYPES))],
            'habilitations' => 'exclude_if:type,administrateur|required|array|min:1',
            'habilitations.*' => 'string',
        ], [
            'prenom.required' => 'Le prénom est obligatoire.',
            'nom.required' => 'Le nom est obligatoire.',
            'nouveau_courriel.required' => "L'adresse email est obligatoire.",
            'nouveau_courriel.email' => "Cette adresse email n'est pas valide (exemple : jean.dupont@entreprise.ci).",
            'nouveau_courriel.unique' => 'Un compte utilise déjà cette adresse email.',
            'nouveau_courriel.max' => "L'adresse email est trop longue.",
            'nouveau_secret.required' => 'Le mot de passe provisoire est obligatoire.',
            'nouveau_secret.min' => 'Le mot de passe doit contenir au moins 10 caractères.',
            'nouveau_secret.confirmed' => 'Les deux mots de passe ne correspondent pas.',
            'type.required' => 'Choisissez le type de compte.',
            'type.in' => 'Type de compte inconnu.',
            'habilitations.required' => 'Cochez au moins une habilitation pour ce type de compte.',
            'habilitations.min' => 'Cochez au moins une habilitation pour ce type de compte.',
        ]);

        $total = $donnees['type'] === 'administrateur';
        $cles = $total ? null : array_keys(EquipeDossier::filtrer($donnees['habilitations'] ?? []));

        if (!$total && $cles === []) {
            return back()->withInput($request->except('nouveau_secret', 'nouveau_secret_confirmation'))
                ->withErrors(['habilitations' => 'Cochez au moins une habilitation pour ce type de compte.']);
        }

        if ($refus = $this->depasseMesDroits($equipe, $moi, $cles)) {
            return back()->withInput($request->except('nouveau_secret', 'nouveau_secret_confirmation'))
                ->withErrors(['habilitations' => $refus]);
        }

        $nouveau = DB::transaction(function () use ($donnees, $total, $cles, $equipe, $moi) {
            $nouveau = User::create([
                'name' => $donnees['prenom'],
                'last_name' => $donnees['nom'],
                'email_adresse' => $donnees['nouveau_courriel'],
                'password' => Hash::make($donnees['nouveau_secret']),
                'role' => $donnees['type'] === 'collaborateur' ? null : 'admin',
                'company_id' => $equipe->entreprise->id,
                'is_active' => true,
                'pack' => $moi->pack ?? 'cabinet',
                'habilitations' => $total ? User::catalogueMetier() : array_fill_keys($cles, '1'),
                'created_by_id' => $moi->id,
            ]);

            $equipe->enregistrerDroits($nouveau, $cles);

            // Le collaborateur rejoint le cabinet qui porte ce dossier.
            if ($equipe->entreprise->cabinet_id && Schema::hasTable('cabinet_user')) {
                DB::table('cabinet_user')->updateOrInsert(
                    ['cabinet_id' => $equipe->entreprise->cabinet_id, 'user_id' => $nouveau->id],
                    ['role' => 'collaborateur', 'updated_at' => now(), 'created_at' => now()]
                );
            }

            return $nouveau;
        });

        return redirect()->route('user_management', ['onglet' => 'membres'])
            ->with('success', EquipeDossier::TYPES[$donnees['type']] . ' « ' . $nouveau->name . ' ' . $nouveau->last_name
                . ' » créé dans ' . $equipe->entreprise->company_name . '.');
    }

    /** Habilitations d'un membre sur l'entreprise ouverte. */
    public function updateHabilitations(Request $request, $id)
    {
        $equipe = $this->equipeOuEchec();
        $moi = Auth::user();
        $cible = $equipe->membreOuEchec($id);

        $refus = match (true) {
            $cible->id === $moi->id => 'Vous ne pouvez pas modifier vos propres habilitations.',
            $equipe->estProprietaire($cible) => "Le propriétaire de la comptabilité garde toujours l'accès total.",
            default => null,
        };

        if (!$refus) {
            $request->validate([
                'acces' => 'required|in:total,personnalise',
                'habilitations' => 'exclude_if:acces,total|required|array|min:1',
                'habilitations.*' => 'string',
            ], [
                'habilitations.required' => 'Cochez au moins une habilitation, ou accordez l\'accès total.',
                'habilitations.min' => 'Cochez au moins une habilitation, ou accordez l\'accès total.',
            ]);

            $cles = $request->input('acces') === 'total'
                ? null
                : array_keys(EquipeDossier::filtrer($request->input('habilitations', [])));

            $refus = $cles === [] ? 'Cochez au moins une habilitation, ou accordez l\'accès total.'
                : $this->depasseMesDroits($equipe, $moi, $cles);

            if (!$refus) {
                $equipe->enregistrerDroits($cible, $cles);
                $message = 'Habilitations de ' . $cible->name . ' ' . $cible->last_name . ' enregistrées'
                    . ($cles === null ? ' (accès total).' : ' (' . count($cles) . ' habilitation(s)).');

                return $request->expectsJson()
                    ? response()->json(['message' => $message, 'droits' => $equipe->droits($cible)])
                    : redirect()->route('user_management', ['onglet' => 'habilitations', 'utilisateur' => $cible->id])->with('success', $message);
            }
        }

        return $request->expectsJson()
            ? response()->json(['message' => $refus], 422)
            : redirect()->route('user_management', ['onglet' => 'habilitations', 'utilisateur' => $cible->id])->with('error', $refus);
    }

    /** Nom, prénom et adresse d'un membre. */
    public function modifier(Request $request, $id)
    {
        $equipe = $this->equipeOuEchec();
        $cible = $equipe->membreOuEchec($id);

        if ($cible->id === Auth::id() || $equipe->estProprietaire($cible)) {
            return back()->with('error', "Ce compte se modifie depuis son propre profil.");
        }

        $request->merge(['email_adresse' => mb_strtolower(trim((string) $request->input('email_adresse')))]);
        $donnees = $request->validate([
            'name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email_adresse' => ['required', 'email', 'max:191', Rule::unique('users', 'email_adresse')->ignore($cible->id)],
        ], [
            'name.required' => 'Le prénom est obligatoire.',
            'last_name.required' => 'Le nom est obligatoire.',
            'email_adresse.required' => "L'adresse email est obligatoire.",
            'email_adresse.email' => "Cette adresse email n'est pas valide.",
            'email_adresse.unique' => 'Un autre compte utilise déjà cette adresse email.',
        ]);

        $cible->update($donnees);

        return redirect()->route('user_management', ['onglet' => 'membres'])->with('success', 'Informations de ' . $cible->name . ' mises à jour.');
    }

    /** Supprime un compte qui n'appartient qu'à cette entreprise. */
    public function supprimer($id)
    {
        $equipe = $this->equipeOuEchec();
        $cible = $equipe->membreOuEchec($id);

        if ($cible->id === Auth::id() || $equipe->estProprietaire($cible)) {
            return back()->with('error', 'Ce compte ne peut pas être supprimé depuis cet écran.');
        }

        $ailleurs = DB::table('company_user')->where('user_id', $cible->id)
            ->where('company_id', '!=', $equipe->entreprise->id)->exists()
            || ($cible->company_id && !$equipe->compteRattache($cible));

        if ($ailleurs) {
            return back()->with('error', 'Ce compte travaille aussi pour une autre entreprise : retirez-lui plutôt l\'accès depuis « Contrôle d\'accès ».');
        }

        $nom = $cible->name . ' ' . $cible->last_name;
        $cible->delete();

        return redirect()->route('user_management', ['onglet' => 'membres'])->with('success', "Le compte de {$nom} a été supprimé.");
    }

    private function equipeOuEchec(): EquipeDossier
    {
        $equipe = EquipeDossier::courante();
        abort_if(!$equipe, 404, 'Aucune comptabilité ouverte.');

        return $equipe;
    }

    /**
     * Personne ne donne plus qu'il n'a : un accès restreint ne peut accorder
     * ni l'accès total, ni une habilitation qu'il ne possède pas.
     */
    private function depasseMesDroits(EquipeDossier $equipe, User $moi, ?array $cles): ?string
    {
        if ($moi->isSuperAdmin()) {
            return null;
        }
        $mes = $equipe->droits($moi);
        if ($mes['total']) {
            return null;
        }
        if ($cles === null) {
            return "Seul un compte disposant de l'accès total peut accorder l'accès total.";
        }
        $hors = array_diff($cles, $mes['cles']);

        return $hors === [] ? null
            : 'Vous ne pouvez accorder que des habilitations que vous possédez vous-même.';
    }
}
