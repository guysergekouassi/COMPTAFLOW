<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Animation de fin d'année (components/noel) : présente du 1er au 31 décembre
 * (heure d'Abidjan), absente dès le 1er janvier, jamais pour un visiteur.
 */
class AnimationSaisonniereTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function rendu(): string
    {
        return view('components.noel')->render();
    }

    public function test_active_en_decembre(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (['2026-12-01 00:00:00', '2026-12-15 12:00:00', '2026-12-31 23:59:00'] as $date) {
            Carbon::setTestNow(Carbon::parse($date, 'Africa/Abidjan'));
            $html = $this->rendu();
            $this->assertStringContainsString('saison-bandeau', $html, $date);
            $this->assertStringContainsString('DC-KNOWING', $html);
            $this->assertStringContainsString('prefers-reduced-motion', $html);
            $this->assertStringContainsString('sessionStorage', $html);
        }
    }

    public function test_absente_hors_decembre(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (['2027-01-01 00:00:00', '2027-01-15 10:00:00', '2026-11-30 23:59:00'] as $date) {
            Carbon::setTestNow(Carbon::parse($date, 'Africa/Abidjan'));
            $this->assertSame('', trim($this->rendu()), $date);
        }
    }

    public function test_absente_pour_un_visiteur_et_incluse_une_fois_dans_le_gabarit(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 10:00:00', 'Africa/Abidjan'));
        $this->assertSame('', trim($this->rendu()));

        $head = file_get_contents(resource_path('views/components/head.blade.php'));
        $this->assertSame(1, substr_count($head, "@include('components.noel')"));
        $this->assertStringNotContainsString('components.noel', file_get_contents(resource_path('views/components/footer.blade.php')));
    }
}
