<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Trusts the hosting proxy set in TRUSTED_PROXIES.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '*') ?: null);

        // Redirects HTTP to HTTPS.
        $middleware->append(\App\Http\Middleware\ForceHttps::class);

        // Role check used as role:admin or role:ccis.
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);

        // Signs out other sessions after a password change, keeps result messages
        // for the next page, adds the security headers and records actions in the
        // activity log.
        $middleware->web(append: [
            \Illuminate\Session\Middleware\AuthenticateSession::class,
            \App\Http\Middleware\PreserveFlash::class,
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\LogActivity::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
    })->create();