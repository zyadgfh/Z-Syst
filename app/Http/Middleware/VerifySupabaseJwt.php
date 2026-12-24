<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\SupabaseTokenVerifier;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\AuthManager;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticate API requests with a Supabase access token.
 *
 * This intentionally supports Supabase's HS256 JWT secret path only. Tokens
 * signed with another algorithm are rejected rather than falling back to an
 * unverified decode. The service-role key must never be used as this secret.
 */
class VerifySupabaseJwt
{
    public function __construct(
        private readonly AuthManager $auth,
        private readonly SupabaseTokenVerifier $verifier
    ) {
    }

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // First-party flows (actingAs in tests, sanctum tokens issued by the
        // app itself) are already authenticated — the JWT path is for
        // Supabase GoTrue-issued tokens only.
        if ($this->auth->guard('sanctum')->check()) {
            return $next($request);
        }

        $token = $this->bearerToken($request);
        $claims = $token ? $this->verifier->verify($token) : null;

        if (! $claims) {
            throw new AuthenticationException('Invalid or missing Supabase access token.');
        }

        $subject = $claims['sub'] ?? null;
        if (! is_string($subject) || $subject === '') {
            throw new AuthenticationException('Supabase token has no subject.');
        }

        $user = User::query()->find($subject);
        if (! $user || ($user->status ?? 'active') !== 'active') {
            throw new AuthenticationException('Supabase user is not provisioned or is inactive.');
        }

        // Keep Laravel's request and API guard in sync for controllers and
        // downstream tenant/RLS middleware.
        $this->auth->shouldUse('api');
        $this->auth->guard('api')->setUser($user);
        $request->setUserResolver(static fn (?string $guard = null) => $guard
            ? app(AuthManager::class)->guard($guard)->user()
            : $user);

        return $next($request);
    }

    private function bearerToken(Request $request): ?string
    {
        $header = trim((string) $request->header('Authorization', ''));

        if (! preg_match('/^Bearer\s+(\S+)$/i', $header, $matches)) {
            return null;
        }

        return $matches[1];
    }
}
