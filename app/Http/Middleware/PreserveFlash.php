<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Keeps result messages for the next page when a background check runs in between.
class PreserveFlash
{
    // Passes waiting messages on, untouched, for background JSON requests and page refreshes.
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (($request->expectsJson() || $request->hasHeader('X-Live-Refresh')) && $request->hasSession()) {
            $request->session()->reflash();
        }

        return $response;
    }
}
