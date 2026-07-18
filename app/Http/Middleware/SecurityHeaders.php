<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds browser security headers to every response.
 *
 * Save as: app/Http/Middleware/SecurityHeaders.php
 *
 * Register in bootstrap/app.php:
 *
 *   ->withMiddleware(function (Middleware $middleware) {
 *       $middleware->alias([
 *           'role' => \App\Http\Middleware\RoleMiddleware::class,
 *       ]);
 *       $middleware->web(append: [
 *           \App\Http\Middleware\SecurityHeaders::class,
 *       ]);
 *   })
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Stop this site from being embedded in iframes (clickjacking)
        $response->headers->set('X-Frame-Options', 'DENY');

        // Stop browsers from guessing content types (MIME sniffing)
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Don't leak internal URLs to external sites
        $response->headers->set('Referrer-Policy', 'same-origin');

        // Disable powerful browser features this app never uses
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Force HTTPS for a year once the site is served over HTTPS.
        // Only enable in production with a working SSL certificate!
        if (app()->environment('production') && $request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}