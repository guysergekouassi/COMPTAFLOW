<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\PlanComptable;
use App\Models\User;
use App\Services\Gouvernance\JournalLisible;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * ANO-CF-06 : les écritures envoyées par une application (RH Flow, SellFlow,
 * Gestion de sites) n'apparaissaient pas dans l'audit.
 *
 * Le journal s'arrêtait quand aucun utilisateur n'était connecté — toujours le
 * cas d'un appel d'intégration. L'opération est désormais tracée au nom de
 * l'application vérifiée par `integration.auth`, sans utilisateur humain.
 */
class AuditDesApplicationsTest extends TestCase
{
    use DatabaseTransactions;

    private Company $dossier;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->dossier = Company::create([
            'company_name' => 'AUDIT APPLI SARL',
            'activity' => 'Test',
            'juridique_form' => 'SARL',
            'email_adresse' => 'audit' . uniqid() . '@test.ci',
            'user_id' => $this->admin->id,
            'account_digits' => 6,
        ]);
        $this->dossier->forceFill(['is_active' => true, 'is_blocked' => false])->save();
        $this->admin->update(['company_id' => $this->dossier->id]);

        DB::table('exercices_comptables')->insert([
            'company_id' => $this->dossier->id, 'user_id' => $this->admin->id,
            'is_active' => true, 'cloturer' => false,
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'intitule' => 'EXERCICE 2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('code_journals')->insert([
            'code_journal' => 'PAI', 'intitule' => 'Paie', 'type' => 'Opérations diverses', 'traitement_analytique' => 'non',
            'user_id' => $this->admin->id, 'company_id' => $this->dossier->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        AuditLog::query()->delete();
    }

    /** RH Flow, application du registre, avec un jeton valide sur ce dossier. */
    private function jetonRhFlow(): array
    {
        $appId = DB::table('integration_applications')->insertGetId([
            'code' => 'rh-flow-audit', 'name' => 'RH Flow', 'type' => 'maison',
            'status' => 'active', 'auth_mode' => 'bearer',
            'client_id' => 'cf_app_rh_flow_audit', 'client_secret_hash' => Hash::make('secret'),
            'client_secret_expires_at' => now()->addYear(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('integration_application_companies')->insert([
            'integration_application_id' => $appId, 'company_id' => $this->dossier->id,
            'partner_company_id' => 'RH-1', 'partner_company_name' => 'Partenaire',
            'permissions' => json_encode(['referentiel', 'ecritures']),
            'status' => 'active', 'linked_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $jeton = 'jeton-rh-' . Str::random(24);
        DB::table('integration_api_tokens')->insert([
            'integration_application_id' => $appId, 'company_id' => $this->dossier->id,
            'token_hash' => hash('sha256', $jeton), 'expires_at' => now()->addHour(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return [$jeton, $appId];
    }

    private function ligne(string $cle, string $compte, float $debit, float $credit, bool $auCredit = false): array
    {
        return [
            'cle_source' => $cle, 'operation_source' => 'PAIE-12',
            'date_ecriture' => '2026-06-30', 'code_journal' => 'PAI',
            'libelle' => 'Paie juin', 'reference_document' => 'PAIE-06',
            'compte_debit' => $auCredit ? null : $compte,
            'compte_credit' => $auCredit ? $compte : null,
            'debit' => $debit, 'credit' => $credit,
        ];
    }

    public function test_les_ecritures_d_rh_flow_sont_tracees_au_nom_de_l_application(): void
    {
        [$jeton, $appId] = $this->jetonRhFlow();

        $this->withHeaders([
            'Authorization' => 'Bearer ' . $jeton,
            'X-Request-Timestamp' => (string) now()->timestamp,
            'X-Request-Nonce' => Str::random(24),
        ])->postJson('/api/external/ecritures/deverser', [
            'atomique' => true,
            'ecritures' => [
                $this->ligne('L1', '661100', 250000.55, 0),
                $this->ligne('L2', '422000', 0, 250000.55, true),
            ],
        ])->assertOk()->assertJsonPath('count', 2);

        $lignes = DB::table('ecriture_comptables')->where('company_id', $this->dossier->id)->pluck('id');
        $this->assertCount(2, $lignes);

        $journal = AuditLog::where('model_type', \App\Models\EcritureComptable::class)
            ->whereIn('model_id', $lignes)->where('action', 'CREATE')->get();
        $this->assertCount(2, $journal, 'Chaque écriture reçue apparaît dans l\'audit.');

        foreach ($journal as $log) {
            // Aucun humain n'est inventé : l'acteur est l'application.
            $this->assertNull($log->user_id);
            $this->assertSame($this->dossier->id, (int) $log->company_id);
            $this->assertSame('application', $log->payload['acteur']['type']);
            $this->assertSame('Application RH Flow', $log->payload['acteur']['nom']);
            $this->assertSame($appId, (int) $log->payload['acteur']['integration_application_id']);
        }

        // Le journal lisible de la page Contrôle nomme l'application.
        $ligne = (new JournalLisible($this->dossier->id))->lire($journal->first()->load('user'));
        $this->assertSame('Application RH Flow', $ligne['auteur']);
    }

    public function test_sans_application_ni_utilisateur_rien_n_est_trace_au_nom_d_un_humain(): void
    {
        PlanComptable::create([
            'company_id' => $this->dossier->id, 'user_id' => $this->admin->id,
            'numero_de_compte' => '601000', 'intitule' => 'ACHATS',
        ]);

        $this->assertSame(0, AuditLog::count());
    }

    public function test_l_audit_d_un_utilisateur_connecte_est_inchange(): void
    {
        $this->actingAs($this->admin)->withSession(['current_company_id' => $this->dossier->id]);
        session(['current_company_id' => $this->dossier->id]);

        $compte = PlanComptable::create([
            'company_id' => $this->dossier->id, 'user_id' => $this->admin->id,
            'numero_de_compte' => '601000', 'intitule' => 'ACHATS',
        ]);

        $log = AuditLog::where('model_type', PlanComptable::class)->where('model_id', $compte->id)->sole();
        $this->assertSame($this->admin->id, (int) $log->user_id);
        $this->assertArrayNotHasKey('acteur', $log->payload);
    }

    public function test_la_cle_de_dossier_selflow_est_tracee_comme_sellflow(): void
    {
        $cle = 'cptf_live_' . str_pad((string) $this->dossier->id, 40, 'k');
        $this->dossier->forceFill([
            'selflow_company_id' => 77,
            'selflow_sync_key_hash' => hash('sha256', $cle),
            'selflow_sync_key_chiffree' => Crypt::encryptString($cle),
            'selflow_linked_at' => now(),
        ])->save();
        DB::table('code_journals')->insert([
            'code_journal' => 'VTE', 'intitule' => 'Ventes', 'type' => 'Ventes', 'traitement_analytique' => 'non',
            'user_id' => $this->admin->id, 'company_id' => $this->dossier->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $vente = fn ($cle, $compte, $d, $c, $auCredit = false) => [
            'cle_source' => $cle, 'operation_source' => 'SELFLOW-77-OP1',
            'date_ecriture' => '2026-06-15', 'code_journal' => 'VTE',
            'libelle' => 'Facture', 'reference_document' => 'FA-1',
            'compte_debit' => $auCredit ? null : $compte, 'compte_credit' => $auCredit ? $compte : null,
            'debit' => $d, 'credit' => $c,
        ];

        $this->postJson('/api/external/ecritures/deverser', [
            'atomique' => true,
            'ecritures' => [$vente('SELFLOW-77-1', '411000', 1000, 0), $vente('SELFLOW-77-2', '701000', 0, 1000, true)],
        ], ['X-Company-Key' => $cle])->assertOk();

        $noms = AuditLog::where('model_type', \App\Models\EcritureComptable::class)->get()
            ->map(fn ($log) => $log->payload['acteur']['nom'] ?? null)->unique()->values()->all();
        $this->assertSame(['Application SellFlow'], $noms);
    }
}
