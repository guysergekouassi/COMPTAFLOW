<?php

namespace Tests\Unit;

use App\Support\CachesPerimes;
use PHPUnit\Framework\TestCase;

/**
 * Mise à jour par `git pull` sans `php artisan optimize:clear` : le cache de
 * routes de la version précédente ne connaît pas les nouvelles routes (la
 * barre latérale d'une comptabilité tombait en 500 « Route [admin.controle]
 * not defined »). Il est écarté dès qu'un fichier de routes est plus récent.
 */
class CachesPerimesTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        parent::setUp();
        $this->base = sys_get_temp_dir() . '/caches_perimes_' . bin2hex(random_bytes(4));
        foreach (['routes', 'config', 'bootstrap/cache'] as $dossier) {
            mkdir($this->base . '/' . $dossier, 0777, true);
        }
        file_put_contents($this->base . '/routes/web.php', '<?php');
        file_put_contents($this->base . '/config/app.php', '<?php return [];');
        foreach (['APP_ROUTES_CACHE', 'APP_CONFIG_CACHE'] as $v) {
            unset($_SERVER[$v], $_ENV[$v]);
            putenv($v);
        }
    }

    protected function tearDown(): void
    {
        foreach (['routes/web.php', 'config/app.php', 'bootstrap/cache/routes-v7.php', 'bootstrap/cache/config.php'] as $f) {
            @unlink($this->base . '/' . $f);
        }
        foreach (['routes', 'config', 'bootstrap/cache', 'bootstrap', ''] as $d) {
            @rmdir($this->base . '/' . $d);
        }
        parent::tearDown();
    }

    private function cache(string $fichier, int $age): string
    {
        $chemin = $this->base . '/bootstrap/cache/' . $fichier;
        file_put_contents($chemin, '<?php return [];');
        touch($chemin, time() + $age);

        return $chemin;
    }

    public function test_cache_de_routes_plus_ancien_que_les_routes_supprime(): void
    {
        $routes = $this->cache('routes-v7.php', -3600);

        $this->assertSame(['routes' => 'supprimé'], CachesPerimes::ecarter($this->base));
        $this->assertFileDoesNotExist($routes);
    }

    public function test_cache_de_configuration_plus_ancien_supprime(): void
    {
        $config = $this->cache('config.php', -3600);

        $this->assertSame(['configuration' => 'supprimé'], CachesPerimes::ecarter($this->base));
        $this->assertFileDoesNotExist($config);
    }

    public function test_cache_regenere_apres_la_mise_a_jour_conserve(): void
    {
        $routes = $this->cache('routes-v7.php', 3600);
        $config = $this->cache('config.php', 3600);

        $this->assertSame([], CachesPerimes::ecarter($this->base));
        $this->assertFileExists($routes);
        $this->assertFileExists($config);
    }

    public function test_chemin_de_cache_personnalise_non_touche(): void
    {
        $routes = $this->cache('routes-v7.php', -3600);
        $_SERVER['APP_ROUTES_CACHE'] = $this->base . '/ailleurs.php';

        try {
            $this->assertSame([], CachesPerimes::ecarter($this->base));
            $this->assertFileExists($routes);
        } finally {
            unset($_SERVER['APP_ROUTES_CACHE']);
        }
    }

    public function test_sans_cache_rien_a_faire(): void
    {
        $this->assertSame([], CachesPerimes::ecarter($this->base));
    }
}
