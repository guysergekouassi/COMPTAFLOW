<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\EquipeDossier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Contrôle d'accès : pour chaque membre de l'entreprise ouverte, ce qu'il
 * peut ouvrir et l'état de son compte, avec les gestes qui vont avec.
 *
 *  - Activer / Désactiver : le compte peut, ou non, se connecter (is_active).
 *  - Suspendre / Rétablir  : coupure immédiate, motif obligatoire (is_blocked).
 *  - Révoquer l'accès      : la personne n'a plus accès à cette comptabilité.
 *
 * L'état d'un compte vaut pour toutes ses entreprises : seuls les comptes
 * rattachés à l'entreprise ouverte s'activent, se désactivent ou se
 * suspendent ici. Un compte prêté par une autre entreprise (cabinet) ne peut
 * qu'être retiré de celle-ci.
 */
class AccessController extends Controller
{
    public const ACTIONS = ['activer', 'desactiver', 'suspendre', 'retablir', 'revoquer'];

    public function index(Request $request)
    {
        $moi = Auth::user();
        $equipe = EquipeDossier::courante();
        $membres = $equipe ? $equipe->membres() : collect();
        $activites = $equipe ? $equipe->dernieresActivites($membres) : [];
        $catalogue = EquipeDossier::catalogue();
        $sections = EquipeDossier::sections();

        $lignes = $membres->map(function (User $u) use ($equipe, $moi, $activites, $sections) {
            $droits = $equipe->droits($u);
            $parSection = [];
            foreach ($sections as $section => $perms) {
                $n = count(array_intersect(array_keys($perms), $droits['cles']));
                if ($n > 0) {
                    $parSection[$section] = [$n, count($perms)];
                }
            }
            $proprietaire = $equipe->estProprietaire($u);

            return [
                'user' => $u,
                'type' => EquipeDossier::libelleType($equipe->type($u)),
                'statut' => EquipeDossier::statut($u),
                'droits' => $droits,
                'par_section' => $parSection,
                'derniere' => $activites[$u->id] ?? null,
                'rattache' => $equipe->compteRattache($u),
                'protege' => $u->id === $moi->id || $proprietaire,
                'motif_protection' => $u->id === $moi->id ? 'Votre propre compte' : ($proprietaire ? 'Propriétaire de la comptabilité' : null),
                'bloqueur' => $u->blocked_by ? User::find($u->blocked_by) : null,
            ];
        });

        $compteurs = [
            'actif' => $lignes->where('statut', 'actif')->count(),
            'suspendu' => $lignes->where('statut', 'suspendu')->count(),
            'desactive' => $lignes->where('statut', 'desactive')->count(),
        ];

        return view('admin.access.index', [
            'entreprise' => $equipe?->entreprise,
            'lignes' => $lignes,
            'compteurs' => $compteurs,
            'nbHabilitations' => count($catalogue),
            'choisi' => (int) $request->query('utilisateur', $lignes->first()['user']->id ?? 0),
        ]);
    }

    public function action(Request $request, $id, string $action)
    {
        abort_unless(in_array($action, self::ACTIONS, true), 404);

        $equipe = EquipeDossier::courante();
        abort_if(!$equipe, 404, 'Aucune comptabilité ouverte.');
        $cible = $equipe->membreOuEchec($id);
        $retour = redirect()->route('admin.access', ['utilisateur' => $cible->id]);

        if ($cible->id === Auth::id()) {
            return $retour->with('error', 'Vous ne pouvez pas modifier l\'accès de votre propre compte.');
        }
        if ($equipe->estProprietaire($cible)) {
            return $retour->with('error', 'Le propriétaire de la comptabilité garde toujours son accès.');
        }
        if ($action !== 'revoquer' && !$equipe->compteRattache($cible)) {
            return $retour->with('error', 'Ce compte est rattaché à une autre entreprise : vous pouvez seulement lui retirer l\'accès à la vôtre.');
        }

        $nom = $cible->name . ' ' . $cible->last_name;

        switch ($action) {
            case 'activer':
                $cible->is_active = true;
                $cible->save();
                return $retour->with('success', "Le compte de {$nom} est activé : il peut se connecter.");

            case 'desactiver':
                $cible->is_active = false;
                $cible->save();
                return $retour->with('success', "Le compte de {$nom} est désactivé : il ne peut plus se connecter.");

            case 'suspendre':
                $request->validate(['motif' => 'required|string|max:255'], [
                    'motif.required' => 'Indiquez le motif de la suspension.',
                    'motif.max' => 'Le motif ne doit pas dépasser 255 caractères.',
                ]);
                $cible->forceFill([
                    'is_blocked' => true,
                    'block_reason' => $request->input('motif'),
                    'blocked_at' => now(),
                    'blocked_by' => Auth::id(),
                ])->save();
                return $retour->with('success', "Le compte de {$nom} est suspendu. Il est déconnecté à sa prochaine action.");

            case 'retablir':
                $cible->forceFill(['is_blocked' => false, 'block_reason' => null, 'blocked_at' => null, 'blocked_by' => null])->save();
                return $retour->with('success', "La suspension de {$nom} est levée.");

            case 'revoquer':
                $companyId = $equipe->entreprise->id;
                DB::table('company_user')->where('company_id', $companyId)->where('user_id', $cible->id)->delete();
                if ($equipe->compteRattache($cible)) {
                    // Le rattachement suit : sinon l'entreprise resterait visible pour lui.
                    $cible->company_id = DB::table('company_user')->where('user_id', $cible->id)->value('company_id');
                    if (!$cible->company_id) {
                        $cible->is_active = false;
                    }
                    $cible->save();
                }
                return redirect()->route('admin.access')->with('success', "{$nom} n'a plus accès à " . $equipe->entreprise->company_name . '.');
        }

        abort(404);
    }
}
