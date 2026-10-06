<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Redirects HTTP requests to HTTPS.
class ForceHttps
{
    // Redirects to HTTPS when it is turned on.
    public function handle(Request $request, Closure $next): Response
    {
        if (config('app.force_https') && !$request->secure() && !$request->is('up')) {
            return redirect()->secure($request->getRequestUri(), $request->isMethodSafe() ? 301 : 308);
        }

        return $next($request);
    }
}
