<?php

namespace Tests\Feature\Securite;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Failles trouvées par le parcours : redirection ouverte, IA de l'API sans
 * abonnement, immobilisations de l'API en erreur, imports d'un autre dossier
 * répondant 500.
 */
class AttaquesDiversesTest extends TestCase
{
    use DatabaseTransactions;
    use DeuxSocietes;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDeuxSocietes();
    }

    public function test_pas_de_redirection_vers_un_autre_site(): void
    {
        $racine = rtrim(url('/'), '/');
        foreach ([$racine . '.pirate.com/vol', $racine . '@pirate.com/', 'https://pirate.com/' . $racine] as $piege) {
            $r = $this->enSociete($this->adminA, self::A)->from('/settings')
                ->post('/parametres/identification-fiscale', ['retour' => $piege]);
            $r->assertRedirect();
            $this->assertStringStartsWith($racine . '/', $r->headers->get('Location'), "Redirigé vers $piege");
            $this->assertStringNotContainsString('pirate', $r->headers->get('Location'));
        }

        // Retour sur le site : accepté.
        $this->enSociete($this->adminA, self::A)->post('/parametres/identification-fiscale', ['retour' => $racine . '/reporting/liasse'])
            ->assertRedirect($racine . '/reporting/liasse');
    }

    public function test_le_scan_ia_de_l_api_exige_l_ia_activee(): void
    {
        Sanctum::actingAs($this->adminA);
        $facture = UploadedFile::fake()->image('facture.jpg');

        $this->postJson('/api/v1/scan/upload', ['facture' => $facture])->assertForbidden()->assertJson(['error_type' => 'ia_inactive']);
        $this->postJson('/api/v1/scan', ['facture' => $facture])->assertForbidden()->assertJson(['error_type' => 'ia_inactive']);
        Http::assertNothingSent();
    }

    public function test_un_fichier_refuse_au_scan_est_une_erreur_de_saisie_pas_une_panne(): void
    {
        // IA activée pour A (clé factice : aucun appel ne part, Http::fake).
        $cle = \App\Models\AiProviderCredential::create(['provider' => 'gemini', 'model' => 'gemini-test', 'api_key' => 'cle-factice', 'is_active' => 1]);
        \Illuminate\Support\Facades\DB::table('ia_entreprises')->insert(['company_id' => self::A, 'actif' => 1, 'ai_provider_credential_id' => $cle->id,
            'created_at' => now(), 'updated_at' => now()]);
        Sanctum::actingAs($this->adminA);

        $this->postJson('/api/v1/scan/upload', ['facture' => UploadedFile::fake()->create('virus.php', 1, 'application/x-php')])
            ->assertStatus(422)->assertJsonValidationErrors('facture');
        $this->postJson('/api/v1/scan/upload', ['facture' => UploadedFile::fake()->create('page.svg', 1, 'image/svg+xml')])
            ->assertStatus(422);
        Http::assertNothingSent();
    }

    public function test_immobilisations_de_l_api_lisibles_et_cloisonnees(): void
    {
        Sanctum::actingAs($this->adminA);

        $liste = $this->getJson('/api/v1/immobilisations')->assertOk();
        $this->assertStringNotContainsString(self::MARQUE_B, $liste->getContent());
        $this->getJson('/api/v1/immobilisations/' . self::A)->assertOk()->assertJsonPath('id', self::A);
        $this->getJson('/api/v1/immobilisations/' . self::B)->assertNotFound();
        $this->withHeaders(['X-Company-Id' => (string) self::B])->getJson('/api/v1/immobilisations')->assertForbidden();
    }

    public function test_les_lignes_d_un_import_d_un_autre_dossier_repondent_404(): void
    {
        $avant = $this->empreinteDeB();
        $a = $this->enSociete($this->adminA, self::A);
        $a->postJson('/admin/import/update-row/' . self::B . '/0', ['values' => ['x']])->assertNotFound();
        $a->deleteJson('/admin/import/delete-row/' . self::B . '/0')->assertNotFound();
        $a->postJson('/admin/import/add-row/' . self::B, ['values' => ['x']])->assertNotFound();
        $a->postJson('/admin/import/delete-rows/' . self::B, ['indices' => [0]])->assertNotFound();
        $a->postJson('/admin/import/delete-errors/' . self::B)->assertNotFound();
        $this->assertSame($avant, $this->empreinteDeB());
    }
}
