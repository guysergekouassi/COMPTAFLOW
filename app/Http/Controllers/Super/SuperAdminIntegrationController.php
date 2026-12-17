<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\ExerciceComptable;
use App\Models\TreasuryCategory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use App\Support\LienDActivation;
use App\Support\CodeLiaison;
use App\Support\SourceDeversement;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SuperAdminIntegrationController extends Controller
{
    private const PERMISSIONS = ['referentiel', 'ecritures', 'pieces_justificatives'];

    private const VALIDITE_CODE_JOURS = 365;

    /**
     * « Applications & liaisons » : une seule page, deux onglets.
     *
     * - Apps maison (la Suite FLOW) : liaison par code `NOMAPP:CODE`, puis
     *   association des dossiers des deux côtés ;
     * - Apps externes : identifiants API et dossier dédié unique.
     */
    public function index(Request $request)
    {
        $this->initialiserApplicationsMaison();
        $onglet = $request->query('onglet') === 'externes' ? 'externes' : 'maison';
        $type = $onglet === 'externes' ? 'externe' : 'maison';

        $applications = DB::table('integration_applications')
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 WHEN status = 'pending' THEN 1 WHEN status = 'suspended' THEN 2 ELSE 3 END")
            ->orderBy('name')->get();
        $liensActifs = DB::table('integration_application_companies')->where('status', 'active')
            ->selectRaw('integration_application_id, COUNT(*) as total')->groupBy('integration_application_id')
            ->pluck('total', 'integration_application_id');
        foreach ($applications as $app) {
            $app->dossiers_lies = (int) ($liensActifs[$app->id] ?? 0);
        }
        $maison = $applications->where('type', 'maison')->values();
        $externes = $applications->where('type', 'externe')->values();
        $liste = $type === 'maison' ? $maison : $externes;

        $selection = $request->integer('application')
            ? $liste->firstWhere('id', $request->integer('application'))
            : $liste->first();
        abort_if($request->integer('application') && !$selection, 404, 'Application introuvable dans cet onglet.');

        $liens = collect();
        $journal = collect();
        if ($selection) {
            $liens = DB::table('integration_application_companies as l')
                ->join('companies as c', 'c.id', '=', 'l.company_id')
                ->where('l.integration_application_id', $selection->id)
                ->where('l.status', 'active')
                ->orderBy('c.company_name')
                ->get(['l.company_id', 'l.partner_company_id', 'l.partner_company_name', 'l.permissions', 'l.linked_at', 'c.company_name']);
            $journal = DB::table('integration_api_events as e')
                ->leftJoin('companies as c', 'e.company_id', '=', 'c.id')
                ->where('e.integration_application_id', $selection->id)
                ->orderByDesc('e.id')->limit(30)
                ->get(['e.*', 'c.company_name']);
        }

        $dossiers = Company::query()->where('is_active', true)->where('is_blocked', false)
            ->orderBy('company_name')->get(['id', 'company_name']);
        $demandes = DB::table('integration_company_requests as r')
            ->join('integration_applications as a', 'a.id', '=', 'r.integration_application_id')
            ->where('r.status', 'pending')->orderBy('r.created_at')
            ->get(['r.*', 'a.name as application_name']);

        return view('superadmin.applications.index', [
            'onglet' => $onglet, 'maison' => $maison, 'externes' => $externes,
            'selection' => $selection, 'liens' => $liens, 'journal' => $journal,
            'dossiers' => $dossiers, 'demandes' => $demandes,
            'urlComptaflow' => rtrim((string) config('app.url'), '/'),
        ]);
    }

    private function versApplication(object|int $app, string $type)
    {
        $id = is_object($app) ? $app->id : $app;

        return redirect()->route('superadmin.applications.index', array_filter([
            'onglet' => $type === 'externe' ? 'externes' : null,
            'application' => $id,
        ]));
    }

    /** SELFLOW est repris en mode historique : ses dossiers liés par clé y sont
     * reportés pour figurer dans le registre central. */
    private function initialiserApplicationsMaison(): void
    {
        $now = now();
        if (!DB::table('integration_applications')->where('code', 'selflow')->exists()) {
            DB::table('integration_applications')->insert([
                'code' => 'selflow', 'name' => 'SELFLOW', 'type' => 'maison',
                'status' => 'active', 'auth_mode' => 'legacy',
                'description' => 'Application maison existante. Clés par dossier conservées pendant la migration contrôlée vers Bearer.',
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        // RH-FLOW n'est plus créé ici en fiche « pending » : recréée à chaque
        // affichage, elle revenait aussitôt supprimée, et elle occupait le code
        // `rh-flow`, si bien que la vraie application enregistrée par le Super
        // Admin recevait `rh-flow-2` et que l'échange du code de liaison envoyé
        // par RH-FLOW (`rh-flow`) était refusé. Les applications maison autres
        // que SELFLOW sont désormais enregistrées par le formulaire.

        $selflow = DB::table('integration_applications')->where('code', 'selflow')->first();
        foreach (Company::query()->whereNotNull('selflow_company_id')->whereNull('selflow_sync_key_revoked_at')
            ->whereNotNull('selflow_sync_key_hash')
            ->where(function ($query) {
                $query->whereNull('selflow_sync_status')->orWhere('selflow_sync_status', 'active');
            })->get(['id']) as $company) {
            $exists = DB::table('integration_application_companies')->where('integration_application_id', $selflow->id)->where('company_id', $company->id)->exists();
            if (!$exists) DB::table('integration_application_companies')->insert([
                'integration_application_id' => $selflow->id, 'company_id' => $company->id,
                'permissions' => json_encode(self::PERMISSIONS), 'status' => 'active', 'linked_at' => $now,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:160', 'type' => 'required|in:maison,externe',
            'app_url' => ['required', 'url', 'starts_with:https://', 'max:500'],
            'owner_name' => 'nullable|string|max:160', 'owner_email' => 'nullable|email|max:191',
            'description' => 'nullable|string|max:2000',
            'partner_code' => 'nullable|string|max:300',
        ], [
            'app_url.starts_with' => 'L’adresse de l’application doit commencer par https://',
        ]);
        if ($data['type'] === 'externe' && empty($data['owner_name'])) {
            return back()->withErrors(['owner_name' => 'Le propriétaire est obligatoire pour une application externe.'])->withInput();
        }
        $base = Str::slug($data['name']) ?: 'application';
        $code = $base; $suffix = 2;
        while (DB::table('integration_applications')->where('code', $code)->exists()) $code = $base . '-' . $suffix++;
        $clientId = 'cf_app_' . Str::lower(Str::random(28));
        $secret = 'cf_secret_' . Str::random(64);
        $pairingCode = CodeLiaison::generer();
        $now = now();
        $ligne = [
            'code' => $code, 'name' => $data['name'], 'owner_name' => $data['owner_name'] ?? null,
            'owner_email' => $data['owner_email'] ?? null, 'description' => $data['description'] ?? null,
            'type' => $data['type'], 'status' => 'active', 'auth_mode' => 'bearer', 'client_id' => $clientId,
            'app_url' => rtrim($data['app_url'], '/'),
            'pairing_code_hash' => CodeLiaison::empreinte($pairingCode),
            'pairing_code_encrypted' => Crypt::encryptString($pairingCode),
            'pairing_code_expires_at' => $data['type'] === 'maison' ? $now->copy()->addDays(self::VALIDITE_CODE_JOURS) : null,
            'pairing_rotated_at' => $now,
            'client_secret_hash' => Hash::make($secret), 'client_secret_expires_at' => $now->copy()->addYear(),
            'secret_rotated_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ];
        $ligne += $this->codePartenaire($data['type'] === 'maison' ? ($data['partner_code'] ?? null) : null);
        $id = DB::table('integration_applications')->insertGetId($ligne);
        $this->journal($id, null, 'application.created', 201);

        if ($data['type'] === 'maison') {
            return $this->versApplication($id, 'maison')
                ->with('integration_pairing_code', [
                    'application' => $data['name'],
                    'code' => CodeLiaison::afficher($data['name'], $pairingCode),
                    'expires_at' => $now->copy()->addDays(self::VALIDITE_CODE_JOURS)->format('d/m/Y'),
                ])
                ->with('success', 'Application ajoutée. Copiez le code et collez-le dans ' . $data['name'] . '.');
        }

        return $this->versApplication($id, 'externe')
            ->with('integration_credentials', ['client_id' => $clientId, 'client_secret' => $secret])
            ->with('success', 'Application externe enregistrée. Copiez ses identifiants API maintenant : le secret ne sera plus affiché.');
    }

    /** Le code fourni par l'application cible, chiffré (il faut le présenter) et haché. */
    private function codePartenaire(?string $brut): array
    {
        [, $code] = CodeLiaison::decomposer((string) $brut);
        if ($code === '' || !Schema::hasColumn('integration_applications', 'partner_code_hash')) {
            return [];
        }

        return [
            'partner_code_encrypted' => Crypt::encryptString($code),
            'partner_code_hash' => CodeLiaison::empreinte($code),
            'partner_code_received_at' => now(),
        ];
    }

    /** Le Super Admin colle le code que l'application cible a généré pour COMPTAFLOW. */
    public function enregistrerCodePartenaire(Request $request, int $id)
    {
        $app = $this->application($id);
        abort_unless($app->type === 'maison' && $app->status !== 'revoked', 422, 'Cette application ne peut pas recevoir de code.');
        $data = $request->validate(['partner_code' => 'required|string|max:300']);
        $champs = $this->codePartenaire($data['partner_code']);
        if (!$champs) {
            return back()->with('error', 'Code vide ou migration non appliquée.');
        }
        DB::table('integration_applications')->where('id', $id)->update($champs + ['updated_at' => now()]);
        $this->journal($id, null, 'partner_code.saved', 200);

        return back()->with('success', 'Code de ' . $app->name . ' enregistré pour COMPTAFLOW.');
    }

    public function update(Request $request, int $id)
    {
        $app = $this->application($id);
        abort_unless($app->status !== 'revoked', 422, 'Cette application est définitivement révoquée.');
        $data = $request->validate([
            'name' => 'required|string|max:160', 'app_url' => ['nullable', 'url', 'starts_with:https://', 'max:500'], 'owner_name' => 'nullable|string|max:160',
            'owner_email' => 'nullable|email|max:191', 'description' => 'nullable|string|max:2000',
            'status' => 'required|in:active,pending,suspended',
        ]);
        if (array_key_exists('app_url', $data)) $data['app_url'] = $data['app_url'] ? rtrim($data['app_url'], '/') : null;
        DB::table('integration_applications')->where('id', $id)->update($data + ['updated_at' => now()]);
        $this->journal($id, null, 'application.updated', 200);
        return back()->with('success', 'Application mise à jour.');
    }

    public function lier(Request $request, int $id)
    {
        $app = $this->application($id);
        abort_unless($app->type === 'maison', 403, 'Une application externe doit disposer de son propre dossier créé depuis son parcours dédié.');
        abort_unless($app->status === 'active', 422, 'Cette application n’est pas active.');
        $data = $request->validate([
            'company_id' => 'required|integer|exists:companies,id',
            'partner_company_id' => 'required|string|max:100',
            'partner_company_name' => 'required|string|max:255',
            'permissions' => 'nullable|array', 'permissions.*' => 'in:referentiel,ecritures,pieces_justificatives',
        ]);
        try {
            $remote = collect($this->chargerCataloguePartenaire($app))->firstWhere('id', (string) $data['partner_company_id']);
        } catch (\Throwable $e) {
            return back()->with('error', 'Impossible de vérifier l’entreprise partenaire. La liaison n’a pas été enregistrée.');
        }
        if (!$remote || !hash_equals((string) $remote['name'], (string) $data['partner_company_name'])) {
            return back()->with('error', 'L’entreprise partenaire sélectionnée n’existe plus dans le catalogue distant.');
        }
        $remoteAlreadyLinked = DB::table('integration_application_companies')
            ->where('integration_application_id', $id)
            ->where('partner_company_id', $data['partner_company_id'])
            ->where('status', 'active')
            ->where('company_id', '<>', $data['company_id'])
            ->exists();
        if ($remoteAlreadyLinked) {
            return back()->with('error', 'Cette entreprise partenaire est déjà associée à un autre dossier COMPTAFLOW.');
        }
        $company = Company::query()->whereKey($data['company_id'])->where('is_active', true)->where('is_blocked', false)->firstOrFail();
        if ($app->code === 'selflow' && (
            !$company->selflow_company_id
            || ($company->selflow_sync_status && $company->selflow_sync_status !== 'active')
            || $company->selflow_sync_key_revoked_at
            || !$company->selflow_sync_key_hash
        )) {
            return back()->with('error', 'Pour SELFLOW, établissez ou rétablissez d’abord la liaison depuis le parcours SELFLOW. Le registre central reprend ensuite automatiquement le dossier et son identifiant source.');
        }
        // Un dossier peut être lié à plusieurs applications à la fois ; ce
        // qui reste interdit, c'est qu'une même source y annonce deux
        // entreprises. Pour GESTION-DE-SITES, la famille entière compte
        // (`gestion-de-sites`, `gestion-de-sites-2`…) et la liaison par clé
        // aussi : tous désignent la même source dans le dossier.
        if (SourceDeversement::estGestionDeSites($app->code)) {
            if ($company->gestionsites_company_id !== null
                && (string) $company->gestionsites_company_id !== (string) $data['partner_company_id']) {
                return back()->with('error', 'Ce dossier est déjà lié à une autre entreprise GESTION-DE-SITES. Une même source ne peut pas y annoncer deux entreprises.');
            }
            $famille = SourceDeversement::applicationsGestionDeSites()->pluck('id');
            $contradiction = DB::table('integration_application_companies')
                ->whereIn('integration_application_id', $famille)
                ->where('status', 'active')
                ->where(function ($q) use ($company, $data) {
                    $q->where(fn ($q) => $q->where('company_id', $company->id)
                            ->where('partner_company_id', '<>', $data['partner_company_id']))
                        ->orWhere(fn ($q) => $q->where('company_id', '<>', $company->id)
                            ->where('partner_company_id', $data['partner_company_id']));
                })->exists()
                || Company::query()->where('gestionsites_company_id', $data['partner_company_id'])
                    ->where('id', '<>', $company->id)->exists();
            if ($contradiction) {
                return back()->with('error', 'Liaison GESTION-DE-SITES contradictoire : ce dossier ou cette entreprise source est déjà lié ailleurs.');
            }
        }
        if ($app->type === 'externe' && DB::table('integration_application_companies')
            ->where('integration_application_id', $id)->where('status', 'active')->where('company_id', '<>', $company->id)->exists()) {
            return back()->with('error', 'Une application externe ne peut être liée qu’à son unique dossier dédié. Révoquez d’abord la liaison existante.');
        }
        DB::table('integration_application_companies')->updateOrInsert(
            ['integration_application_id' => $id, 'company_id' => $company->id],
            ['partner_company_id' => $data['partner_company_id'], 'partner_company_name' => $data['partner_company_name'],
                'permissions' => json_encode(array_values(array_intersect($data['permissions'] ?? self::PERMISSIONS, self::PERMISSIONS))),
                'status' => 'active', 'linked_at' => now(), 'revoked_at' => null, 'created_at' => now(), 'updated_at' => now()]
        );
        $this->journal($id, $company->id, 'link.created', 200);
        return back()->with('success', 'Entreprise liée. Le périmètre est contrôlé côté serveur.');
    }

    public function creerEntrepriseEtLier(Request $request, int $id)
    {
        $app = $this->application($id);
        abort_unless($app->type === 'externe', 403);
        abort_unless($app->status === 'active', 422);
        if (DB::table('integration_application_companies')->where('integration_application_id', $id)->where('status', 'active')->exists()) {
            return back()->with('error', 'Cette application externe possède déjà un dossier actif.');
        }
        $data = $request->validate([
            'company_name' => 'required|string|max:255|unique:companies,company_name',
            'activity' => 'required|string|max:255', 'juridique_form' => 'required|string|max:50',
            'email_adresse' => 'required|email|max:191|unique:companies,email_adresse|unique:users,email_adresse',
            'adresse' => 'nullable|string|max:255', 'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100', 'phone_number' => 'nullable|string|max:30',
            'owner_contact' => 'nullable|string|max:150',
            'exercice_debut' => 'required|date',
            'exercice_fin' => 'required|date|after:exercice_debut',
            'exercice_intitule' => 'nullable|string|max:150',
            'permissions' => 'nullable|array', 'permissions.*' => 'in:referentiel,ecritures,pieces_justificatives',
        ]);
        $company = DB::transaction(function () use ($data, $id) {
            $company = Company::create([
                'company_name' => $data['company_name'], 'activity' => $data['activity'],
                'juridique_form' => $data['juridique_form'], 'social_capital' => 0,
                'adresse' => $data['adresse'] ?? '', 'code_postal' => '', 'city' => $data['city'] ?? 'Abidjan',
                'country' => $data['country'] ?? "Côte d'Ivoire", 'phone_number' => $data['phone_number'] ?? '',
                'email_adresse' => $data['email_adresse'], 'is_active' => true,
            ]);
            $admin = User::create([
                'name' => $data['owner_contact'] ?: 'Compte intégration', 'last_name' => 'Technique',
                'email_adresse' => $data['email_adresse'], 'password' => Hash::make(Str::random(80)),
                'role' => 'admin', 'company_id' => $company->id, 'is_active' => true,
            ]);
            $company->update(['user_id' => $admin->id]);
            foreach ([
                'I. Flux de trésorerie des activités opérationnelles',
                'II. Flux de trésorerie des activités d’investissement',
                'III. Flux de trésorerie des activités de financement',
            ] as $name) TreasuryCategory::create(['name' => $name, 'company_id' => $company->id]);

            // Un dossier sans exercice ne peut pas recevoir d'écritures.
            // Les dates sont donc demandées explicitement au Super Admin ;
            // aucune période comptable n'est inventée.
            ExerciceComptable::create([
                'company_id' => $company->id,
                'parent_company_id' => $company->parent_company_id ?: $company->id,
                'user_id' => $admin->id,
                'date_debut' => $data['exercice_debut'],
                'date_fin' => $data['exercice_fin'],
                'intitule' => filled($data['exercice_intitule'] ?? null)
                    ? $data['exercice_intitule']
                    : ('Exercice ' . substr((string) $data['exercice_debut'], 0, 4)),
                'is_active' => true,
            ]);

            DB::table('integration_application_companies')->insert([
                'integration_application_id' => $id, 'company_id' => $company->id,
                'permissions' => json_encode(array_values(array_intersect($data['permissions'] ?? self::PERMISSIONS, self::PERMISSIONS))),
                'status' => 'active', 'linked_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            return $company;
        });
        $this->journal($id, $company->id, 'company.created_and_linked', 201);
        return back()->with('success', 'Dossier dédié créé et lié. Le compte technique d’import possède un mot de passe aléatoire non communiqué.');
    }

    /**
     * Validation manuelle d'une demande externe. Le dossier et son compte
     * sont créés par COMPTAFLOW ; le titulaire reçoit un lien d'activation
     * temporaire pour choisir lui-même son mot de passe.
     */
    public function validerDemandeEntreprise(Request $request, int $requestId)
    {
        $data = $request->validate([
            'exercice_debut' => 'required|date',
            'exercice_fin' => 'required|date|after:exercice_debut',
            'exercice_intitule' => 'nullable|string|max:150',
        ]);
        $companyRequest = DB::table('integration_company_requests')->where('id', $requestId)->where('status', 'pending')->first();
        abort_unless($companyRequest, 404, 'Demande inexistante ou déjà traitée.');
        $app = $this->application((int) $companyRequest->integration_application_id);
        abort_unless($app->type === 'externe' && $app->status === 'active', 403);
        if (DB::table('integration_application_companies')->where('integration_application_id', $app->id)->where('status', 'active')->exists()) {
            return back()->with('error', 'Un dossier actif existe déjà pour cette application externe.');
        }

        $validator = \Illuminate\Support\Facades\Validator::make([
            'company_name' => $companyRequest->company_name,
            'email_adresse' => $companyRequest->manager_email,
        ], [
            'company_name' => 'required|string|max:255|unique:companies,company_name',
            'email_adresse' => 'required|email|max:191|unique:companies,email_adresse|unique:users,email_adresse',
        ]);
        if ($validator->fails()) return back()->withErrors($validator)->withInput();

        [$company, $admin] = DB::transaction(function () use ($data, $companyRequest, $app, $requestId) {
            $company = Company::create([
                'company_name' => $companyRequest->company_name,
                'activity' => $companyRequest->activity ?: 'Activité à préciser',
                'juridique_form' => $companyRequest->legal_form ?: 'Autre',
                'social_capital' => 0, 'adresse' => '', 'code_postal' => '',
                'city' => 'Abidjan', 'country' => "Côte d'Ivoire",
                'phone_number' => $companyRequest->phone_number ?: '',
                'email_adresse' => $companyRequest->manager_email, 'is_active' => true,
            ]);
            $admin = User::create([
                'name' => $companyRequest->manager_name, 'last_name' => '',
                'email_adresse' => $companyRequest->manager_email,
                'password' => Hash::make(Str::random(96)),
                'role' => 'admin', 'company_id' => $company->id, 'is_active' => true,
            ]);
            $company->update(['user_id' => $admin->id]);
            foreach ([
                'I. Flux de trésorerie des activités opérationnelles',
                'II. Flux de trésorerie des activités d’investissement',
                'III. Flux de trésorerie des activités de financement',
            ] as $name) TreasuryCategory::create(['name' => $name, 'company_id' => $company->id]);
            ExerciceComptable::create([
                'company_id' => $company->id,
                'parent_company_id' => $company->parent_company_id ?: $company->id,
                'user_id' => $admin->id,
                'date_debut' => $data['exercice_debut'], 'date_fin' => $data['exercice_fin'],
                'intitule' => filled($data['exercice_intitule'] ?? null) ? $data['exercice_intitule'] : ('Exercice ' . substr((string) $data['exercice_debut'], 0, 4)),
                'is_active' => true,
            ]);
            DB::table('integration_application_companies')->insert([
                'integration_application_id' => $app->id, 'company_id' => $company->id,
                'permissions' => json_encode(self::PERMISSIONS), 'status' => 'active',
                'linked_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('integration_company_requests')->where('id', $requestId)->where('status', 'pending')->update([
                'status' => 'approved', 'company_id' => $company->id,
                'reviewed_by' => auth()->id(), 'reviewed_at' => now(), 'updated_at' => now(),
            ]);
            return [$company, $admin];
        });

        LienDActivation::envoyer($admin, $company);
        $this->journal((int) $app->id, (int) $company->id, 'company.request.approved', 201);
        return back()->with('success', 'Demande acceptée : dossier dédié créé, liaison établie et lien d’activation envoyé au gérant.');
    }

    public function rejeterDemandeEntreprise(Request $request, int $requestId)
    {
        $data = $request->validate(['rejection_reason' => 'required|string|max:1000']);
        $row = DB::table('integration_company_requests')->where('id', $requestId)->where('status', 'pending')->first();
        abort_unless($row, 404, 'Demande inexistante ou déjà traitée.');
        DB::table('integration_company_requests')->where('id', $requestId)->update([
            'status' => 'rejected', 'rejection_reason' => $data['rejection_reason'],
            'reviewed_by' => auth()->id(), 'reviewed_at' => now(), 'updated_at' => now(),
        ]);
        $this->journal((int) $row->integration_application_id, null, 'company.request.rejected_by_admin', 200);
        return back()->with('success', 'Demande rejetée et motif enregistré.');
    }

    public function delier(int $id, int $companyId)
    {
        $app = $this->application($id);

        $deleted = DB::transaction(function () use ($id, $companyId) {
            // Supprimer d'abord tous les jetons, y compris ceux déjà révoqués,
            // puis la relation entre le dossier COMPTAFLOW et l'application.
            DB::table('integration_api_tokens')
                ->where('integration_application_id', $id)
                ->where('company_id', $companyId)
                ->delete();

            return DB::table('integration_application_companies')
                ->where('integration_application_id', $id)
                ->where('company_id', $companyId)
                ->delete();
        });

        abort_unless($deleted > 0, 404, 'Cette liaison n’existe plus.');

        // Pour GESTION-DE-SITES, supprimer le lien doit aussi couper la clé
        // X-Company-Key du dossier : sans lien, le filtre ne saurait plus
        // distinguer une liaison supprimée d'une liaison par clé jamais
        // reportée au registre, et la clé continuerait de déverser. Le
        // dossier et ses écritures restent ; un nouveau provisionnement
        // rendra une clé neuve.
        if (SourceDeversement::estGestionDeSites($app->code)) {
            Company::query()->whereKey($companyId)->whereNotNull('gestionsites_sync_key_hash')
                ->whereNull('gestionsites_sync_key_revoked_at')
                ->update(['gestionsites_sync_key_revoked_at' => now()]);
        }

        // Conserver la trace d'audit, mais supprimer les données techniques
        // qui autorisaient effectivement cette liaison.
        $this->journal($id, $companyId, 'link.deleted', 200);

        return back()->with('success', 'Liaison supprimée : association et jetons API effacés. Les données comptables déjà reçues et l’historique d’audit sont conservés.');
    }

    /**
     * Génère le code que le responsable colle dans l'application partenaire.
     * Le code est montré une seule fois ; le hash sert à la validation distante
     * et la valeur chiffrée est réservée aux appels sortants de découverte.
     */
    public function genererCodeLiaison(Request $request, int $id)
    {
        $app = $this->application($id);
        abort_unless($app->type === 'maison', 403, 'Le code de liaison ne concerne que les applications maison.');
        abort_unless($app->status !== 'revoked', 422, 'Cette application est révoquée.');
        abort_unless(!empty($app->app_url), 422, 'Enregistrez d’abord l’URL de l’application.');
        $code = CodeLiaison::generer();
        $now = now();
        DB::table('integration_applications')->where('id', $id)->update([
            'status' => 'active', 'auth_mode' => 'bearer',
            'pairing_code_hash' => CodeLiaison::empreinte($code),
            'pairing_code_encrypted' => Crypt::encryptString($code),
            'pairing_code_expires_at' => $now->copy()->addDays(self::VALIDITE_CODE_JOURS),
            'pairing_code_used_at' => null, 'pairing_rotated_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('integration_api_tokens')->where('integration_application_id', $id)
            ->whereNull('revoked_at')->update(['revoked_at' => $now, 'updated_at' => $now]);
        $this->journal($id, null, 'pairing_code.generated', 200);

        return back()->with('integration_pairing_code', [
            'application' => $app->name,
            'code' => CodeLiaison::afficher($app->name, $code),
            'expires_at' => $now->copy()->addDays(self::VALIDITE_CODE_JOURS)->format('d/m/Y'),
        ])->with('success', 'Nouveau code généré : l’ancien ne fonctionne plus. Collez-le dans ' . $app->name . '.');
    }

    /**
     * Proxy sécurisé vers le catalogue de dossiers du partenaire.
     * Contrat attendu côté application partenaire :
     * GET /api/integration/companies, header X-Integration-Pairing-Code,
     * réponse JSON { data: [{ id, name }] }.
     */
    public function entreprisesPartenaire(int $id)
    {
        $app = $this->application($id);
        abort_unless($app->type === 'maison' && $app->status === 'active', 403);
        abort_unless($app->app_url && $app->pairing_code_encrypted
            && (!$app->pairing_code_expires_at || now()->lessThanOrEqualTo($app->pairing_code_expires_at)), 422,
            'URL ou code de liaison absent/expiré. Régénérez le code de liaison.');
        try {
            $companies = $this->chargerCataloguePartenaire($app);
            $this->journal($id, null, 'partner.companies.listed', 200);
            return response()->json(['data' => $companies]);
        } catch (\Throwable $e) {
            $this->journal($id, null, 'partner.companies.error', 502);
            // Un 401 ou 403 du partenaire veut presque toujours dire qu'il n'a pas
            // encore retenu le code en cours : le dire évite de chercher l'URL.
            $message = in_array($e->getCode(), [401, 403], true)
                ? 'L’application partenaire refuse le code de liaison actuel (HTTP ' . $e->getCode() . '). Collez le dernier code généré dans l’application partenaire, puis réessayez.'
                : 'Impossible de joindre le catalogue de l’application partenaire. Vérifiez son URL et son connecteur API.';
            return response()->json(['message' => $message], 502);
        }
    }

    private function chargerCataloguePartenaire(object $app): array
    {
        $parts = parse_url((string) $app->app_url);
        if (!$parts || strtolower($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            throw new \RuntimeException('URL partenaire HTTPS invalide.');
        }
        $host = strtolower($parts['host']);
        $ip = filter_var($host, FILTER_VALIDATE_IP);
        if ($host === 'localhost' || str_ends_with($host, '.local') || ($ip && !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE))) {
            throw new \RuntimeException('Hôte partenaire non autorisé.');
        }
        if (!$app->pairing_code_encrypted || ($app->pairing_code_expires_at && now()->greaterThan($app->pairing_code_expires_at))) {
            throw new \RuntimeException('Code de liaison expiré.');
        }
        $code = Crypt::decryptString($app->pairing_code_encrypted);
        $entetes = ['X-Integration-Pairing-Code' => $code, 'X-Request-Id' => (string) Str::uuid()];
        // Le code que l'application cible a fourni à COMPTAFLOW, s'il est connu.
        if (!empty($app->partner_code_encrypted)) {
            $entetes['X-Integration-Partner-Code'] = Crypt::decryptString($app->partner_code_encrypted);
        }
        $response = Http::acceptJson()->timeout(12)->withoutRedirecting()->withHeaders($entetes)
            ->get(rtrim($app->app_url, '/') . '/api/integration/companies');
        if (!$response->successful()) throw new \RuntimeException('Catalogue partenaire indisponible.', $response->status());
        $rows = $response->json('data');
        if (!is_array($rows)) throw new \RuntimeException('Format du catalogue partenaire invalide.');
        return collect($rows)->filter(fn ($row) => is_array($row) && isset($row['id'], $row['name']))
            ->map(fn ($row) => ['id' => (string) $row['id'], 'name' => (string) $row['name']])->values()->all();
    }

    public function renouvelerSecret(int $id)
    {
        $app = $this->application($id);
        abort_unless($app->status === 'active' && $app->auth_mode !== 'planned', 422, 'Cette application est en attente ou inactive.');
        $secret = 'cf_secret_' . Str::random(64); $now = now();
        $clientId = $app->client_id ?: ('cf_app_' . Str::lower(Str::random(28)));
        DB::table('integration_applications')->where('id', $id)->update([
            'client_id' => $clientId,
            'client_secret_hash' => Hash::make($secret), 'client_secret_expires_at' => $now->copy()->addYear(),
            'secret_rotated_at' => $now, 'auth_mode' => 'bearer', 'updated_at' => $now,
        ]);
        DB::table('integration_api_tokens')->where('integration_application_id', $id)->whereNull('revoked_at')
            ->update(['revoked_at' => $now, 'updated_at' => $now]);
        $this->journal($id, null, 'secret.rotated', 200);
        return back()->with('integration_credentials', ['client_id' => $clientId, 'client_secret' => $secret])
            ->with('success', 'Secret renouvelé ; tous les jetons existants sont révoqués. Copiez le nouveau secret maintenant.');
    }

    public function revoquer(int $id)
    {
        $this->application($id); $now = now();
        DB::table('integration_applications')->where('id', $id)->update(['status' => 'revoked', 'revoked_at' => $now, 'updated_at' => $now]);
        DB::table('integration_application_companies')->where('integration_application_id', $id)->where('status', 'active')
            ->update(['status' => 'revoked', 'revoked_at' => $now, 'updated_at' => $now]);
        DB::table('integration_api_tokens')->where('integration_application_id', $id)->whereNull('revoked_at')
            ->update(['revoked_at' => $now, 'updated_at' => $now]);
        $this->journal($id, null, 'application.revoked', 200);
        return back()->with('success', 'Application révoquée : ses liaisons et jetons ne donnent plus accès.');
    }

    /**
     * Supprime une application de la Suite FLOW et ses autorisations techniques.
     * Les événements d'audit sont conservés, mais détachés de l'application.
     */
    public function supprimerApplication(int $id)
    {
        $app = $this->application($id);
        abort_unless($app->type === 'maison', 403, 'Seules les applications maison peuvent être supprimées depuis cette liste.');

        DB::transaction(function () use ($id) {
            DB::table('integration_api_events')
                ->where('integration_application_id', $id)
                ->update(['integration_application_id' => null]);

            DB::table('integration_company_requests')
                ->where('integration_application_id', $id)
                ->delete();

            DB::table('integration_api_tokens')
                ->where('integration_application_id', $id)
                ->delete();

            DB::table('integration_application_companies')
                ->where('integration_application_id', $id)
                ->delete();

            DB::table('integration_applications')->where('id', $id)->delete();
        });

        return redirect()->route('superadmin.applications.index')
            ->with('success', 'Application supprimée ainsi que ses liaisons et jetons API. Les événements d’audit sont conservés.');
    }

    private function application(int $id): object
    {
        $app = DB::table('integration_applications')->where('id', $id)->first();
        abort_unless($app, 404);
        return $app;
    }

    private function journal(?int $appId, ?int $companyId, string $event, int $status): void
    {
        DB::table('integration_api_events')->insert([
            'integration_application_id' => $appId, 'company_id' => $companyId, 'event' => $event,
            'route' => request()->path(), 'ip_address' => request()->ip(), 'http_status' => $status,
            'http_method' => request()->method(), 'request_id' => (string) Str::uuid(),
            'details' => json_encode(['actor_user_id' => auth()->id()]), 'created_at' => now(),
        ]);
    }
}
