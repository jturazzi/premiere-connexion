<?php

use App\Http\Middleware\EnsureFirstLoginStepCompleted;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        $middleware->alias([
            'first-login.step' => EnsureFirstLoginStepCompleted::class,
        ]);

        // L'app tourne derrière un reverse proxy (cf. docker-compose.yml) ;
        // sans ça, $request->ip() retourne l'IP du proxy et pas celle du
        // client, ce qui fausse le rate-limiting et les logs ldap-security.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        Integration::handles($exceptions);

        // Sur le flux de première connexion, un dépassement de rate-limit
        // s'affiche comme une erreur de formulaire (et non comme une page
        // d'erreur brute dans une modale Inertia).
        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            $field = match ($request->route()?->getName()) {
                'first-login.identify.submit' => 'samaccountname',
                'first-login.verify.submit' => 'code',
                'first-login.password.submit' => 'password',
                default => null,
            };

            if ($field === null) {
                return null;
            }

            $minutes = max(1, (int) ceil(((int) ($exception->getHeaders()['Retry-After'] ?? 60)) / 60));

            return back()->withErrors([
                $field => "Trop de tentatives. Veuillez réessayer dans {$minutes} minute".($minutes > 1 ? 's' : '').'.',
            ]);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
