<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Une application maison autorisée (INTEGRATION_AUTO_LIAISON) liste les dossiers COMPTAFLOW et lie
 * elle-même une de ses entreprises à un dossier, sans passer par le Super Admin (RH-FLOW, 03/12/2026).
 */
class IntegrationDossiersAutoLiaisonTest extends TestCase
{
    private const APP = 10;
    private const IDENTIFIANTS = ['client_id' => 'cf_app_rh', 'client_secret' => 'secret-rh'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->monterSchema();

        DB::table('companies')->insert([
            ['id' => 42, 'company_name' => 'LA FABRIQUE SAS', 'is_active' => true, 'is_blocked' => false],
            ['id' => 43, 'company_name' => 'LEADER WORLD PERFECT', 'is_active' => true, 'is_blocked' => false],
            ['id' => 44, 'company_name' => 'Dossier bloqué', 'is_active' => true, 'is_blocked' => true],
            ['id' => 45, 'company_name' => 'Dossier inactif', 'is_active' => false, 'is_blocked' => false],
        ]);
        DB::table('integration_applications')->insert([
            'id' => self::APP, 'code' => 'rh-flow', 'name' => 'RH-FLOW', 'type' => 'maison', 'status' => 'active',
            'auth_mode' => 'bearer', 'client_id' => self::IDENTIFIANTS['client_id'],
            'client_secret_hash' => Hash::make(self::IDENTIFIANTS['client_secret']),
            'client_secret_expires_at' => now()->addYear(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        config(['external_sync.applications_auto_liaison' => ['rh-flow']]);
    }

    private function lier(int $dossier, string $partenaire = '104', string $nom = 'la fabrique sas')
    {
        return $this->postJson('/api/integration/dossiers/lier', self::IDENTIFIANTS + [
            'company_id' => $dossier, 'partner_company_id' => $partenaire, 'partner_company_name' => $nom,
        ]);
    }

    public function test_sans_autorisation_sur_le_serveur_la_liste_et_la_liaison_sont_refusees(): void
    {
        config(['external_sync.applications_auto_liaison' => []]);

        $this->postJson('/api/integration/dossiers', self::IDENTIFIANTS)->assertForbidden()->assertJsonMissingPath('data');
        $this->lier(42)->assertForbidden();
        $this->assertSame(0, DB::table('integration_application_companies')->count());
    }

    public function test_des_identifiants_invalides_sont_refuses(): void
    {
        $this->postJson('/api/integration/dossiers', ['client_id' => 'cf_app_rh', 'client_secret' => 'faux'])
            ->assertUnauthorized()->assertJsonMissingPath('data');
        $this->assertSame('auth.failed', DB::table('integration_api_events')->latest('id')->value('event'));
    }

    public function test_une_application_externe_ne_choisit_pas_ses_dossiers(): void
    {
        DB::table('integration_applications')->where('id', self::APP)->update(['type' => 'externe']);

        $this->postJson('/api/integration/dossiers', self::IDENTIFIANTS)->assertForbidden();
    }

    public function test_la_liste_donne_les_dossiers_actifs_et_l_entreprise_liee_a_chacun(): void
    {
        $this->lier(43, '3', 'LEADER WORLD PERFECT')->assertOk();

        $data = $this->postJson('/api/integration/dossiers', self::IDENTIFIANTS)->assertOk()->json('data');

        $this->assertSame([42, 43], array_column($data, 'id'), 'dossiers bloqués et inactifs exclus');
        $this->assertSame('LA FABRIQUE SAS', $data[0]['name']);
        $this->assertNull($data[0]['partner_company_id']);
        $this->assertSame('3', $data[1]['partner_company_id']);
        $this->assertSame('LEADER WORLD PERFECT', $data[1]['partner_company_name']);
    }

    public function test_la_liaison_ouvre_l_acces_au_dossier(): void
    {
        // Avant : aucun jeton pour ce dossier
        $this->postJson('/api/integration/token', self::IDENTIFIANTS + ['company_id' => 42])->assertStatus(422);

        $this->lier(42)->assertOk()->assertJsonPath('company.id', 42)->assertJsonPath('company.name', 'LA FABRIQUE SAS');

        $liaison = DB::table('integration_application_companies')->where('company_id', 42)->first();
        $this->assertSame('active', $liaison->status);
        $this->assertSame('104', $liaison->partner_company_id);
        $this->assertSame(['referentiel', 'ecritures', 'pieces_justificatives'], json_decode($liaison->permissions, true));
        $this->assertSame('link.created', DB::table('integration_api_events')->latest('id')->value('event'));

        $this->postJson('/api/integration/token', self::IDENTIFIANTS + ['company_id' => 42])
            ->assertOk()->assertJsonPath('company.id', 42);
    }

    public function test_une_entreprise_et_un_dossier_ne_sont_lies_qu_une_fois(): void
    {
        $this->lier(42)->assertOk();
        $this->lier(42)->assertOk(); // même liaison redemandée : rien ne change
        $this->assertSame(1, DB::table('integration_application_companies')->count());

        // L'entreprise 104 vers un autre dossier, ou une autre entreprise vers le dossier 42 : refusé
        $this->lier(43)->assertStatus(409)->assertJsonPath('success', false);
        $this->lier(42, '3', 'LEADER WORLD PERFECT')->assertStatus(409);
        $this->assertSame(1, DB::table('integration_application_companies')->count());

        // Dossier bloqué ou inconnu
        $this->lier(44, '7', 'AUTRE')->assertNotFound();
        $this->lier(999, '7', 'AUTRE')->assertNotFound();
    }

    private function monterSchema(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('company_name');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_blocked')->default(false);
            $table->softDeletes();
        });
        Schema::create('integration_applications', function (Blueprint $table) {
            $table->id(); $table->string('code'); $table->string('name');
            $table->string('type'); $table->string('status'); $table->string('auth_mode');
            $table->string('client_id')->nullable(); $table->string('client_secret_hash')->nullable();
            $table->timestamp('client_secret_expires_at')->nullable();
            $table->timestamp('last_connected_at')->nullable();
            $table->timestamps();
        });
        Schema::create('integration_application_companies', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('integration_application_id');
            $table->unsignedBigInteger('company_id'); $table->json('permissions');
            $table->string('status'); $table->timestamp('linked_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('partner_company_id', 100)->nullable(); $table->string('partner_company_name')->nullable();
            $table->timestamps();
        });
        Schema::create('integration_api_tokens', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('integration_application_id');
            $table->unsignedBigInteger('company_id'); $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at'); $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable(); $table->timestamps();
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
