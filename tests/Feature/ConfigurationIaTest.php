<?php

namespace Tests\Feature;

use App\Models\AiProviderCredential;
use App\Models\Company;
use App\Models\ExerciceComptable;
use App\Models\IaEntreprise;
use App\Models\IaLog;
use App\Models\User;
use App\Services\IA\AuditIa;
use App\Services\IA\ConfigurationIa;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * IA pilotée par le Super Admin : clés chiffrées, résolution par entreprise,
 * consignes, quota, blocage des routes IA et indicateurs d'audit.
 */
class ConfigurationIaTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $entreprise;
    private Company $autre;
    private AiProviderCredential $modele;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->entreprise = Company::create([
            'company_name' => 'TEST IA', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'ia@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 6,
        ]);
        $this->autre = Company::create([
            'company_name' => 'AUTRE IA', 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => 'autre-ia@test.ci', 'user_id' => $this->admin->id, 'account_digits' => 6,
        ]);
        $this->admin->update(['company_id' => $this->entreprise->id]);
        ExerciceComptable::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        $this->modele = AiProviderCredential::create([
            'provider' => 'Fournisseur Test', 'model' => 'modele-test', 'libelle' => 'IA Maison',
            'api_key' => 'cle-secrete-123', 'prix_entree' => 1000, 'prix_sortie' => 4000, 'is_active' => true,
        ]);
    }

    private function activer(array $attributs = []): void
    {
        IaEntreprise::updateOrCreate(['company_id' => $this->entreprise->id], $attributs + [
            'actif' => true, 'ai_provider_credential_id' => $this->modele->id,
        ]);
    }

    public function test_la_cle_est_chiffree_en_base_et_dechiffree_par_la_resolution(): void
    {
        $brut = DB::table('ai_provider_credentials')->where('id', $this->modele->id)->value('api_key');
        $this->assertNotSame('cle-secrete-123', $brut);
        $this->assertStringNotContainsString('cle-secrete-123', $brut);

        $this->activer();
        $this->assertSame('cle-secrete-123', ConfigurationIa::pourEntreprise($this->entreprise->id)['cle']);
        $this->assertArrayNotHasKey('api_key', $this->modele->fresh()->toArray());
    }

    public function test_une_entreprise_n_a_pas_d_ia_par_defaut_et_la_resolution_est_par_entreprise(): void
    {
        $this->assertFalse(ConfigurationIa::estActive($this->entreprise->id));
        $this->assertNull(ConfigurationIa::pourEntreprise($this->entreprise->id));

        $this->activer();
        $this->assertTrue(ConfigurationIa::estActive($this->entreprise->id));
        $this->assertSame([
            'fournisseur' => 'Fournisseur Test', 'modele' => 'modele-test', 'libelle' => 'IA Maison', 'cle' => 'cle-secrete-123',
        ], array_intersect_key(ConfigurationIa::pourEntreprise($this->entreprise->id), array_flip(['fournisseur', 'modele', 'libelle', 'cle'])));
        // L'autre entreprise reste sans IA.
        $this->assertFalse(ConfigurationIa::estActive($this->autre->id));

        // Modèle rendu indisponible : l'IA est coupée.
        $this->modele->update(['is_active' => false]);
        $this->assertFalse(ConfigurationIa::estActive($this->entreprise->id));
    }

    public function test_les_consignes_empilent_defaut_globales_et_entreprise(): void
    {
        $this->activer(['instructions' => 'Carburant en 6042.']);
        \App\Models\AiScanSetting::courant()->fill(['instructions_globales' => 'Frais bancaires en 631.'])->save();

        $scan = ConfigurationIa::instructions($this->entreprise->id, 'scan_lot');
        $this->assertStringContainsString('CONSIGNES RELATIVES AUX DONNÉES', $scan);
        $this->assertLessThan(strpos($scan, 'Frais bancaires en 631.'), strpos($scan, 'CONSIGNES RELATIVES AUX DONNÉES'));
        $this->assertLessThan(strpos($scan, 'Carburant en 6042.'), strpos($scan, 'Frais bancaires en 631.'));

        $chat = ConfigurationIa::instructions($this->entreprise->id, 'chat');
        $this->assertStringContainsString('RÈGLES DE RÉPONSE', $chat);
        $this->assertStringContainsString('Carburant en 6042.', $chat);
        $this->assertStringNotContainsString('Carburant en 6042.', ConfigurationIa::instructions($this->autre->id, 'chat'));
    }

    public function test_le_quota_mensuel_et_le_cout_calcule(): void
    {
        $this->activer(['quota_type' => 'scans', 'quota_mensuel' => 2]);
        $this->assertSame(2.0, ConfigurationIa::quotaRestant($this->entreprise->id)['restant']);

        ConfigurationIa::consigner($this->entreprise->id, $this->admin->id, 'scan', ['succes' => true, 'tokens_entree' => 1000, 'tokens_sortie' => 500]);
        // 1000 × 1000/1e6 + 500 × 4000/1e6 = 1 + 2 = 3 FCFA
        $this->assertSame(3.0, (float) IaLog::find(ConfigurationIa::dernierIdConsigne())->cout);
        ConfigurationIa::consigner($this->entreprise->id, $this->admin->id, 'chat', ['succes' => true]);
        ConfigurationIa::consigner($this->entreprise->id, $this->admin->id, 'scan', ['succes' => false, 'erreur' => 'illisible']);
        // Seuls les scans réussis comptent.
        $this->assertSame(1.0, ConfigurationIa::quotaRestant($this->entreprise->id)['restant']);
        $this->assertFalse(ConfigurationIa::quotaAtteint($this->entreprise->id));

        ConfigurationIa::consigner($this->entreprise->id, $this->admin->id, 'scan_lot', ['succes' => true]);
        $this->assertTrue(ConfigurationIa::quotaAtteint($this->entreprise->id));

        // Les appels POST sont alors refusés (429), les pages restent visibles.
        $this->actingAs($this->admin)->withSession(['current_company_id' => $this->entreprise->id])
            ->postJson(route('admin.ia.chat.send'), ['message' => 'Bonjour', 'agent' => 'superviseur'])
            ->assertStatus(429)->assertJson(['error_type' => 'ia_quota']);
    }

    public function test_le_middleware_bloque_les_routes_ia_sans_abonnement(): void
    {
        $session = ['current_company_id' => $this->entreprise->id];

        $this->actingAs($this->admin)->withSession($session)->get(route('excel_ia.index'))
            ->assertStatus(403)->assertSee('Abonnement supérieur requis');
        $this->actingAs($this->admin)->withSession($session)->get(route('ecriture.bulk-scan'))->assertStatus(403);
        $this->actingAs($this->admin)->withSession($session)->postJson(route('ia.traiter'))
            ->assertStatus(403)->assertJson(['error_type' => 'ia_inactive']);

        $this->activer();
        $this->actingAs($this->admin)->withSession($session)->get(route('admin.ia.chat'))->assertOk();
        $this->actingAs($this->admin)->withSession($session)->get(route('excel_ia.index'))
            ->assertOk()->assertSee('Modèle : IA Maison')->assertDontSee('Vertex AI Pro');
    }

    public function test_les_corrections_sont_limitees_a_l_entreprise_courante(): void
    {
        $this->activer();
        ConfigurationIa::consigner($this->autre->id, null, 'scan', ['succes' => true, 'lignes_proposees' => 3]);
        $idAutre = ConfigurationIa::dernierIdConsigne();

        $this->actingAs($this->admin)->withSession(['current_company_id' => $this->entreprise->id])
            ->postJson(route('ia.usage.corrections', $idAutre), ['lignes_corrigees' => 1])->assertNotFound();
        $this->assertNull(IaLog::find($idAutre)->lignes_corrigees);
    }

    public function test_les_indicateurs_d_audit(): void
    {
        $this->activer(['quota_type' => 'montant', 'quota_mensuel' => 1000]);
        $mesures = [
            ['scan', true, 4000, 10, 4, 1],
            ['scan', true, 2000, 20, 2, 0],
            ['scan_lot', false, 6000, 0, 0, null],
            ['chat', true, 1000, 5, 0, null],
        ];
        foreach ($mesures as [$usage, $ok, $duree, $cout, $proposees, $corrigees]) {
            ConfigurationIa::consigner($this->entreprise->id, $this->admin->id, $usage, [
                'succes' => $ok, 'duree_ms' => $duree, 'cout' => $cout, 'lignes_proposees' => $proposees, 'lignes_corrigees' => $corrigees,
            ]);
        }
        // Une autre entreprise n'entre jamais dans les indicateurs.
        ConfigurationIa::consigner($this->autre->id, null, 'scan', ['succes' => false, 'cout' => 999]);

        $ia = AuditIa::indicateurs($this->entreprise->id, Carbon::now()->startOfMonth(), Carbon::now());
        $this->assertSame(3, $ia['nombre_scans']);
        $this->assertSame(1, $ia['nombre_chats']);
        $this->assertSame(35.0, $ia['cout_total']);
        $this->assertSame(10.0, $ia['cout_par_scan']);
        $this->assertSame(4000, $ia['temps_moyen_scan_ms']);
        $this->assertSame(75.0, $ia['taux_reussite']);
        $this->assertSame(25.0, $ia['taux_echec']);
        // 6 lignes proposées, 1 corrigée → 83,3 %
        $this->assertSame(83.3, $ia['taux_precision']);
        $this->assertSame(965.0, $ia['quota']['restant']);
        $this->assertCount(1, $ia['par_mois']);
        $this->assertSame(4, $ia['par_mois'][0]['appels']);
        $this->assertSame(4, $ia['par_utilisateur'][0]['appels']);
        $this->assertSame(2, collect($ia['par_usage'])->firstWhere('usage', 'scan')['appels']);

        $html = view('gouvernance.controle._ia', ['ia' => $ia])->render();
        $this->assertStringContainsString('Taux de précision', $html);
        $this->assertStringContainsString('83,3 %', $html);
    }

    public function test_le_super_admin_gere_modeles_entreprises_et_consignes(): void
    {
        $super = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($super)->get(route('superadmin.ia.index'))->assertOk()->assertSee('Entreprises liées à l');

        $this->actingAs($super)->post(route('superadmin.ai-credentials.store'), [
            'provider' => 'Autre', 'model' => 'modele-b', 'libelle' => 'IA B', 'api_key' => 'cle-b', 'is_active' => 1,
        ])->assertRedirect();
        $b = AiProviderCredential::where('model', 'modele-b')->firstOrFail();

        // Modification sans clé : la clé est conservée.
        $this->actingAs($super)->put(route('superadmin.ai-credentials.update', $b), [
            'provider' => 'Autre', 'model' => 'modele-b', 'libelle' => 'IA B2', 'api_key' => '', 'is_active' => 1,
        ])->assertRedirect();
        $this->assertSame('cle-b', $b->fresh()->api_key);
        $this->assertSame('IA B2', $b->fresh()->libelle);

        $this->actingAs($super)->post(route('superadmin.ia.entreprises.save', $this->entreprise->id), [
            'actif' => 1, 'ai_provider_credential_id' => $b->id, 'quota_type' => 'tokens', 'quota_mensuel' => 50000, 'instructions' => 'Règle maison',
        ])->assertRedirect();
        $this->assertSame('IA B2', ConfigurationIa::pourEntreprise($this->entreprise->id)['libelle']);

        $this->actingAs($super)->post(route('superadmin.ia.consignes.save'), ['instructions_globales' => 'Règle globale'])->assertRedirect();
        $this->assertStringContainsString('Règle globale', ConfigurationIa::instructions($this->entreprise->id, 'scan'));

        // Un administrateur d'entreprise n'a pas accès.
        $this->actingAs($this->admin)->get(route('superadmin.ia.index'))->assertForbidden();
    }
}
