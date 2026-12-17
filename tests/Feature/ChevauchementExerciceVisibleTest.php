<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * ANO-CF-10 : deux exercices qui se chevauchent, et rien à l'écran.
 *
 * Le serveur renvoie le bon message, mais l'écran l'écrivait dans le premier
 * « .container-xxl » de la page — la barre de navigation, masquée. Le message
 * s'affiche maintenant dans la fenêtre ouverte.
 */
class ChevauchementExerciceVisibleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_le_serveur_explique_le_chevauchement(): void
    {
        $this->artisan('migrate');
        $admin = User::factory()->create(['role' => 'admin']);
        $dossier = Company::create([
            'company_name' => 'EXO SARL', 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'exo' . uniqid() . '@test.ci', 'user_id' => $admin->id,
        ]);
        $admin->update(['company_id' => $dossier->id]);
        DB::table('exercices_comptables')->insert([
            'company_id' => $dossier->id, 'user_id' => $admin->id, 'is_active' => true, 'cloturer' => false,
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'intitule' => 'EXERCICE 2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($admin)->withSession(['current_company_id' => $dossier->id])
            ->postJson(route('exercice_comptable.store'), ['date_debut' => '2026-07-01', 'date_fin' => '2027-06-30'])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Impossible de créer cet exercice : Les dates chevauchent l\'exercice existant "EXERCICE 2026" (01/01/2026 au 31/12/2026).');
    }

    public function test_l_ecran_affiche_le_message_dans_la_fenetre_ouverte(): void
    {
        $vue = file_get_contents(resource_path('views/exercice_comptable.blade.php'));

        preg_match('/function showAlert\(type, message\) \{(.*?)\n                \}\n/s', $vue, $m);
        $this->assertNotEmpty($m, 'showAlert introuvable.');
        $code = $m[1];

        // Plus de cible « premier .container-xxl » : c'est la barre masquée.
        $this->assertStringNotContainsString("document.querySelector('.container-xxl')", $code);
        $this->assertStringContainsString("document.querySelector('.modal.show .modal-content')", $code);
        $this->assertStringContainsString("document.querySelector('.content-wrapper .container-xxl')", $code);
        // Texte seul : le message du serveur cite l'intitulé d'un exercice.
        $this->assertStringContainsString('createTextNode', $code);
        $this->assertStringNotContainsString('insertAdjacentHTML', $code);

        // La barre de navigation qui piégeait le message est bien masquée.
        $entete = file_get_contents(resource_path('views/components/header.blade.php'));
        $this->assertMatchesRegularExpression('/<nav class="layout-navbar container-xxl[^"]*"[^>]*display: none/', $entete);
    }
}
