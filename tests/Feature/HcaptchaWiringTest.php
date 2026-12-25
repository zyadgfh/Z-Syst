<?php

namespace Tests\Feature;

use App\Support\Supabase\SupabaseAuthClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Guards the CAPTCHA hand-off to Supabase GoTrue.
 *
 * GoTrue's captcha middleware reads the token from
 * {"gotrue_meta_security": {"captcha_token": "..."}} in the request body. A
 * top-level captcha_token is ignored, so with CAPTCHA protection enabled every
 * login and every recovery request is refused with "no captcha_token found" —
 * the lockout this wiring exists to prevent. The first three tests pin the
 * shape; the last two pin where the widget and the requirement live.
 */
class HcaptchaWiringTest extends TestCase
{
    use RefreshDatabase;

    protected function gotrue(): void
    {
        Config::set('supabase.url', 'https://vendor.example.supabase.co');
        Config::set('supabase.anon_key', 'test-anon-key');
    }

    protected function enableCaptcha(): void
    {
        $this->gotrue();
        Config::set('supabase.captcha.enabled', true);
        Config::set('supabase.captcha.provider', 'hcaptcha');
        Config::set('supabase.captcha.site_key', '8aa8c008-0000-0000-0000-000000000000');
    }

    public function test_password_grant_carries_the_token_in_gotrue_meta_security(): void
    {
        $this->gotrue();
        Http::fake([
            '*/auth/v1/token*' => Http::response([
                'access_token' => 'at',
                'refresh_token' => 'rt',
                'expires_in' => 3600,
                'user' => ['id' => '11111111-1111-1111-1111-111111111111'],
            ], 200),
        ]);

        app(SupabaseAuthClient::class)->signInWithPassword('pharmacy@example.com', 'secret', 'hcaptcha-token');

        Http::assertSent(function ($request) {
            $body = $request->data();

            return str_contains($request->url(), '/auth/v1/token')
                && ($body['gotrue_meta_security']['captcha_token'] ?? null) === 'hcaptcha-token'
                && ! array_key_exists('captcha_token', $body);
        });
    }

    public function test_password_grant_omits_the_meta_security_object_without_a_token(): void
    {
        $this->gotrue();
        Http::fake([
            '*/auth/v1/token*' => Http::response([
                'access_token' => 'at',
                'refresh_token' => 'rt',
                'expires_in' => 3600,
                'user' => ['id' => '11111111-1111-1111-1111-111111111111'],
            ], 200),
        ]);

        app(SupabaseAuthClient::class)->signInWithPassword('pharmacy@example.com', 'secret');

        Http::assertSent(fn ($request) => ! array_key_exists('gotrue_meta_security', $request->data()));
    }

    public function test_recovery_carries_the_token_in_gotrue_meta_security(): void
    {
        $this->gotrue();
        Http::fake(['*/auth/v1/recover' => Http::response([], 200)]);

        app(SupabaseAuthClient::class)->recover('pharmacy@example.com', 'hcaptcha-token');

        Http::assertSent(fn ($request) => str_contains($request->url(), '/auth/v1/recover')
            && ($request->data()['gotrue_meta_security']['captcha_token'] ?? null) === 'hcaptcha-token');
    }

    public function test_forgot_password_requires_a_token_when_captcha_is_on(): void
    {
        $this->enableCaptcha();
        Http::fake(['*/auth/v1/recover' => Http::response([], 200)]);

        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'pharmacy@example.com'])
            ->assertSessionHasErrors('captcha_token');

        Http::assertNothingSent();
    }

    public function test_the_widget_is_rendered_on_both_auth_forms_only_when_captcha_is_on(): void
    {
        $this->get('/login')->assertDontSee('js.hcaptcha.com', false);
        $this->get('/forgot-password')->assertDontSee('js.hcaptcha.com', false);

        $this->enableCaptcha();

        $this->get('/login')
            ->assertSee('js.hcaptcha.com', false)
            ->assertSee('data-sitekey', false);

        $this->get('/forgot-password')
            ->assertSee('js.hcaptcha.com', false)
            ->assertSee('data-sitekey', false);
    }
}
