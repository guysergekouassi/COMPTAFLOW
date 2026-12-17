<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\InternalNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Messagerie interne : envoi et réception sans rechargement (JSON), et
 * cloisonnement strict par entreprise courante.
 */
class MessagerieCloisonneeTest extends TestCase
{
    use DatabaseTransactions;

    private function entreprise(string $nom, User $admin): Company
    {
        $c = Company::create([
            'company_name' => $nom, 'activity' => 'Test', 'juridique_form' => 'SA',
            'email_adresse' => strtolower($nom) . '@test.ci', 'user_id' => $admin->id, 'account_digits' => 6,
        ]);
        $admin->update(['company_id' => $c->id]);

        return $c;
    }

    public function test_echange_et_cloisonnement(): void
    {
        $this->artisan('migrate');
        $adminA = User::factory()->create(['role' => 'admin']);
        $a = $this->entreprise('ALPHA', $adminA);
        $comptableA = User::factory()->create(['role' => 'comptable', 'company_id' => $a->id]);

        $adminB = User::factory()->create(['role' => 'admin']);
        $b = $this->entreprise('BETA', $adminB);

        // A : envoi puis réception par le collègue.
        $this->actingAs($adminA)->withSession(['current_company_id' => $a->id])
            ->postJson('/notifications/messages', ['receiver_id' => $comptableA->id, 'message' => 'Bonjour'])
            ->assertOk()->assertJsonPath('message.texte', 'Bonjour');

        $poll = $this->actingAs($comptableA)->withSession(['current_company_id' => $a->id])
            ->getJson('/notifications/poll?apres=0')->assertOk();
        $this->assertCount(1, $poll->json('messages'));
        $this->assertSame(1, $poll->json('total'));

        $this->actingAs($comptableA)->withSession(['current_company_id' => $a->id])
            ->getJson('/notifications/conversation/' . $adminA->id)->assertOk()->assertJsonCount(1, 'messages');
        $this->assertSame(0, InternalNotification::nonLues($comptableA->id, $a->id));

        // B ne peut pas écrire à quelqu'un de A, ni lire leur conversation.
        $this->actingAs($adminB)->withSession(['current_company_id' => $b->id])
            ->postJson('/notifications/messages', ['receiver_id' => $comptableA->id, 'message' => 'Intrus'])
            ->assertForbidden();
        $this->actingAs($adminB)->withSession(['current_company_id' => $b->id])
            ->getJson('/notifications/conversation/' . $adminA->id)->assertForbidden();

        // Le même utilisateur, placé sur une autre entreprise qu'on lui a confiée,
        // ne voit plus les messages de A.
        \Illuminate\Support\Facades\DB::table('company_user')->insert(['company_id' => $b->id, 'user_id' => $adminA->id, 'role' => 'admin']);
        $this->actingAs($adminA)->withSession(['current_company_id' => $b->id])
            ->getJson('/notifications/poll?apres=0')->assertOk()->assertJsonCount(0, 'messages');

        $this->actingAs($adminA)->withSession(['current_company_id' => $a->id])
            ->get('/notifications')->assertOk()->assertSee($comptableA->name)->assertDontSee($adminB->email_adresse);
    }
}
