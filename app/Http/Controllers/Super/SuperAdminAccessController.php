<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use App\Services\Rattachements;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gouvernance › Contrôle d'accès.
 *
 * Une page, quatre gestes, pour les comptes comme pour les entreprises :
 *
 *  - Activer      : le compte (ou l'entreprise) redevient utilisable ;
 *  - Désactiver   : connexion refusée, rien n'est retiré, réversible ;
 *  - Suspendre    : blocage temporaire, avec un motif affiché à la personne ;
 *  - Révoquer     : (comptes) retire tous les accès aux comptabilités, coupe
 *                   les jetons d'API et désactive le compte. Les données
 *                   saisies restent : c'est l'alternative sûre à la suppression.
 */
class SuperAdminAccessController extends Controller
{
    public const ACTIONS_COMPTE = ['activer', 'desactiver', 'suspendre', 'revoquer'];

    public const ACTIONS_ENTREPRISE = ['activer', 'desactiver', 'suspendre'];

    public function index(Request $request)
    {
        $onglet = $request->query('onglet') === 'entreprises' ? 'entreprises' : 'comptes';

        $comptes = User::where(fn ($q) => $q->whereNull('role')->orWhere('role', '!=', 'super_admin'))
            ->orderBy('name')->get();
        $entreprises = Company::orderBy('company_name')->get();
        $personnes = Rattachements::personnesDePlusieurs($entreprises);

        $lignesComptes = $comptes->map(fn (User $u) => [
            'modele' => $u,
            'statut' => self::statutCompte($u),
            'dossiers' => Rattachements::nomsDesComptabilitesDe($u),
        ]);
        $lignesEntreprises = $entreprises->map(fn (Company $c) => [
            'modele' => $c,
            'statut' => $c->is_blocked ? 'suspendu' : ($c->is_active ? 'actif' : 'desactive'),
            'membres' => ($personnes[$c->id] ?? collect())->count(),
        ]);

        $kpi = [
            'actifs' => $lignesComptes->where('statut', 'actif')->count(),
            'a_valider' => $lignesComptes->where('statut', 'a_valider')->count(),
            'desactives' => $lignesComptes->where('statut', 'desactive')->count(),
            'suspendus' => $lignesComptes->where('statut', 'suspendu')->count(),
            'revoques' => $lignesComptes->where('statut', 'revoque')->count(),
            'entreprises_bloquees' => $lignesEntreprises->whereIn('statut', ['suspendu', 'desactive'])->count(),
        ];

        return view('superadmin.gouvernance.acces', [
            'titre' => "Contrôle d'accès",
            'onglet' => $onglet,
            'comptes' => $lignesComptes,
            'entreprises' => $lignesEntreprises,
            'kpi' => $kpi,
        ]);
    }

    /** actif, desactive, suspendu ou revoque (désactivé et sans plus aucune comptabilité). */
    public static function statutCompte(User $u): string
    {
        if ($u->is_blocked) {
            return 'suspendu';
        }
        if (!$u->is_active && $u->inscription_en_attente_at) {
            return 'a_valider';
        }
        if ($u->is_active) {
            return 'actif';
        }

        return Rattachements::comptabilitesDe($u) === [] ? 'revoque' : 'desactive';
    }

    public function compte(Request $request, $id, string $action)
    {
        abort_unless(in_array($action, self::ACTIONS_COMPTE, true), 404);
        $user = User::findOrFail($id);

        if ($user->isSuperAdmin()) {
            return back()->with('error', 'Un super administrateur se gère dans « Supervision interne ».');
        }
        if ((int) $user->id === (int) Auth::id()) {
            return back()->with('error', 'Vous ne pouvez pas modifier votre propre accès.');
        }

        $motif = null;
        if ($action === 'suspendre') {
            $motif = $request->validate(['motif' => 'required|string|max:255'], [
                'motif.required' => 'Indiquez le motif de la suspension : il sera affiché à la personne.',
                'motif.max' => 'Le motif est trop long (255 caractères au plus).',
            ])['motif'];
        }

        $nom = trim($user->name . ' ' . $user->last_name) ?: $user->email_adresse;
        $message = DB::transaction(function () use ($user, $action, $motif, $nom) {
            switch ($action) {
                case 'activer':
                    $user->forceFill(['is_active' => true, 'is_blocked' => false, 'block_reason' => null, 'blocked_at' => null, 'blocked_by' => null])->save();
                    // Inscription par Google en attente : l'activation la valide
                    // (essai gratuit et courriel « accès ouvert »).
                    if (app(\App\Services\Inscription\InscriptionGoogle::class)->valider($user)) {
                        return "Inscription de {$nom} validée : le compte est actif, l'essai gratuit commence et la personne est prévenue par email.";
                    }

                    return "Le compte de {$nom} est actif : la personne peut se connecter.";
                case 'desactiver':
                    $user->forceFill(['is_active' => false])->save();
                    $this->fermerLesSessions($user);

                    return "Le compte de {$nom} est désactivé : connexion refusée. Rien n'a été retiré.";
                case 'suspendre':
                    $user->forceFill(['is_blocked' => true, 'block_reason' => $motif, 'blocked_at' => now(), 'blocked_by' => Auth::id()])->save();
                    $this->fermerLesSessions($user);

                    return "Le compte de {$nom} est suspendu. Motif : {$motif}";
                default: // revoquer
                    $affectations = DB::table('company_user')->where('user_id', $user->id)->delete();
                    $jetons = method_exists($user, 'tokens') ? $user->tokens()->delete() : 0;
                    $user->forceFill(['is_active' => false, 'company_id' => null])->save();
                    $this->fermerLesSessions($user);

                    return "Accès de {$nom} révoqués : {$affectations} affectation(s) retirée(s), {$jetons} jeton(s) d'API supprimé(s), compte désactivé. Ses saisies sont conservées.";
            }
        });

        return redirect()->route('superadmin.access', ['onglet' => 'comptes'])->with('success', $message);
    }

    public function entreprise(Request $request, $id, string $action)
    {
        abort_unless(in_array($action, self::ACTIONS_ENTREPRISE, true), 404);
        $company = Company::findOrFail($id);

        $motif = null;
        if ($action === 'suspendre') {
            $motif = $request->validate(['motif' => 'required|string|max:255'], [
                'motif.required' => 'Indiquez le motif de la suspension : il sera affiché aux utilisateurs.',
                'motif.max' => 'Le motif est trop long (255 caractères au plus).',
            ])['motif'];
        }

        $ids = Company::where('id', $company->id)->orWhere('parent_company_id', $company->id)->pluck('id');
        $message = DB::transaction(function () use ($company, $action, $motif, $ids) {
            $comptes = User::whereIn('company_id', $ids)->where(fn ($q) => $q->whereNull('role')->orWhere('role', '!=', 'super_admin'));
            switch ($action) {
                case 'activer':
                    Company::whereIn('id', $ids)->update(['is_active' => true, 'is_blocked' => false, 'block_reason' => null, 'blocked_at' => null, 'blocked_by' => null]);
                    $n = (clone $comptes)->update(['is_active' => true, 'is_blocked' => false, 'block_reason' => null, 'blocked_at' => null, 'blocked_by' => null]);

                    return "« {$company->company_name} » est de nouveau active ; {$n} compte(s) rattaché(s) réactivé(s).";
                case 'desactiver':
                    Company::whereIn('id', $ids)->update(['is_active' => false]);
                    $n = (clone $comptes)->update(['is_active' => false]);

                    return "« {$company->company_name} » est désactivée ; {$n} compte(s) rattaché(s) désactivé(s).";
                default: // suspendre
                    Company::whereIn('id', $ids)->update(['is_blocked' => true, 'block_reason' => $motif, 'blocked_at' => now(), 'blocked_by' => Auth::id()]);
                    $n = (clone $comptes)->update(['is_blocked' => true, 'block_reason' => "Entreprise suspendue : {$motif}", 'blocked_at' => now(), 'blocked_by' => Auth::id()]);

                    return "« {$company->company_name} » est suspendue ; {$n} compte(s) rattaché(s) suspendu(s). Motif : {$motif}";
            }
        });

        return redirect()->route('superadmin.access', ['onglet' => 'entreprises'])->with('success', $message);
    }

    /** Les sessions ouvertes du compte tombent (pilote base de données seulement). */
    private function fermerLesSessions(User $user): void
    {
        if (config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'))) {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }
}
