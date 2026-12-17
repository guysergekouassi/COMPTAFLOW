<?php

namespace Tests\Feature\Securite;

use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;

/**
 * Deux sociétés complètes, A (identifiants 5001…) et B (identifiants 9001…),
 * pour les tests d'attaque.
 *
 * Chaque table du dossier reçoit, pour chaque société, une ligne dont
 * l'identifiant vaut la base de la société : `{id}` = 9001 désigne donc, dans
 * n'importe quelle route, la ressource de B (écriture, compte, tiers, journal,
 * exercice, immobilisation, rapport…). Les textes de B portent la marque
 * ZZSECRETB : elle ne doit jamais apparaître dans une réponse servie à A.
 *
 * Aucun appel réseau : Http::fake() et preventStrayRequests() (IA, scan,
 * Selflow, Google), courriels et tâches simulés.
 */
trait DeuxSocietes
{
    protected const A = 5001;
    protected const B = 9001;
    protected const MARQUE_B = 'ZZSECRETB';

    protected User $superAdmin;
    protected User $adminA;
    protected User $adminB;
    /** Membre du dossier A avec des cases limitées (consultation seulement). */
    protected User $comptableA;

    /** Tables jamais remplies : elles changent le comportement global (règles, clés, abonnements). */
    private const TABLES_EXCLUES = [
        'migrations', 'sqlite_sequence', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'sessions',
        'telescope_entries', 'telescope_entries_tags', 'telescope_monitoring', 'personal_access_tokens',
        'super_admin_page_rules', 'abonnements', 'abonnement_periodes', 'offres_abonnement',
        'integration_applications', 'integration_application_companies', 'integration_api_tokens',
        'integration_request_nonces', 'integration_api_events', 'integration_company_requests',
        'cga_connexions', 'cga_journal', 'password_reset_tokens', 'mesures_performance',
        'permissions', 'roles', 'model_has_permissions', 'model_has_roles', 'role_has_permissions',
        'ai_provider_credentials', 'ai_scan_settings', 'pack', 'cabinets', 'cabinet_user',
        'companies', 'users', 'company_user', 'erreurs_serveur', 'archived_records', 'audit_logs',
        'ia_entreprises', 'company_identifications',
    ];

    protected function preparerDeuxSocietes(): void
    {
        $this->artisan('migrate');

        Http::fake();
        Http::preventStrayRequests();
        Mail::fake();
        Notification::fake();
        Bus::fake();

        $this->superAdmin = $this->creerUtilisateur(1, null, 'super_admin', 'sa-securite@test.ci');
        $this->superAdmin->forceFill(['super_admin_type' => 'primary'])->save();

        foreach ([self::A, self::B] as $base) {
            $marque = $base === self::B ? self::MARQUE_B : 'SOCA';
            DB::table('companies')->insert(['id' => $base, 'company_name' => $marque . ' SOCIETE', 'activity' => 'Commerce',
                'juridique_form' => 'SARL', 'email_adresse' => strtolower($marque) . '@societe.ci', 'company_code' => $marque . '-CODE' . $base,
                'account_digits' => 6, 'is_blocked' => 0, 'user_id' => $base, 'created_at' => now(), 'updated_at' => now()]);
            $admin = $this->creerUtilisateur($base, $base, 'admin', strtolower($marque) . '-admin@test.ci', $marque);
            DB::table('company_user')->insert(['company_id' => $base, 'user_id' => $base, 'role' => 'admin']);
            $base === self::A ? $this->adminA = $admin : $this->adminB = $admin;
        }

        // Un comptable de A qui ne consulte que les écritures et les états.
        $consultation = ['compta.dashboard' => '1', 'accounting_entry_list' => '0', 'accounting_balance' => '1'];
        $this->comptableA = $this->creerUtilisateur(self::A + 1, self::A, null, 'soca-comptable@test.ci', 'SOCA', $consultation);
        DB::table('company_user')->insert(['company_id' => self::A, 'user_id' => self::A + 1, 'role' => 'collaborateur',
            'habilitations' => json_encode($consultation)]);

        foreach ([self::A, self::B] as $base) {
            $this->remplirDossier($base);
        }
    }

    private function creerUtilisateur(int $id, ?int $company, ?string $role, string $email, string $nom = 'SA', ?array $habilitations = null): User
    {
        DB::table('users')->insert(['id' => $id, 'name' => $nom . ' NOM', 'last_name' => $nom . ' PRENOM', 'email_adresse' => $email,
            'password' => Hash::make('Secret-123!'), 'role' => $role, 'company_id' => $company, 'is_active' => 1, 'is_blocked' => 0,
            'habilitations' => $habilitations ? json_encode($habilitations) : null, 'created_at' => now(), 'updated_at' => now()]);

        return User::findOrFail($id);
    }

    /** Une ligne par table du dossier, identifiant = base ; les tables métier ont des valeurs réalistes. */
    private function remplirDossier(int $base): void
    {
        $m = $base === self::B ? self::MARQUE_B : 'SOCA';
        $commun = ['company_id' => $base, 'user_id' => $base, 'created_at' => now(), 'updated_at' => now()];

        $metier = [
            'exercices_comptables' => [['id' => $base, 'intitule' => $m . ' EXERCICE 2026', 'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31',
                'is_active' => 1, 'cloturer' => 0]],
            'code_journals' => [['id' => $base, 'code_journal' => 'OD', 'intitule' => $m . ' DIVERS', 'type' => 'Opérations Diverses', 'traitement_analytique' => 0]],
            'plan_comptables' => [
                ['id' => $base, 'numero_de_compte' => '601100', 'intitule' => $m . ' ACHATS'],
                ['id' => $base + 1, 'numero_de_compte' => '401100', 'intitule' => $m . ' FOURNISSEURS'],
                ['id' => $base + 2, 'numero_de_compte' => '521100', 'intitule' => $m . ' BANQUE'],
            ],
            'plan_tiers' => [['id' => $base, 'numero_de_tiers' => '40110001', 'intitule' => $m . ' FOURNISSEUR', 'type_de_tiers' => 'Fournisseur',
                'compte_general' => $base + 1]],
            'ecriture_comptables' => [
                ['id' => $base, 'date' => '2026-03-01', 'n_saisie' => 'P' . $base, 'description_operation' => $m . ' LIBELLE', 'reference_piece' => $m . 'REF',
                    'plan_comptable_id' => $base, 'code_journal_id' => $base, 'exercices_comptables_id' => $base, 'debit' => 1000.25, 'credit' => 0,
                    'plan_analytique' => 0, 'statut' => 'approved'],
                ['id' => $base + 1, 'date' => '2026-03-01', 'n_saisie' => 'P' . $base, 'description_operation' => $m . ' LIBELLE', 'reference_piece' => $m . 'REF',
                    'plan_comptable_id' => $base + 1, 'plan_tiers_id' => $base, 'code_journal_id' => $base, 'exercices_comptables_id' => $base, 'debit' => 0,
                    'credit' => 1000.25, 'plan_analytique' => 0, 'statut' => 'approved'],
            ],
            'tresorerie' => [['id' => $base, 'code_journal' => 'BQ' . substr((string) $base, 0, 1), 'intitule' => $m . ' BANQUE', 'compte_de_contrepartie' => $base + 2]],
        ];

        foreach ($metier as $table => $lignes) {
            foreach ($lignes as $ligne) {
                DB::table($table)->insert($this->completer($table, array_merge($commun, $ligne), $base, $m));
            }
        }

        // Toutes les autres tables du dossier, et celles qui s'y rattachent.
        $autres = ['approvals', 'amortissements', 'ventilations_analytiques', 'lignes_releve_bancaire', 'pointages_rapprochement',
            'ia_messages', 'excel_ia_projet_fichiers', 'admin_task_user', 'chat_messages', 'liasse_mappings', 'tier_original_data', 'mouvement_tresorerie'];
        foreach ($this->tables() as $table) {
            if (isset($metier[$table]) || in_array($table, self::TABLES_EXCLUES, true)) {
                continue;
            }
            if (!Schema::hasColumn($table, 'company_id') && !in_array($table, $autres, true)) {
                continue;
            }
            try {
                DB::table($table)->insert($this->completer($table, $commun, $base, $m));
            } catch (\Throwable $e) {
                // Table dont une contrainte refuse la ligne générique : sans incidence sur les attaques.
            }
        }
    }

    private function tables(): array
    {
        return array_map(fn ($t) => $t->name, DB::select("select name from sqlite_master where type='table' order by name"));
    }

    /** Complète les colonnes obligatoires sans défaut, d'après leur type. */
    private function completer(string $table, array $valeurs, int $base, string $marque): array
    {
        $sql = (string) (DB::selectOne("select sql from sqlite_master where name = ?", [$table])->sql ?? '');
        $colonnes = DB::select('pragma table_info("' . $table . '")');
        $noms = array_map(fn ($c) => $c->name, $colonnes);
        $ligne = array_intersect_key($valeurs, array_flip($noms));

        foreach ($colonnes as $c) {
            if (array_key_exists($c->name, $ligne)) {
                continue;
            }
            if ($c->name === 'id' && $c->pk) {
                $ligne['id'] = $base;
                continue;
            }
            if (!$c->notnull || $c->dflt_value !== null) {
                continue;
            }
            if (preg_match('/"' . preg_quote($c->name, '/') . '" in \(\'([^\']*)\'/', $sql, $choix)) {
                $ligne[$c->name] = $choix[1];
                continue;
            }
            $type = strtolower($c->type);
            $ligne[$c->name] = match (true) {
                str_ends_with($c->name, '_id') || str_contains($c->name, '_id_') => $base,
                str_contains($type, 'int') || str_contains($type, 'numeric') || str_contains($type, 'decimal') || str_contains($type, 'float') => 1,
                $type === 'date' => '2026-03-01',
                str_contains($type, 'time') => '2026-03-01 10:00:00',
                default => $marque . ' ' . $c->name,
            };
        }

        return $ligne;
    }

    /** Empreinte de tout ce qui appartient à B (lignes à company_id = B, et ligne d'identifiant B ailleurs). */
    protected function empreinteDeB(): string
    {
        $tout = [];
        foreach ($this->tables() as $table) {
            if (in_array($table, ['sessions', 'cache', 'cache_locks', 'jobs', 'telescope_entries', 'mesures_performance', 'audit_logs', 'erreurs_serveur', 'personal_access_tokens'], true)) {
                continue;
            }
            $q = DB::table($table);
            if (Schema::hasColumn($table, 'company_id')) {
                $q->where('company_id', self::B);
                if (Schema::hasColumn($table, 'id')) {
                    $q->orWhere('id', self::B);
                }
            } elseif (Schema::hasColumn($table, 'id')) {
                $q->whereIn('id', [self::B, self::B + 1, self::B + 2]);
            } else {
                continue;
            }
            $lignes = $q->get()->map(function ($l) {
                $l = (array) $l;
                unset($l['is_online'], $l['last_seen_at'], $l['remember_token']);

                return $l;
            })->sortBy(fn ($l) => json_encode($l))->values();
            $tout[$table] = $lignes;
        }

        return md5(json_encode($tout));
    }

    protected function enSociete(User $u, int $societe)
    {
        return $this->actingAs($u)->withSession(['current_company_id' => $societe, 'current_exercice_id' => $societe]);
    }
}
