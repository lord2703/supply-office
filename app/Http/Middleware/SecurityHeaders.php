<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds browser security headers to every response
 * (registered for the web group in bootstrap/app.php).
 */
class SecurityHeaders
{
    /**
     * Where pages may load resources from: this site, plus the CDNs the
     * views use (Font Awesome on cdnjs, Google Fonts, Chart.js on jsDelivr).
     * 'unsafe-inline' is needed because the views use inline <script>,
     * onclick= handlers and style= attributes.
     */
    private const CONTENT_SECURITY_POLICY = [
        "default-src 'self'",
        "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net",
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com",
        "font-src 'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com",
        "img-src 'self' data:",
        "connect-src 'self'",
        "object-src 'none'",
        "base-uri 'self'",
        "form-action 'self'",
        "frame-ancestors 'none'",
    ];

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
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');

        // Keep other sites' windows from holding a reference to this one
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        // Don't advertise the PHP version
        $response->headers->remove('X-Powered-By');
        if (function_exists('header_remove')) {
            header_remove('X-Powered-By');
        }

        // Content-Security-Policy for HTML pages (PDFs and downloads keep the
        // browser's own viewer working)
        if (str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            $response->headers->set('Content-Security-Policy', implode('; ', self::CONTENT_SECURITY_POLICY));
        }

        // Force HTTPS for a year once the site is served over HTTPS.
        // Only enable in production with a working SSL certificate!
        if (app()->environment('production') && $request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
