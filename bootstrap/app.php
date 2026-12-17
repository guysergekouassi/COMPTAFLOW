<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// Serveur mis à jour par `git pull` sans `php artisan optimize:clear` : les
// caches de routes et de configuration de la version précédente sont écartés
// (sinon : « Route [...] not defined » sur toute page d'une comptabilité).
$cachesEcartes = \App\Support\CachesPerimes::ecarter(dirname(__DIR__));

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Mode maintenance (Super Admin › Erreurs & maintenance, ou php artisan
        // down) : la page de connexion et l'interrupteur restent accessibles,
        // pour qu'un super admin qui a perdu son lien de contournement puisse
        // toujours remettre le site en ligne (ces pages exigent d'être super admin).
        $middleware->preventRequestsDuringMaintenance(except: [
            'login', 'logout', 'superadmin/erreurs', 'superadmin/erreurs/*', 'superadmin/maintenance/*',
        ]);
        // Le cookie de contournement de la maintenance est lu avant le
        // déchiffrement des cookies : il doit partir en clair.
        $middleware->encryptCookies(except: ['laravel_maintenance']);

        $middleware->alias([
            'check.blocked'     => \App\Http\Middleware\CheckBlockedStatus::class,
            'company.session'   => \App\Http\Middleware\CompanySession::class,
            'exercice.context'  => \App\Http\Middleware\ExerciceContextMiddleware::class,
            'verify.hub.token'  => \App\Http\Middleware\VerifyHubToken::class,
            'cle.entreprise'    => \App\Http\Middleware\VerifieCleEntreprise::class,
            'integration.auth'  => \App\Http\Middleware\VerifieApplicationOuCleEntreprise::class,
            // Contrôle d'accès : rôle ADMIN/SUPER ADMIN, et habilitations fines.
            'admin'             => \App\Http\Middleware\EnsureIsAdmin::class,
            'superadmin'        => \App\Http\Middleware\EnsureIsSuperAdmin::class,
            'permission'        => \App\Http\Middleware\CheckPermission::class,
            // IA activée pour l'entreprise par le Super Admin (sinon page d'abonnement).
            'ia.active'         => \App\Http\Middleware\EnsureIaActive::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\CheckBlockedStatus::class,
            // Abonnement échu : dossier (ou cabinet et tous ses dossiers) coupé.
            \App\Http\Middleware\VerifierAbonnement::class,
            \App\Http\Middleware\EnforcePageVisibility::class,
            \App\Http\Middleware\BoutonRetourCga::class,
            // Temps d'exécution agrégés par jour (Super Admin › Activité & performance).
            \App\Http\Middleware\MesurerPerformance::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Chaque erreur serveur : journal du Super Admin (Pilotage › Erreurs &
        // maintenance) et courriel à l'équipe (config/alertes.php). Les 404,
        // 403, 419, validations et connexions requises sont ignorées. Le
        // signalement ne lève jamais d'exception ; la journalisation habituelle
        // (storage/logs) continue.
        $exceptions->report(function (\Throwable $exception) {
            \App\Services\Erreurs\SignalementErreurs::signaler($exception);
        });

        $exceptions->render(function (\Throwable $exception, \Illuminate\Http\Request $request) {
            // Jeton expiré lors d'un appel AJAX : un message clair, en français,
            // que la couche « connexion instable » affiche et sait traiter.
            $jetonExpire = $exception instanceof \Illuminate\Session\TokenMismatchException
                || ($exception instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface
                    && $exception->getStatusCode() === 419);
            if ($jetonExpire && $request->expectsJson()) {
                return response()->json([
                    'message' => 'Votre session a expiré. Rechargez la page puis recommencez.',
                    'code' => 'session_expiree',
                ], 419);
            }

            if (config('app.debug')) {
                return null;
            }

            if ($exception instanceof \Illuminate\Auth\AuthenticationException
                || $exception instanceof \Illuminate\Validation\ValidationException
                || $exception instanceof \Illuminate\Database\Eloquent\ModelNotFoundException
                || $exception instanceof \Illuminate\Auth\Access\AuthorizationException) {
                return null;
            }

            if ($exception instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface
                && ($exception->getStatusCode() < 500 || $exception->getStatusCode() === 503)) {
                // 503 : mode maintenance (php artisan down) → errors/503, pas la page 500.
                return null;
            }

            // Erreur serveur levée par abort(500…) : Laravel ne la « rapporte »
            // pas, on la signale ici pour qu'elle arrive aussi au journal.
            if ($exception instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                \App\Services\Erreurs\SignalementErreurs::signaler($exception, $request);
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Le service est momentanément indisponible. Veuillez réessayer plus tard ou contacter le support DC-KNOWING.'], 500);
            }

            return response()->view('errors.500', [
                'reference' => \App\Support\Erreurs\ErreurServeur::reference($exception),
            ], 500);
        });
    })->create();

if ($cachesEcartes) {
    $app->booted(function () use ($cachesEcartes) {
        try {
            \Illuminate\Support\Facades\Log::warning('Cache plus ancien que le code écarté (php artisan optimize à relancer après la mise à jour).', $cachesEcartes);
        } catch (\Throwable $e) {
        }
    });
}

return $app;
