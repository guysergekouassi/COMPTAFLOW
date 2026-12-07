<?php

namespace Tests\Feature;

use App\Http\Controllers\Super\SuperAdminIntegrationController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Un dossier COMPTAFLOW, plusieurs applications sources.
 *
 * COMPTAFLOW reçoit les écritures, il ne trie pas les sources : SELFLOW,
 * GESTION-DE-SITES et les applications COMPTA-APK déversent dans le même
 * dossier, chacune sous sa propre clé. Ces épreuves vérifient qu'aucune ne
 * heurte l'autre — ni par la clé de ligne, ni par l'opération, ni par le
 * numéro de saisie — et que rien de ce qui est envoyé ne se perd en silence :
 * ce qui n'entre pas est refusé, avec son motif.
 *
 * Le schéma est monté à la main, comme dans `LiaisonCleParEntrepriseTest` :
 * plusieurs migrations portent du SQL MySQL que SQLite ne lit pas.
 */
class DossierMultiApplicationsTest extends TestCase
{
    private const SECRET = 'secret-serveur-de-test';
    private const DOSSIER = 42;
    private const SELFLOW = 7;
    private const GESTION_SITES = 31;

    private string $cleSelflow;

    protected function setUp(): void
    {
        parent::setUp();

        config(['external_sync.external_sync_secret' => self::SECRET]);
        $this->monterLeSchema();

        DB::table('users')->insert(['id' => 1, 'name' => 'Comptable', 'company_id' => self::DOSSIER, 'role' => 'admin']);

        $this->cleSelflow = 'cptf_live_' . str_pad('42', 40, 'k');
        DB::table('companies')->insert([
            'id'                        => self::DOSSIER,
            'company_name'              => 'ELIKET MARKET',
            'user_id'                   => 1,
            'selflow_company_id'        => self::SELFLOW,
            'selflow_sync_key_hash'     => hash('sha256', $this->cleSelflow),
            'selflow_sync_key_chiffree' => Crypt::encryptString($this->cleSelflow),
            'selflow_linked_at'         => now(),
        ]);

        DB::table('exercices_comptables')->insert([
            ['company_id' => self::DOSSIER, 'user_id' => 1, 'is_active' => false, 'cloturer' => false,
             'date_debut' => '2025-01-01', 'date_fin' => '2025-12-31', 'intitule' => 'Exercice 2025'],
            ['company_id' => self::DOSSIER, 'user_id' => 1, 'is_active' => true, 'cloturer' => false,
             'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'intitule' => 'Exercice 2026'],
        ]);
        DB::table('code_journals')->insert([
            'code_journal' => 'VTE', 'intitule' => 'Ventes', 'type' => 'Ventes',
            'user_id' => 1, 'company_id' => self::DOSSIER,
        ]);
    }

    // ═════════════════════════════════════════════════════════════════════════
    // Plusieurs applications sur un même dossier
    // ═════════════════════════════════════════════════════════════════════════

    public function test_un_dossier_lie_a_selflow_peut_aussi_etre_lie_a_gestion_de_sites(): void
    {
        $this->provisionnerGestionDeSites(self::GESTION_SITES)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('company_id', self::DOSSIER);

        $dossier = DB::table('companies')->where('id', self::DOSSIER)->first();
        $this->assertSame(self::SELFLOW, (int) $dossier->selflow_company_id);
        $this->assertSame(self::GESTION_SITES, (int) $dossier->gestionsites_company_id);
    }

    public function test_la_meme_source_ne_peut_pas_lier_le_dossier_a_une_seconde_entreprise(): void
    {
        $this->provisionnerGestionDeSites(self::GESTION_SITES)->assertOk();

        $this->provisionnerGestionDeSites(99)
            ->assertStatus(409)
            ->assertJsonPath('success', false);
    }

    public function test_les_deux_sources_deversent_sans_collision_de_cle_ni_de_numero(): void
    {
        $cleGestion = $this->provisionnerGestionDeSites(self::GESTION_SITES)->json('sync_key');

        // SELFLOW : clés déjà préfixées par sa source, comme il les envoie.
        $this->deverser($this->cleSelflow, [
            $this->ligne('SELFLOW-7-1', 'SELFLOW-7-OP1', '411000', 1000, 0),
            $this->ligne('SELFLOW-7-2', 'SELFLOW-7-OP1', '701000', 0, 1000, true),
        ])->assertOk()->assertJsonPath('count', 2);

        // GESTION-DE-SITES : clés brutes `L{id}`, `OP{id}` — et, pour forcer la
        // collision, une ligne qui reprend mot pour mot une clé SELFLOW.
        $this->deverser($cleGestion, [
            $this->ligne('L1', 'OP1', '411000', 500, 0),
            $this->ligne('SELFLOW-7-1', 'OP1', '701000', 0, 500, true),
        ])->assertOk()->assertJsonPath('count', 2);

        $lignes = DB::table('ecriture_comptables')->orderBy('id')->get();
        $this->assertCount(4, $lignes);

        // Chaque clé est rangée dans l'espace de sa source.
        $this->assertSame([
            'SELFLOW-7-1', 'SELFLOW-7-2',
            'GESTION-DE-SITES-31-L1', 'GESTION-DE-SITES-31-SELFLOW-7-1',
        ], $lignes->pluck('cle_selflow')->all());

        // L'opération aussi — c'était l'écart du 25/11 : `OP1` était rangé brut.
        $this->assertSame(
            ['SELFLOW-7-OP1', 'GESTION-DE-SITES-31-OP1'],
            $lignes->pluck('operation_selflow')->unique()->values()->all()
        );

        // Un numéro de saisie par opération, jamais partagé entre sources.
        $numeroSelflow = $lignes->where('operation_selflow', 'SELFLOW-7-OP1')->pluck('n_saisie')->unique();
        $numeroGestion = $lignes->where('operation_selflow', 'GESTION-DE-SITES-31-OP1')->pluck('n_saisie')->unique();
        $this->assertCount(1, $numeroSelflow);
        $this->assertCount(1, $numeroGestion);
        $this->assertNotSame($numeroSelflow->first(), $numeroGestion->first());

        // Chaque source date sa propre réception.
        $dossier = DB::table('companies')->where('id', self::DOSSIER)->first();
        $this->assertNotNull($dossier->selflow_last_deposit_at);
        $this->assertNotNull($dossier->gestionsites_last_deposit_at);
    }

    public function test_le_rejeu_de_chaque_source_est_idempotent(): void
    {
        $cleGestion = $this->provisionnerGestionDeSites(self::GESTION_SITES)->json('sync_key');
        $selflow = [
            $this->ligne('SELFLOW-7-1', 'SELFLOW-7-OP1', '411000', 1000, 0),
            $this->ligne('SELFLOW-7-2', 'SELFLOW-7-OP1', '701000', 0, 1000, true),
        ];
        $gestion = [
            $this->ligne('L1', 'OP1', '411000', 500, 0),
            $this->ligne('L2', 'OP1', '701000', 0, 500, true),
        ];

        $this->deverser($this->cleSelflow, $selflow)->assertOk();
        $this->deverser($cleGestion, $gestion)->assertOk();
        $avant = DB::table('ecriture_comptables')->orderBy('id')->get(['cle_selflow', 'n_saisie'])->toArray();

        $this->deverser($this->cleSelflow, $selflow)->assertOk()
            ->assertJsonPath('count', 0)->assertJsonPath('ignorees', 2);
        $this->deverser($cleGestion, $gestion)->assertOk()
            ->assertJsonPath('count', 0)->assertJsonPath('ignorees', 2);

        $this->assertEquals($avant, DB::table('ecriture_comptables')->orderBy('id')->get(['cle_selflow', 'n_saisie'])->toArray());
    }

    public function test_deux_applications_compta_apk_aux_memes_cles_brutes_ne_se_heurtent_pas(): void
    {
        [$jetonA] = $this->applicationBearer('rh-flow', 'P-1');
        [$jetonB] = $this->applicationBearer('rh-flow-2', 'P-1');

        $lignes = [
            $this->ligne('L1', 'OP1', '411000', 300, 0),
            $this->ligne('L2', 'OP1', '701000', 0, 300, true),
        ];

        $this->deverserParJeton($jetonA, $lignes)->assertOk()->assertJsonPath('count', 2);
        $this->deverserParJeton($jetonB, $lignes)->assertOk()->assertJsonPath('count', 2);

        $operations = DB::table('ecriture_comptables')->pluck('operation_selflow')->unique()->values()->all();
        $this->assertSame(['RH-FLOW.P-1-OP1', 'RH-FLOW-2.P-1-OP1'], $operations);
        $this->assertCount(2, DB::table('ecriture_comptables')->pluck('n_saisie')->unique());

        // Une application COMPTA-APK ne date pas la réception de SELFLOW.
        $this->assertNull(DB::table('companies')->where('id', self::DOSSIER)->value('selflow_last_deposit_at'));
    }

    // ═════════════════════════════════════════════════════════════════════════
    // Aucune perte : ce qui n'entre pas est refusé, avec son motif
    // ═════════════════════════════════════════════════════════════════════════

    public function test_l_exercice_est_celui_de_la_date_et_non_l_exercice_actif(): void
    {
        $this->deverser($this->cleSelflow, [
            $this->ligne('SELFLOW-7-1', 'SELFLOW-7-OP1', '411000', 1000, 0, false, '2025-11-30'),
            $this->ligne('SELFLOW-7-2', 'SELFLOW-7-OP1', '701000', 0, 1000, true, '2025-11-30'),
        ])->assertOk()->assertJsonPath('count', 2);

        $exercice2025 = DB::table('exercices_comptables')->where('intitule', 'Exercice 2025')->value('id');
        $this->assertSame([$exercice2025], DB::table('ecriture_comptables')
            ->pluck('exercices_comptables_id')->unique()->map(fn ($id) => (int) $id)->values()->all());
    }

    public function test_un_exercice_clos_est_refuse_et_rien_n_entre(): void
    {
        DB::table('exercices_comptables')->where('intitule', 'Exercice 2025')->update(['cloturer' => true]);

        $reponse = $this->deverser($this->cleSelflow, [
            $this->ligne('SELFLOW-7-1', 'SELFLOW-7-OP1', '411000', 1000, 0, false, '2025-11-30'),
            $this->ligne('SELFLOW-7-2', 'SELFLOW-7-OP1', '701000', 0, 1000, true, '2025-11-30'),
        ])->assertStatus(422)->assertJsonPath('success', false);

        $this->assertStringContainsString('clos', implode(' ', $reponse->json('refus')));
        $this->assertSame(0, DB::table('ecriture_comptables')->count());
    }

    public function test_une_date_hors_exercice_est_refusee(): void
    {
        $reponse = $this->deverser($this->cleSelflow, [
            $this->ligne('SELFLOW-7-1', 'SELFLOW-7-OP1', '411000', 1000, 0, false, '2024-03-01'),
            $this->ligne('SELFLOW-7-2', 'SELFLOW-7-OP1', '701000', 0, 1000, true, '2024-03-01'),
        ])->assertStatus(422);

        $this->assertStringContainsString('hors de tout exercice', implode(' ', $reponse->json('refus')));
        $this->assertSame(0, DB::table('ecriture_comptables')->count());
    }

    public function test_l_exercice_annonce_par_la_source_est_compare_a_celui_de_la_date(): void
    {
        // La source travaille en 2026 ; la pièce est datée de 2025.
        $this->postJson('/api/external/ecritures/deverser', [
            'atomique'       => true,
            'exercice_debut' => '2026-01-01',
            'exercice_fin'   => '2026-12-31',
            'ecritures'      => [
                $this->ligne('SELFLOW-7-1', 'SELFLOW-7-OP1', '411000', 1000, 0, false, '2025-11-30'),
                $this->ligne('SELFLOW-7-2', 'SELFLOW-7-OP1', '701000', 0, 1000, true, '2025-11-30'),
            ],
        ], ['X-Company-Key' => $this->cleSelflow])->assertStatus(409)->assertJsonStructure(['refus']);

        $this->assertSame(0, DB::table('ecriture_comptables')->count());
    }

    public function test_une_operation_desequilibree_est_refusee_en_mode_atomique(): void
    {
        $reponse = $this->deverser($this->cleSelflow, [
            $this->ligne('SELFLOW-7-1', 'SELFLOW-7-OP1', '411000', 1000, 0),
            $this->ligne('SELFLOW-7-2', 'SELFLOW-7-OP1', '701000', 0, 900, true),
        ])->assertStatus(422)->assertJsonPath('success', false);

        $this->assertStringContainsString('déséquilibrée', implode(' ', $reponse->json('refus')));
        $this->assertSame(0, DB::table('ecriture_comptables')->count());
    }

    public function test_une_ligne_a_deux_comptes_est_refusee(): void
    {
        $ligne = $this->ligne('SELFLOW-7-1', 'SELFLOW-7-OP1', '411000', 1000, 1000);
        $ligne['compte_credit'] = '701000';

        $reponse = $this->deverser($this->cleSelflow, [$ligne])->assertStatus(422);

        $this->assertStringContainsString('deux comptes', implode(' ', $reponse->json('refus')));
        $this->assertSame(0, DB::table('ecriture_comptables')->count());
    }

    public function test_le_justificatif_brut_de_gestion_de_sites_ne_vise_que_ses_lignes(): void
    {
        $cleGestion = $this->provisionnerGestionDeSites(self::GESTION_SITES)->json('sync_key');

        // Les deux sources ont une opération qu'elles nomment « OP1 ».
        $this->deverser($this->cleSelflow, [
            $this->ligne('SELFLOW-7-1', 'OP1', '411000', 1000, 0),
            $this->ligne('SELFLOW-7-2', 'OP1', '701000', 0, 1000, true),
        ])->assertOk();
        $this->deverser($cleGestion, [
            $this->ligne('L1', 'OP1', '411000', 500, 0),
            $this->ligne('L2', 'OP1', '701000', 0, 500, true),
        ])->assertOk();

        $pdf = "%PDF-1.4\n% épreuve\n";
        try {
            // GESTION-DE-SITES envoie sa clé brute, comme aujourd'hui.
            $this->postJson('/api/external/pieces-justificatives/deverser', [
                'operation_source' => 'OP1',
                'nom_fichier'      => 'facture.pdf',
                'sha256'           => hash('sha256', $pdf),
                'contenu_base64'   => base64_encode($pdf),
            ], ['X-Company-Key' => $cleGestion])->assertStatus(201)->assertJsonPath('nombre_lignes', 2);

            $this->assertSame(2, DB::table('ecriture_comptables')
                ->where('cle_selflow', 'like', 'GESTION-DE-SITES-%')->whereNotNull('piece_justificatif')->count());
            $this->assertSame(0, DB::table('ecriture_comptables')
                ->where('cle_selflow', 'like', 'SELFLOW-%')->whereNotNull('piece_justificatif')->count());
        } finally {
            foreach (glob(storage_path('app/private/justificatifs/' . self::DOSSIER . '/*')) ?: [] as $fichier) {
                @unlink($fichier);
            }
            @rmdir(storage_path('app/private/justificatifs/' . self::DOSSIER));
        }
    }

    // ═════════════════════════════════════════════════════════════════════════
    // Registre COMPTA-APK et GESTION-DE-SITES
    // ═════════════════════════════════════════════════════════════════════════

    public function test_revoquer_gestion_de_sites_dans_la_console_coupe_sa_cle(): void
    {
        $appId = $this->applicationGestionDeSites('gestion-de-sites');
        $cleGestion = $this->provisionnerGestionDeSites(self::GESTION_SITES)->json('sync_key');

        // Le provisionnement a reporté la liaison au registre.
        $this->assertSame('active', DB::table('integration_application_companies')
            ->where('integration_application_id', $appId)->where('company_id', self::DOSSIER)->value('status'));

        $this->deverser($cleGestion, [
            $this->ligne('L1', 'OP1', '411000', 500, 0),
            $this->ligne('L2', 'OP1', '701000', 0, 500, true),
        ])->assertOk();

        app(SuperAdminIntegrationController::class)->revoquer($appId);

        $this->deverser($cleGestion, [
            $this->ligne('L3', 'OP2', '411000', 500, 0),
            $this->ligne('L4', 'OP2', '701000', 0, 500, true),
        ])->assertStatus(403);

        $this->assertSame(2, DB::table('ecriture_comptables')->count());

        // SELFLOW, lui, n'est pas touché par la révocation de GESTION-DE-SITES.
        $this->deverser($this->cleSelflow, [
            $this->ligne('SELFLOW-7-1', 'SELFLOW-7-OP1', '411000', 1000, 0),
            $this->ligne('SELFLOW-7-2', 'SELFLOW-7-OP1', '701000', 0, 1000, true),
        ])->assertOk();
    }

    public function test_supprimer_le_lien_dans_la_console_coupe_la_cle_gestion_de_sites(): void
    {
        $appId = $this->applicationGestionDeSites('gestion-de-sites');
        $cleGestion = $this->provisionnerGestionDeSites(self::GESTION_SITES)->json('sync_key');

        app(SuperAdminIntegrationController::class)->delier($appId, self::DOSSIER);

        $this->deverser($cleGestion, [
            $this->ligne('L1', 'OP1', '411000', 500, 0),
            $this->ligne('L2', 'OP1', '701000', 0, 500, true),
        ])->assertStatus(401);

        $this->assertSame(0, DB::table('ecriture_comptables')->count());
    }

    public function test_un_jeton_bearer_gestion_de_sites_est_reconnu_comme_gestion_de_sites(): void
    {
        DB::table('companies')->where('id', self::DOSSIER)->update(['gestionsites_company_id' => self::GESTION_SITES]);
        [$jeton] = $this->applicationBearer('gestion-de-sites-2', (string) self::GESTION_SITES);

        // Un parcours propre à GESTION-DE-SITES, refusé avant ce lot au code
        // `GESTION-DE-SITES-2` que donnait strtoupper().
        $this->withHeaders($this->entetesBearer($jeton))
            ->postJson('/api/external/gestionsites/tiers/lister')
            ->assertOk()->assertJsonPath('success', true);

        $this->deverserParJeton($jeton, [
            $this->ligne('L1', 'OP1', '411000', 500, 0),
            $this->ligne('L2', 'OP1', '701000', 0, 500, true),
        ])->assertOk()->assertJsonPath('count', 2);

        $this->assertSame(['GESTION-DE-SITES-31-OP1'],
            DB::table('ecriture_comptables')->pluck('operation_selflow')->unique()->values()->all());
        $this->assertNotNull(DB::table('companies')->where('id', self::DOSSIER)->value('gestionsites_last_deposit_at'));
    }

    // ═════════════════════════════════════════════════════════════════════════
    // Outils
    // ═════════════════════════════════════════════════════════════════════════

    private function provisionnerGestionDeSites(int $gestionSitesId)
    {
        return $this->postJson('/api/external/gestionsites/companies/provision', [
            'gestionsites_company_id' => $gestionSitesId,
            'comptaflow_company_id'   => self::DOSSIER,
        ], ['X-Sync-Secret' => self::SECRET]);
    }

    private function deverser(string $cle, array $lignes)
    {
        return $this->postJson('/api/external/ecritures/deverser', [
            'atomique'  => true,
            'ecritures' => $lignes,
        ], ['X-Company-Key' => $cle]);
    }

    private function deverserParJeton(string $jeton, array $lignes)
    {
        return $this->withHeaders($this->entetesBearer($jeton))
            ->postJson('/api/external/ecritures/deverser', ['atomique' => true, 'ecritures' => $lignes]);
    }

    private function entetesBearer(string $jeton): array
    {
        return [
            'Authorization'       => 'Bearer ' . $jeton,
            'X-Request-Timestamp' => (string) now()->timestamp,
            'X-Request-Nonce'     => Str::random(24),
        ];
    }

    private function ligne(string $cle, string $operation, string $compte, float $debit, float $credit,
        bool $auCredit = false, string $date = '2026-06-15'): array
    {
        return [
            'cle_source'         => $cle,
            'operation_source'   => $operation,
            'date_ecriture'      => $date,
            'code_journal'       => 'VTE',
            'libelle'            => 'Facture ' . $operation,
            'reference_document' => 'FA-042',
            'compte_debit'       => $auCredit ? null : $compte,
            'compte_credit'      => $auCredit ? $compte : null,
            'debit'              => $debit,
            'credit'             => $credit,
        ];
    }

    private function applicationGestionDeSites(string $code): int
    {
        return DB::table('integration_applications')->insertGetId([
            'code' => $code, 'name' => 'GESTION-DE-SITES', 'type' => 'maison',
            'status' => 'active', 'auth_mode' => 'legacy',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Une application COMPTA-APK liée au dossier, et un jeton valide. */
    private function applicationBearer(string $code, string $partenaire): array
    {
        $appId = DB::table('integration_applications')->insertGetId([
            'code' => $code, 'name' => strtoupper($code), 'type' => 'maison',
            'status' => 'active', 'auth_mode' => 'bearer',
            'client_id' => 'cf_app_' . $code, 'client_secret_hash' => Hash::make('secret'),
            'client_secret_expires_at' => now()->addYear(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('integration_application_companies')->insert([
            'integration_application_id' => $appId, 'company_id' => self::DOSSIER,
            'partner_company_id' => $partenaire, 'partner_company_name' => 'Partenaire',
            'permissions' => json_encode(['referentiel', 'ecritures', 'pieces_justificatives']),
            'status' => 'active', 'linked_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $jeton = 'jeton-' . $code . '-' . Str::random(16);
        DB::table('integration_api_tokens')->insert([
            'integration_application_id' => $appId, 'company_id' => self::DOSSIER,
            'token_hash' => hash('sha256', $jeton), 'expires_at' => now()->addHour(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return [$jeton, $appId];
    }

    private function monterLeSchema(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('action')->nullable();
            $table->string('model_type')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->text('description')->nullable();
            $table->longText('payload')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email_adresse')->nullable();
            $table->string('password')->nullable();
            $table->string('role')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('company_id')->nullable();
            $table->timestamps();
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_blocked')->default(false);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->integer('account_digits')->default(8);
            $table->integer('journal_code_digits')->default(4);
            $table->integer('tier_digits')->default(6);
            $table->string('tier_id_type')->default('numeric');
            $table->unsignedBigInteger('selflow_company_id')->nullable()->unique();
            $table->string('selflow_sync_key_hash', 64)->nullable()->unique();
            $table->string('selflow_sync_key_hash_precedente', 64)->nullable();
            $table->timestamp('selflow_sync_key_precedente_expire_at')->nullable();
            $table->text('selflow_sync_key_chiffree')->nullable();
            $table->timestamp('selflow_sync_key_revoked_at')->nullable();
            $table->timestamp('selflow_linked_at')->nullable();
            $table->timestamp('selflow_last_deposit_at')->nullable();
            $table->string('selflow_sync_status')->nullable();
            $table->unsignedBigInteger('gestionsites_company_id')->nullable()->unique();
            $table->string('gestionsites_sync_key_hash', 64)->nullable()->unique();
            $table->text('gestionsites_sync_key_chiffree')->nullable();
            $table->timestamp('gestionsites_sync_key_revoked_at')->nullable();
            $table->timestamp('gestionsites_linked_at')->nullable();
            $table->timestamp('gestionsites_last_deposit_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('plan_comptables', function (Blueprint $table) {
            $table->id();
            $table->string('numero_de_compte');
            $table->string('numero_original')->nullable();
            $table->string('intitule');
            $table->string('type_de_compte')->nullable();
            $table->string('classe')->nullable();
            $table->string('adding_strategy')->default('manuel');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('company_id');
            $table->timestamps();
        });

        Schema::create('code_journals', function (Blueprint $table) {
            $table->id();
            $table->string('code_journal');
            $table->string('numero_original')->nullable();
            $table->string('intitule');
            $table->string('type')->nullable();
            $table->unsignedBigInteger('compte_de_tresorerie')->nullable();
            $table->string('compte_de_contrepartie')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('company_id');
            $table->timestamps();
        });

        Schema::create('plan_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('numero_de_tiers');
            $table->string('numero_original')->nullable();
            $table->unsignedBigInteger('compte_general')->nullable();
            $table->string('intitule');
            $table->string('type_de_tiers');
            $table->string('ncc')->nullable();
            $table->string('rccm')->nullable();
            $table->string('email')->nullable();
            $table->string('telephone')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('company_id');
            $table->timestamps();
        });

        Schema::create('ecriture_comptables', function (Blueprint $table) {
            $table->id();
            $table->date('date')->nullable();
            $table->string('n_saisie')->nullable();
            $table->string('description_operation')->nullable();
            $table->string('reference_piece')->nullable();
            $table->string('cle_selflow', 64)->nullable();
            $table->string('operation_selflow', 64)->nullable();
            $table->string('n_saisie_user')->nullable();
            $table->string('piece_justificatif')->nullable();
            $table->unsignedBigInteger('plan_comptable_id')->nullable();
            $table->unsignedBigInteger('plan_tiers_id')->nullable();
            $table->unsignedBigInteger('code_journal_id')->nullable();
            $table->unsignedBigInteger('exercices_comptables_id')->nullable();
            $table->decimal('debit', 20, 2)->default(0);
            $table->decimal('credit', 20, 2)->default(0);
            $table->string('statut')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('company_id');
            $table->timestamps();
            $table->unique(['company_id', 'cle_selflow']);
        });

        Schema::create('exercices_comptables', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('parent_company_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('intitule')->nullable();
            $table->boolean('cloturer')->default(false);
            $table->boolean('is_active')->default(true);
            $table->date('date_debut')->nullable();
            $table->date('date_fin')->nullable();
        });

        Schema::create('integration_applications', function (Blueprint $table) {
            $table->id(); $table->string('code')->unique(); $table->string('name');
            $table->string('type'); $table->string('status'); $table->string('auth_mode');
            $table->string('client_id')->nullable(); $table->string('client_secret_hash')->nullable();
            $table->timestamp('client_secret_expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('last_connected_at')->nullable(); $table->timestamp('last_deposit_at')->nullable();
            $table->timestamps();
        });
        Schema::create('integration_application_companies', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('integration_application_id');
            $table->unsignedBigInteger('company_id'); $table->json('permissions');
            $table->string('partner_company_id', 100)->nullable();
            $table->string('partner_company_name')->nullable();
            $table->string('status'); $table->timestamp('linked_at')->nullable();
            $table->timestamp('revoked_at')->nullable(); $table->timestamps();
            $table->unique(['integration_application_id', 'company_id']);
        });
        Schema::create('integration_api_tokens', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('integration_application_id');
            $table->unsignedBigInteger('company_id'); $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at'); $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable(); $table->timestamps();
        });
        Schema::create('integration_request_nonces', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('integration_application_id');
            $table->char('nonce_hash', 64); $table->timestamp('created_at');
            $table->unique(['integration_application_id', 'nonce_hash']);
        });
        Schema::create('integration_api_events', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('integration_application_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable(); $table->string('event');
            $table->string('route')->nullable(); $table->string('ip_address', 45)->nullable();
            $table->unsignedSmallInteger('http_status')->nullable(); $table->json('details')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->string('http_method', 10)->nullable(); $table->unsignedInteger('duration_ms')->nullable();
            $table->string('request_id', 64)->nullable();
        });
    }
}
