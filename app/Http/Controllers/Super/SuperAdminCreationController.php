<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\ExerciceComptable;
use App\Models\TreasuryCategory;
use App\Models\User;
use App\Services\Rattachements;
use App\Support\EquipeDossier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Gouvernance › Création : deux pages seulement.
 *
 *  - « Nouvelle entreprise » : l'entreprise, ses exercices comptables, son
 *    administrateur et l'offre souscrite, en une seule fois ;
 *  - « Nouvel utilisateur » : administrateur, administrateur secondaire ou
 *    comptable d'une entreprise, et la modification des habilitations.
 *
 * Les champs portent des noms neutres et `autocomplete="off"` : le
 * navigateur ne doit rien y pré-remplir (surtout pas l'adresse et le mot de
 * passe du super admin connecté).
 */
class SuperAdminCreationController extends Controller
{
    private const TFT = [
        'I. Flux de trésorerie des activités opérationnelles',
        "II. Flux de trésorerie des activités d'investissement",
        'III. Flux de trésorerie des activités de financement',
    ];

    /* ===================== Nouvelle entreprise ===================== */

    public function entreprise()
    {
        $annee = (int) now()->format('Y');

        return view('superadmin.gouvernance.creation_entreprise', [
            'titre' => 'Nouvelle entreprise',
            'formes' => SuperAdminEntrepriseController::FORMES_JURIDIQUES,
            'regimes' => SuperAdminEntrepriseController::REGIMES,
            'meres' => Company::whereNull('parent_company_id')->orderBy('company_name')->get(['id', 'company_name']),
            'comptes' => User::where(fn ($q) => $q->whereNull('role')->orWhere('role', '!=', 'super_admin'))
                ->orderBy('name')->get(['id', 'name', 'last_name', 'email_adresse']),
            'exercicesParDefaut' => [['debut' => "$annee-01-01", 'fin' => "$annee-12-31"]],
        ]);
    }

    /** Règle commune : au moins 8 caractères, des lettres et des chiffres. */
    /** Règles du choix d'offre (module Abonnements), si le module est installé. */
    private function reglesOffre(): array
    {
        $classe = \App\Services\Abonnements\GestionAbonnements::class;

        return class_exists($classe) && $classe::disponible() ? $classe::reglesDeChoix() : [];
    }

    private function messagesOffre(): array
    {
        $classe = \App\Services\Abonnements\GestionAbonnements::class;

        return class_exists($classe) ? $classe::messagesDeChoix() : [];
    }

    private function regleMotDePasse(): \Closure
    {
        return function ($attribut, $valeur, $echec) {
            if (!preg_match('/[A-Za-z]/', (string) $valeur) || !preg_match('/\d/', (string) $valeur)) {
                $echec('Le mot de passe doit contenir des lettres et des chiffres.');
            }
        };
    }

    public function enregistrerEntreprise(Request $request)
    {
        $request->merge([
            'admin_courriel' => mb_strtolower(trim((string) $request->input('admin_courriel'))),
            'exercices' => array_values(array_filter((array) $request->input('exercices', []),
                fn ($e) => is_array($e) && (filled($e['debut'] ?? null) || filled($e['fin'] ?? null)))),
        ]);
        $existant = $request->input('admin_mode') === 'existant';

        $donnees = $request->validate([
            'company_name' => 'required|string|max:255|unique:companies,company_name',
            'juridique_form' => 'required|string|max:50',
            'activity' => 'required|string|max:255',
            'social_capital' => 'nullable|numeric|min:0',
            'adresse' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'phone_number' => 'nullable|string|max:30',
            'entreprise_courriel' => 'nullable|email|max:191',
            'ncc' => 'nullable|string|max:50',
            'rccm' => 'nullable|string|max:100',
            'regime' => 'nullable|string|max:80',
            'parent_company_id' => 'nullable|exists:companies,id',
            'exercices' => 'required|array|min:1|max:5',
            'exercices.*.debut' => 'required|date',
            'exercices.*.fin' => 'required|date|after:exercices.*.debut',
            'admin_mode' => 'required|in:nouveau,existant',
            'admin_existant_id' => [Rule::requiredIf($existant), 'nullable', 'exists:users,id'],
            'admin_prenom' => [Rule::requiredIf(!$existant), 'nullable', 'string', 'max:100'],
            'admin_nom' => 'nullable|string|max:150',
            'admin_courriel' => [Rule::requiredIf(!$existant), 'nullable', 'email', 'max:191', Rule::unique('users', 'email_adresse')],
            'admin_secret' => [Rule::requiredIf(!$existant), 'nullable', 'string', 'min:8', 'max:191', 'confirmed', $this->regleMotDePasse()],
        ] + $this->reglesOffre(), $this->messagesOffre() + [
            'company_name.required' => "La raison sociale est obligatoire.",
            'company_name.unique' => 'Une entreprise porte déjà le nom « :input ». Choisissez un autre nom.',
            'juridique_form.required' => 'La forme juridique est obligatoire.',
            'activity.required' => "L'activité est obligatoire.",
            'social_capital.numeric' => 'Le capital social doit être un nombre.',
            'entreprise_courriel.email' => "L'adresse email de l'entreprise n'est pas valide (exemple : contact@societe.ci).",
            'exercices.required' => 'Indiquez au moins un exercice comptable.',
            'exercices.min' => 'Indiquez au moins un exercice comptable.',
            'exercices.max' => 'Cinq exercices au plus à la création.',
            'exercices.*.debut.required' => "La date de début de l'exercice est obligatoire.",
            'exercices.*.debut.date' => "La date de début de l'exercice n'est pas valide.",
            'exercices.*.fin.required' => "La date de fin de l'exercice est obligatoire.",
            'exercices.*.fin.date' => "La date de fin de l'exercice n'est pas valide.",
            'exercices.*.fin.after' => "La fin de l'exercice doit être postérieure à son début.",
            'admin_mode.required' => "Choisissez qui administre l'entreprise.",
            'admin_existant_id.required' => 'Choisissez le compte qui administrera l’entreprise.',
            'admin_existant_id.exists' => "Ce compte n'existe pas.",
            'admin_prenom.required' => "Le prénom de l'administrateur est obligatoire.",
            'admin_courriel.required' => "L'adresse email de l'administrateur est obligatoire.",
            'admin_courriel.email' => "L'adresse email de l'administrateur n'est pas valide (exemple : jean.dupont@societe.ci).",
            'admin_courriel.unique' => 'Un compte utilise déjà cette adresse : choisissez « Compte existant ».',
            'admin_secret.required' => 'Le mot de passe provisoire est obligatoire.',
            'admin_secret.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'admin_secret.confirmed' => 'Les deux mots de passe ne correspondent pas.',
        ]);

        // Les exercices ne se chevauchent pas.
        $periodes = collect($donnees['exercices'])->map(fn ($e) => [Carbon::parse($e['debut']), Carbon::parse($e['fin'])])->sortBy(fn ($p) => $p[0])->values();
        for ($i = 1; $i < $periodes->count(); $i++) {
            if ($periodes[$i][0]->lte($periodes[$i - 1][1])) {
                return back()->withInput($request->except('admin_secret', 'admin_secret_confirmation'))
                    ->withErrors(['exercices' => 'Deux exercices se chevauchent : corrigez les dates.']);
            }
        }

        try {
            [$company, $admin, $nbExercices] = DB::transaction(function () use ($donnees, $existant, $periodes) {
                $company = Company::create([
                    'company_name' => $donnees['company_name'],
                    'company_code' => $this->codeEntreprise($donnees['company_name']),
                    'is_active' => true,
                    'juridique_form' => $donnees['juridique_form'],
                    'activity' => $donnees['activity'],
                    'social_capital' => $donnees['social_capital'] ?? 0,
                    'adresse' => $donnees['adresse'] ?? null,
                    'code_postal' => '',
                    'city' => $donnees['city'] ?? 'Abidjan',
                    'country' => $donnees['country'] ?? "Côte d'Ivoire",
                    'phone_number' => $donnees['phone_number'] ?? null,
                    'email_adresse' => $donnees['entreprise_courriel'] ?? null,
                    'ncc' => $donnees['ncc'] ?? null,
                    'rccm' => $donnees['rccm'] ?? null,
                    'regime' => $donnees['regime'] ?? null,
                    'parent_company_id' => $donnees['parent_company_id'] ?? null,
                ]);

                if ($existant) {
                    $admin = User::findOrFail($donnees['admin_existant_id']);
                } else {
                    $admin = User::create([
                        'name' => $donnees['admin_prenom'],
                        'last_name' => $donnees['admin_nom'] ?? '',
                        'email_adresse' => $donnees['admin_courriel'],
                        'password' => Hash::make($donnees['admin_secret']),
                        'role' => 'admin',
                        'company_id' => $company->id,
                        'is_active' => true,
                        'created_by_id' => Auth::id(),
                    ]);
                }

                $company->forceFill(['user_id' => $admin->id])->save();
                DB::table('company_user')->updateOrInsert(
                    ['company_id' => $company->id, 'user_id' => $admin->id],
                    ['role' => 'admin', 'habilitations' => null, 'created_at' => now(), 'updated_at' => now()]
                );
                if (!$admin->isSuperAdmin()) {
                    $admin->accorderToutesLesHabilitationsMetier();
                }

                foreach (self::TFT as $nom) {
                    TreasuryCategory::create(['name' => $nom, 'company_id' => $company->id]);
                }

                foreach ($periodes as [$debut, $fin]) {
                    $exercice = new ExerciceComptable();
                    $exercice->forceFill([
                        'company_id' => $company->id,
                        'user_id' => $admin->id,
                        'intitule' => $debut->year === $fin->year ? 'Exercice ' . $debut->year : 'Exercice ' . $debut->year . '-' . $fin->year,
                        'date_debut' => $debut->toDateString(),
                        'date_fin' => $fin->toDateString(),
                        'nombre_journaux_saisis' => 0,
                        'cloturer' => false,
                    ])->save();
                    try { $exercice->syncJournaux(); } catch (\Throwable $e) { /* l'exercice reste utilisable */ }
                }
                \App\Services\ExerciceActif::garantirParDefaut($company->id);

                return [$company, $admin, $periodes->count()];
            });
        } catch (\Throwable $e) {
            Log::error('Création entreprise super admin', ['erreur' => $e->getMessage()]);

            return back()->withInput($request->except('admin_secret', 'admin_secret_confirmation'))
                ->with('error', "La création a échoué : " . $e->getMessage());
        }

        $complement = '';

        // L'offre souscrite (module Abonnements) : offre + périodicité fixent l'échéance.
        if (class_exists(\App\Services\Abonnements\GestionAbonnements::class)) {
            try {
                app(\App\Services\Abonnements\GestionAbonnements::class)->souscrire(
                    $company,
                    $request->only(['offre_id', 'periodicite', 'date_debut_abonnement'])
                );
            } catch (\Throwable $e) {
                Log::warning('Souscription à la création', ['erreur' => $e->getMessage()]);
                $complement .= " L'offre n'a pas pu être enregistrée : " . $e->getMessage();
            }
        }

        if ($request->boolean('creer_compte_selflow')) {
            $complement .= $this->creerSurSelflow($company, $admin);
        }

        return redirect()->route('superadmin.entreprises.index')->with('success', sprintf(
            "« %s » est créée avec %d exercice(s) comptable(s). Administrateur : %s (%s).%s",
            $company->company_name, $nbExercices, trim($admin->name . ' ' . $admin->last_name), $admin->email_adresse, $complement
        ));
    }

    private function codeEntreprise(string $nom): string
    {
        $prefixe = str_pad(strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $nom), 0, 3)), 3, 'X');
        do {
            $code = $prefixe . '-' . strtoupper(Str::random(6));
        } while (Company::withTrashed()->where('company_code', $code)->exists());

        return $code;
    }

    /** Création du compte SELFLOW lié (même identifiants que sur ComptaFlow). */
    private function creerSurSelflow(Company $company, User $admin): string
    {
        try {
            $syncKey = $company->poserUneCleDeLiaison();
            $reponse = Http::timeout(15)->post(config('external_sync.selflow_api_url', 'http://127.0.0.1:8003') . '/api/external/register-enterprise', [
                'secret' => config('external_sync.external_sync_secret'),
                'nom' => $company->company_name,
                'forme_juridique' => $company->juridique_form,
                'email' => $company->email_adresse,
                'telephone' => $company->phone_number,
                'adresse' => $company->adresse,
                'ncc' => $company->ncc,
                'rccm' => $company->rccm,
                'regime_imposition' => $company->regime,
                'gerant_nom' => $admin->name,
                'gerant_prenom' => $admin->last_name,
                'admin_password_hash' => $admin->password,
                'comptaflow_company_id' => $company->id,
                'comptaflow_sync_key' => $syncKey,
            ]);
            if ($reponse->successful() && $reponse->json('success')) {
                $company->update(['selflow_company_id' => $reponse->json('company_id'), 'selflow_sync_status' => 'active']);

                return ' Le compte SELFLOW a été créé et lié (mêmes identifiants).';
            }

            return ' La création du compte SELFLOW a échoué (' . ($reponse->json('message') ?? 'erreur inconnue') . ').';
        } catch (\Throwable $e) {
            return ' SELFLOW est injoignable (' . $e->getMessage() . ').';
        }
    }

    /* ===================== Nouvel utilisateur ===================== */

    public function utilisateur(Request $request)
    {
        $onglet = $request->query('onglet') === 'habilitations' ? 'habilitations' : 'creer';
        $type = array_key_exists((string) $request->query('type'), EquipeDossier::TYPES) ? $request->query('type') : 'administrateur';

        $entreprises = Company::orderBy('company_name')->get(['id', 'company_name']);

        // Pour l'onglet « Habilitations » : chaque compte et ses droits sur chacune de ses comptabilités.
        $comptes = User::where(fn ($q) => $q->whereNull('role')->orWhere('role', '!=', 'super_admin'))
            ->orderBy('name')->get(['id', 'name', 'last_name', 'email_adresse', 'role', 'company_id']);
        $fiches = [];
        foreach ($comptes as $u) {
            $droits = [];
            foreach (Rattachements::comptabilitesDe($u) as $id) {
                $company = $entreprises->firstWhere('id', $id);
                if (!$company) {
                    continue;
                }
                $equipe = new EquipeDossier(Company::find($id));
                $t = $equipe->type($u);
                $droits[] = ['id' => $id, 'nom' => $company->company_name, 'type' => $t === 'proprietaire' ? 'administrateur' : $t,
                    'proprietaire' => $t === 'proprietaire', 'cles' => $equipe->droits($u)['cles']];
            }
            $fiches[] = ['id' => $u->id, 'nom' => trim($u->name . ' ' . $u->last_name), 'email' => $u->email_adresse, 'droits' => $droits,
                'action' => route('superadmin.habilitations.update', $u->id)];
        }

        return view('superadmin.gouvernance.creation_utilisateur', [
            'titre' => $onglet === 'habilitations' ? 'Modifier des habilitations' : 'Nouvel utilisateur',
            'onglet' => $onglet,
            'type' => old('type', $type),
            'entreprises' => $entreprises,
            'sections' => EquipeDossier::sections(),
            'fiches' => $fiches,
            'choisi' => $request->integer('utilisateur') ?: null,
        ]);
    }

    public function enregistrerUtilisateur(Request $request)
    {
        $request->merge(['nouveau_courriel' => mb_strtolower(trim((string) $request->input('nouveau_courriel')))]);

        $donnees = $request->validate([
            'type' => ['required', Rule::in(array_keys(EquipeDossier::TYPES))],
            'company_id' => 'required|exists:companies,id',
            'prenom' => 'required|string|max:100',
            'nom' => 'nullable|string|max:150',
            'nouveau_courriel' => ['required', 'email', 'max:191', Rule::unique('users', 'email_adresse')],
            'nouveau_secret' => ['required', 'string', 'min:8', 'max:191', 'confirmed', $this->regleMotDePasse()],
            'habilitations' => 'exclude_if:type,administrateur|required|array|min:1',
            'habilitations.*' => 'string',
        ], [
            'type.required' => 'Choisissez le type de compte.',
            'type.in' => 'Type de compte inconnu.',
            'company_id.required' => "Choisissez l'entreprise à laquelle rattacher ce compte.",
            'company_id.exists' => "Cette entreprise n'existe pas.",
            'prenom.required' => 'Le prénom est obligatoire.',
            'nouveau_courriel.required' => "L'adresse email est obligatoire.",
            'nouveau_courriel.email' => "Cette adresse email n'est pas valide (exemple : jean.dupont@societe.ci).",
            'nouveau_courriel.unique' => 'Un compte utilise déjà cette adresse email.',
            'nouveau_secret.required' => 'Le mot de passe provisoire est obligatoire.',
            'nouveau_secret.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'nouveau_secret.confirmed' => 'Les deux mots de passe ne correspondent pas.',
            'habilitations.required' => 'Cochez au moins une habilitation pour ce type de compte.',
            'habilitations.min' => 'Cochez au moins une habilitation pour ce type de compte.',
        ]);

        $total = $donnees['type'] === 'administrateur';
        $cles = $total ? null : array_keys(EquipeDossier::filtrer($donnees['habilitations'] ?? []));
        if (!$total && $cles === []) {
            return back()->withInput($request->except('nouveau_secret', 'nouveau_secret_confirmation'))
                ->withErrors(['habilitations' => 'Cochez au moins une habilitation pour ce type de compte.']);
        }

        $company = Company::findOrFail($donnees['company_id']);
        $nouveau = DB::transaction(function () use ($donnees, $total, $cles, $company) {
            $nouveau = User::create([
                'name' => $donnees['prenom'],
                'last_name' => $donnees['nom'] ?? '',
                'email_adresse' => $donnees['nouveau_courriel'],
                'password' => Hash::make($donnees['nouveau_secret']),
                'role' => $donnees['type'] === 'collaborateur' ? null : 'admin',
                'company_id' => $company->id,
                'is_active' => true,
                'habilitations' => $total ? User::catalogueMetier() : array_fill_keys($cles, '1'),
                'created_by_id' => Auth::id(),
            ]);
            (new EquipeDossier($company))->enregistrerDroits($nouveau, $cles);

            // Une entreprise sans responsable reçoit son premier administrateur.
            if ($total && !$company->user_id) {
                $company->forceFill(['user_id' => $nouveau->id])->save();
            }

            return $nouveau;
        });

        return redirect()->route('superadmin.users', ['search' => $nouveau->email_adresse])->with('success', sprintf(
            '%s (%s) a été créé : %s de « %s »%s.',
            trim($nouveau->name . ' ' . $nouveau->last_name), $nouveau->email_adresse,
            mb_strtolower(EquipeDossier::TYPES[$donnees['type']]), $company->company_name,
            $total ? ', avec toutes les habilitations' : ', avec ' . count($cles) . ' habilitation(s)'
        ));
    }

    /** Modification des habilitations d'un compte sur une de ses comptabilités. */
    public function enregistrerHabilitations(Request $request, $user)
    {
        $cible = User::findOrFail($user);
        if ($cible->isSuperAdmin()) {
            return back()->with('error', 'Les droits d\'un super administrateur se règlent dans « Supervision interne ».');
        }

        $donnees = $request->validate([
            'company_id' => ['required', Rule::in(Rattachements::comptabilitesDe($cible))],
            'type' => ['required', Rule::in(array_keys(EquipeDossier::TYPES))],
            'habilitations' => 'exclude_if:type,administrateur|required|array|min:1',
            'habilitations.*' => 'string',
        ], [
            'company_id.required' => 'Choisissez la comptabilité.',
            'company_id.in' => "Ce compte n'est pas rattaché à cette comptabilité : affectez-le d'abord.",
            'type.required' => 'Choisissez le type de compte.',
            'habilitations.required' => 'Cochez au moins une habilitation pour ce type de compte.',
            'habilitations.min' => 'Cochez au moins une habilitation pour ce type de compte.',
        ]);

        $company = Company::findOrFail($donnees['company_id']);
        $equipe = new EquipeDossier($company);
        if ($equipe->estProprietaire($cible) && $donnees['type'] !== 'administrateur') {
            return back()->with('error', "« {$cible->name} » a ouvert cette comptabilité : il en reste l'administrateur.");
        }

        $total = $donnees['type'] === 'administrateur';
        $cles = $total ? null : array_keys(EquipeDossier::filtrer($donnees['habilitations'] ?? []));
        if (!$total && $cles === []) {
            return back()->withErrors(['habilitations' => 'Cochez au moins une habilitation pour ce type de compte.']);
        }

        DB::transaction(function () use ($cible, $company, $equipe, $total, $cles, $donnees) {
            if ($equipe->compteRattache($cible)) {
                $cible->forceFill(['role' => $donnees['type'] === 'collaborateur' ? null : 'admin'])->save();
            }
            $equipe->enregistrerDroits($cible->fresh(), $cles);
        });

        return redirect()->route('superadmin.creation.utilisateur', ['onglet' => 'habilitations', 'utilisateur' => $cible->id])
            ->with('success', sprintf('Habilitations de %s sur « %s » enregistrées : %s.',
                trim($cible->name . ' ' . $cible->last_name), $company->company_name,
                $total ? 'accès total' : count($cles) . ' habilitation(s)'));
    }
}
