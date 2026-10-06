<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirects plain-HTTP requests to HTTPS when config('app.force_https') is on
 * (production by default). Behind a hosting proxy, TRUSTED_PROXIES must
 * include the proxy so HTTPS requests are recognised as secure.
 */
class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('app.force_https') && !$request->secure() && !$request->is('up')) {
            // 308 keeps the method and body of a form post
            return redirect()->secure($request->getRequestUri(), $request->isMethodSafe() ? 301 : 308);
        }

        return $next($request);
    }
}
