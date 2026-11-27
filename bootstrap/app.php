<?php

use App\Http\Middleware\EnsureAdminAuthenticated;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Enregistrement de l'alias du middleware d'authentification admin
        $middleware->alias([
            'admin.auth' => EnsureAdminAuthenticated::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Backend Spring Boot injoignable (arrêté, timeout réseau)
        $exceptions->render(function (ConnectionException $e, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            $message = 'Le serveur MaliTrans est injoignable. Réessayez dans un instant.';

            return $request->isMethod('GET') && ! $request->routeIs('admin.login')
                ? response()->view('admin.erreur-api', ['message' => $message], 503)
                : back()->withErrors(['api' => $message])->withInput($request->except('password', 'motDePasse'));
        });
    })->create();
