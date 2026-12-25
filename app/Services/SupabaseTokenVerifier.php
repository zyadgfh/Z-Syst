<?php

namespace App\Services;

/**
 * Verifies a Supabase GoTrue access token.
 *
 * HS256 only: the project's JWT secret path. A token signed with another
 * algorithm is rejected rather than falling back to an unverified decode, and
 * the service-role key must never be used as this secret.
 *
 * Extracted from the VerifySupabaseJwt middleware so the browser session
 * bridge (App\Http\Controllers\Auth\SupabaseSessionController) verifies a
 * Google-issued token with exactly the same rules as the API guard, instead of
 * carrying a second, weaker copy.
 */
class SupabaseTokenVerifier
{
    /**
     * @return array<string, mixed>|null verified claims, or null
     */
    public function verify(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;
        $header = $this->decodeJson($encodedHeader);
        $claims = $this->decodeJson($encodedPayload);
        $signature = $this->base64UrlDecode($encodedSignature);
        $secret = (string) config('supabase.jwt.secret');

        if (! $header || ! $claims || $signature === null || $secret === '') {
            return null;
        }

        if (($header['alg'] ?? null) !== 'HS256' || ($header['typ'] ?? 'JWT') !== 'JWT') {
            return null;
        }

        $expected = hash_hmac('sha256', $encodedHeader.'.'.$encodedPayload, $secret, true);
        if (! hash_equals($expected, $signature)) {
            return null;
        }

        $now = time();
        $leeway = max(0, (int) config('supabase.jwt.leeway', 10));
        $issuer = config('supabase.jwt.issuer');
        $audience = config('supabase.jwt.audience');

        if ($issuer && ($claims['iss'] ?? null) !== $issuer) {
            return null;
        }

        $tokenAudiences = $claims['aud'] ?? null;
        $tokenAudiences = is_array($tokenAudiences) ? $tokenAudiences : [$tokenAudiences];
        if ($audience && ! in_array($audience, $tokenAudiences, true)) {
            return null;
        }

        if (! isset($claims['exp']) || ! is_numeric($claims['exp']) || (int) $claims['exp'] < $now - $leeway) {
            return null;
        }

        if (isset($claims['nbf']) && (! is_numeric($claims['nbf']) || (int) $claims['nbf'] > $now + $leeway)) {
            return null;
        }

        if (isset($claims['iat']) && (! is_numeric($claims['iat']) || (int) $claims['iat'] > $now + $leeway)) {
            return null;
        }

        return $claims;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeJson(string $value): ?array
    {
        $decoded = $this->base64UrlDecode($value);
        if ($decoded === null) {
            return null;
        }

        $json = json_decode($decoded, true);

        return is_array($json) ? $json : null;
    }

    private function base64UrlDecode(string $value): ?string
    {
        $value = strtr($value, '-_', '+/');
        $padding = strlen($value) % 4;
        if ($padding > 0) {
            $value .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode($value, true);

        return $decoded === false ? null : $decoded;
    }
}
