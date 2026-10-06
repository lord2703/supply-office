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
        // Trust the hosting proxy so $request->ip() is the visitor's real IP
        // (login limits are counted per IP). TRUSTED_PROXIES is '*' by default
        // (behind a hosting proxy); set it to the proxy's IP, or to an empty
        // value when the app is reached directly, so visitors can't fake their
        // IP with an X-Forwarded-For header.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '*') ?: null);

        // Redirect HTTP to HTTPS in production (runs after the proxy is trusted).
        $middleware->append(\App\Http\Middleware\ForceHttps::class);

        // Register the role middleware alias
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);

        // Add security headers to every web response.
        // AuthenticateSession signs a user out everywhere else once their
        // password changes (their other sessions hold the old password hash).
        $middleware->web(append: [
            \Illuminate\Session\Middleware\AuthenticateSession::class,
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\LogActivity::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();