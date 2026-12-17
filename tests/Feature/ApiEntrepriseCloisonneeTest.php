<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiEntrepriseCloisonneeTest extends TestCase
{
    use DatabaseTransactions;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
    }

    private function entreprise(int $proprietaire): Company
    {
        $this->n++;

        return Company::create([
            'company_name' => 'API ' . $this->n . uniqid(), 'activity' => 'Test', 'juridique_form' => 'SARL',
            'email_adresse' => 'api' . $this->n . uniqid() . '@test.ci', 'user_id' => $proprietaire, 'account_digits' => 6,
        ]);
    }

    public function test_x_company_id_dune_autre_entreprise_est_refuse(): void
    {
        $autre = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'admin']);
        $a = $this->entreprise($user->id);
        $b = $this->entreprise($autre->id);
        $user->update(['company_id' => $a->id]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/dashboard', ['X-Company-Id' => $b->id])
            ->assertStatus(403)->assertJson(['code' => 'entreprise_non_autorisee']);
        $this->getJson('/api/v1/dashboard', ['X-Company-Id' => 'abc'])->assertStatus(403);
        $this->getJson('/api/v1/dashboard', ['X-Company-Id' => $a->id])->assertStatus(200);
    }

    public function test_entreprise_rattachee_ou_super_admin_acceptes(): void
    {
        $autre = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'admin']);
        $a = $this->entreprise($user->id);
        $b = $this->entreprise($autre->id);
        $user->update(['company_id' => $a->id]);
        \DB::table('company_user')->insert(['user_id' => $user->id, 'company_id' => $b->id]);
        $this->assertTrue(\App\Http\Middleware\VerifierEntrepriseApi::autorise($user, $b->id));

        $super = User::factory()->create(['company_id' => $a->id, 'role' => 'super_admin']);
        $this->assertTrue(\App\Http\Middleware\VerifierEntrepriseApi::autorise($super, $b->id));
    }
}
