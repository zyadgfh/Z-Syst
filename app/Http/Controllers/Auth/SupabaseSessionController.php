<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SupabaseTokenVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Turns a Supabase GoTrue session into a Laravel web session.
 *
 * Google sign-in happens in the browser (supabase.auth.signInWithOAuth), so the
 * token arrives here rather than in an Authorization header. It is verified
 * with the same rules the API guard uses (SupabaseTokenVerifier), and then one
 * of two things happens:
 *
 *   - the subject has an active app_users row: log them in;
 *   - it does not (a brand-new Google identity): keep the verified identity in
 *     the session and send them to the subscribe page. No app_users row is
 *     written here — an account exists only after the payment is verified.
 */
class SupabaseSessionController extends Controller
{
    public function __construct(private readonly SupabaseTokenVerifier $verifier)
    {
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'access_token' => 'required|string',
        ]);

        $claims = $this->verifier->verify($data['access_token']);
        $subject = is_array($claims) ? ($claims['sub'] ?? null) : null;

        if (! is_string($subject) || $subject === '') {
            if ($request->wantsJson()) {
                return response()->json(['message' => __('That sign-in could not be verified.')], 401);
            }

            return redirect()->route('login')->withErrors(['email' => __('That sign-in could not be verified.')]);
        }

        $user = User::query()->find($subject);

        if ($user && ($user->status ?? 'active') === 'active' && $user->business_id) {
            Auth::login($user);
            $request->session()->regenerate();
            $request->session()->forget('supabase_pending');

            if ($request->wantsJson()) {
                return response()->json(['redirect' => url('/dashboard')]);
            }

            return redirect('/dashboard');
        }

        // Verified, but not provisioned (or provisioned without a business):
        // they are a signup waiting for a payment, not an error.
        $request->session()->put('supabase_pending', [
            'id' => $subject,
            'email' => (string) ($claims['email'] ?? ''),
        ]);

        if ($request->wantsJson()) {
            return response()->json(['redirect' => route('subscribe.show')]);
        }

        return redirect()->route('subscribe.show');
    }

    /**
     * Send the browser to Supabase's Google authorize endpoint.
     *
     * Kept server-side so the project URL and the redirect target are not
     * hard-coded in the view, and so the redirect_to always matches APP_URL.
     */
    public function redirect(Request $request): RedirectResponse
    {
        $base = rtrim((string) config('supabase.url'), '/');

        if ($base === '') {
            return redirect()->route('login')->withErrors(['email' => __('Google sign-in is not configured.')]);
        }

        $query = http_build_query([
            'provider' => 'google',
            'redirect_to' => route('auth.google.callback'),
        ]);

        return redirect()->away($base.'/auth/v1/authorize?'.$query);
    }

    public function callback()
    {
        return view('auth.google-callback');
    }
}
