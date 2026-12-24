<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers for the public landing page at `/`.
 *
 * The values are the ones the marketing site used to ship from vercel.json, so
 * the move into Laravel does not loosen the page. The global SecurityHeaders
 * middleware keeps a wider CSP on purpose (the admin UI has inline scripts and
 * Alpine needs 'unsafe-eval'); this middleware runs after it for this route
 * only and replaces the policy with the strict one the landing page can live
 * with: no inline scripts, no third-party origins.
 */
class LandingSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; "
            ."script-src 'self'; "
            ."style-src 'self' 'unsafe-inline'; "
            ."img-src 'self' data:; "
            ."font-src 'self' data:; "
            ."connect-src 'self'; "
            ."object-src 'none'; "
            ."base-uri 'self'; "
            ."frame-ancestors 'none'; "
            ."form-action 'self'"
        );

        return $response;
    }
}
