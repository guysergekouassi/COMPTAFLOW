<?php

namespace Tests\Feature;

use App\Http\Controllers\GuideController;
use App\Models\User;
use App\Support\GuideManuel;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Guide d'utilisation : page publique et connectée, PDF commité téléchargeable,
 * anciennes adresses redirigées.
 */
class GuideTelechargementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guide_accessible_sans_connexion(): void
    {
        $this->artisan('migrate');

        $this->get('/guide')
            ->assertOk()
            ->assertSee('Télécharger en PDF')
            ->assertSee(route('guide.telecharger'), false)
            ->assertSee('Se connecter')
            ->assertSee('Remplir la liasse fiscale')
            ->assertSee('Choisir le nombre de caractères')
            ->assertSee('Valider &amp; enregistrer', false);
    }

    public function test_guide_accessible_connecte(): void
    {
        $this->artisan('migrate');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/guide')
            ->assertOk()
            ->assertSee("Retour à l'application", false)
            ->assertSee('Mot de passe oublié');
    }

    public function test_tous_les_chapitres_et_captures_existent(): void
    {
        $this->artisan('migrate');
        $html = $this->get('/guide')->assertOk()->getContent();

        foreach (array_keys(GuideController::chapitres()) as $ancre) {
            $this->assertStringContainsString('id="' . $ancre . '"', $html, "Chapitre $ancre absent");
        }
        preg_match_all('#assets/guide/images/([a-z0-9-]+\.webp)#', $html, $m);
        $this->assertNotEmpty($m[1]);
        foreach (array_unique($m[1]) as $image) {
            $this->assertFileExists(public_path('assets/guide/images/' . $image));
        }
    }

    public function test_le_guide_suit_le_plan_du_manuel(): void
    {
        $parties = array_column(GuideManuel::contenu()['parties'], 'titre');

        $this->assertCount(13, $parties);
        $this->assertSame("La première chose à faire : l'exercice comptable", $parties[2]);
        $this->assertSame('Configurer le dossier', $parties[3]);
        $this->assertSame('Importer ses données', $parties[4]);
        $this->assertSame('Passer les écritures', $parties[5]);
        $this->assertSame('4.3', GuideController::chapitres()['choisir-le-nombre-de-caracteres'][0]);
    }

    /** Chaque import de l'application a son chapitre, jusqu'à la validation et l'annulation. */
    public function test_tous_les_imports_ont_leur_chapitre(): void
    {
        $chapitres = GuideController::chapitres();

        foreach ([
            'importer-le-plan-comptable', 'importer-les-tiers', 'importer-les-codes-journaux',
            'importer-le-plan-analytique-facultatif', 'importer-les-ecritures', 'importer-les-soldes-de-depart',
            'importer-un-releve-bancaire', 'reprendre-ou-abandonner-un-import-en-route',
            'annuler-un-import-deja-valide', 'les-messages-d-erreur-d-un-import-et-quoi-faire',
        ] as $ancre) {
            $this->assertArrayHasKey($ancre, $chapitres);
            $this->assertStringStartsWith('5.', $chapitres[$ancre][0]);
        }
    }

    public function test_les_textes_du_guide_sont_echappes_et_mis_en_forme(): void
    {
        $this->assertSame(
            '<b>Gras</b> et <span class="btn-ui">Valider &amp; enregistrer</span> &lt;script&gt;',
            GuideManuel::texte('**Gras** et [[Valider & enregistrer]] <script>')
        );
    }

    /** Le guide des utilisateurs ne parle jamais du super admin : cela concerne le support. */
    public function test_le_guide_ne_montre_rien_du_super_admin(): void
    {
        $this->artisan('migrate');
        $motif = '/super[\s_-]*admin/i';

        $this->assertDoesNotMatchRegularExpression($motif, $this->get('/guide')->assertOk()->getContent());

        foreach (['admin', 'comptable'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertDoesNotMatchRegularExpression($motif, $this->actingAs($user)->get('/guide')->assertOk()->getContent(), $role);
            $this->assertNotSame(200, $this->actingAs($user)->get('/guide/superadmin')->getStatusCode(), $role);
        }
    }

    public function test_pdf_commite_present(): void
    {
        $chemin = public_path(GuideController::FICHIER_PDF);
        $this->assertFileExists($chemin);
        $this->assertStringStartsWith('%PDF', file_get_contents($chemin, false, null, 0, 5));
    }

    public function test_telechargement_pdf_en_piece_jointe(): void
    {
        $this->artisan('migrate');

        $r = $this->get('/guide/telecharger');
        $r->assertOk();
        $this->assertSame('application/pdf', $r->headers->get('Content-Type'));
        $disposition = $r->headers->get('Content-Disposition');
        $this->assertStringStartsWith('attachment', $disposition);
        $this->assertStringContainsString('Guide-ComptaFlow.pdf', $disposition);
        $this->assertSame(
            filesize(public_path(GuideController::FICHIER_PDF)),
            filesize($r->baseResponse->getFile()->getPathname())
        );
    }

    public function test_anciennes_adresses_redirigees(): void
    {
        $this->artisan('migrate');

        $this->get('/guide/admin')->assertRedirect('/guide')->assertStatus(301);
        $this->get('/guide/comptable')->assertRedirect('/guide');
        $this->get('/guide/admin/word')->assertRedirect('/guide');
        $this->get('/guide/admin/pdf')->assertRedirect('/guide/telecharger');
    }

    public function test_liens_vers_le_guide_sur_la_connexion_et_l_accueil(): void
    {
        $this->artisan('migrate');

        $this->get('/login')->assertOk()->assertSee(route('guide.index'), false);
        $this->get(route('landing.index'))->assertOk()->assertSee(route('guide.index'), false);
    }
}
