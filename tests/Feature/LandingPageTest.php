<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The public landing page at `/`.
 *
 * It used to be a separate Vite build deployed to Vercel; it now renders from
 * Blade so the marketing copy is in the server response (crawlers, no-JS
 * visitors) and the strict vercel.json headers travel with the route.
 */
class LandingPageTest extends TestCase
{
    public function test_landing_page_returns_ok_with_the_marketing_copy(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Z-Syst — إيقاع واحد لإدارة صيدليتك', false);
        $response->assertSee('كل ما يحتاجه فريقك، في إيقاع واحد.', false);
        $response->assertSee('أسئلة قبل البداية', false);
        $response->assertSee('landing/style.css', false);
    }

    public function test_landing_page_ships_the_strict_security_headers(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);
        $this->assertStringNotContainsString('unsafe-inline', explode(';', $csp)[1] ?? '');
    }
}
