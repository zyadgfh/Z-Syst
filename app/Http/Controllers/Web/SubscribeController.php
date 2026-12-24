<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The "subscribe first" door.
 *
 * A person who signed in with Google has a verified identity but no account:
 * no app_users row, no business. This page collects the details the team needs
 * to confirm the transfer, and records them as a SubscriptionRequest. Nothing
 * is provisioned here — approval (Admin\SubscriptionRequestController) is what
 * creates the business and the app_users row.
 */
class SubscribeController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $identity = $this->identity($request);

        if ($identity === null) {
            return redirect()->route('login')
                ->withErrors(['email' => __('Sign in with Google first, then choose a plan.')]);
        }

        return view('web.subscribe', [
            'identity' => $identity,
            'subscriptionRequest' => SubscriptionRequest::latestFor((string) $identity['id']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $identity = $this->identity($request);

        if ($identity === null) {
            return redirect()->route('login')
                ->withErrors(['email' => __('Sign in with Google first, then choose a plan.')]);
        }

        $data = $request->validate([
            'pharmacy_name' => 'required|string|max:190',
            'phone' => 'required|string|max:32',
            'branches' => 'required|integer|in:1,2,3',
            'notes' => 'nullable|string|max:1000',
            'proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:4096',
        ]);

        $proofPath = $request->hasFile('proof')
            ? $request->file('proof')->store('subscription-proofs', 'public')
            : null;

        $subscriptionRequest = SubscriptionRequest::firstOrNew(['auth_user_id' => (string) $identity['id']]);

        $subscriptionRequest->fill([
            'email' => (string) ($identity['email'] ?? $subscriptionRequest->email ?? ''),
            'pharmacy_name' => $data['pharmacy_name'],
            'phone' => $data['phone'],
            'branches' => (int) $data['branches'],
            'notes' => $data['notes'] ?? null,
            'status' => SubscriptionRequest::STATUS_PENDING,
            'decided_at' => null,
            'decided_by' => null,
        ]);

        if ($proofPath !== null) {
            $subscriptionRequest->proof_path = $proofPath;
        }

        $subscriptionRequest->save();

        return redirect()->route('subscribe.show')
            ->with('status', __('Your request is with the team. The account is activated once the transfer is confirmed.'));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function identity(Request $request): ?array
    {
        $identity = $request->session()->get('supabase_pending');

        return is_array($identity) && ! empty($identity['id']) ? $identity : null;
    }
}
