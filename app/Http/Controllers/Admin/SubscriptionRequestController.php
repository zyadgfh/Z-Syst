<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppUser;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\SubscriptionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Where a paid signup becomes an account.
 *
 * Approval is the only place that turns a Google identity into a tenant:
 * it creates the business from the details the customer submitted and writes
 * the app_users row (role shop-owner, status active) keyed on the GoTrue
 * subject. Until this runs, the person can sign in with Google and see their
 * request, and nothing else.
 */
class SubscriptionRequestController extends Controller
{
    /**
     * Deciding a request is a superadmin action.
     *
     * Checked here on app_users.role rather than through the `role:` route
     * middleware: that alias is spatie's RoleMiddleware, and this application
     * authorises from app_users.role + config/supabase.php (AppUser does not use
     * spatie's HasRoles), so spatie has no roles table to consult.
     */
    private function requireSuperadmin(): void
    {
        abort_unless((auth()->user()->role ?? null) === 'superadmin', 403);
    }

    public function index()
    {
        return view('admin.subscription-requests.index', [
            'requests' => SubscriptionRequest::query()->latest('id')->paginate(25),
        ]);
    }

    public function approve(int $id): RedirectResponse
    {
        $this->requireSuperadmin();

        $subscriptionRequest = SubscriptionRequest::findOrFail($id);

        if ($subscriptionRequest->status !== SubscriptionRequest::STATUS_PENDING) {
            return back()->withErrors(['request' => __('This request has already been decided.')]);
        }

        // A business cannot exist without a category (NOT NULL + FK), so refuse
        // with a message the admin can act on instead of a 500 mid-transaction.
        $categoryId = BusinessCategory::query()->value('id');

        if (! $categoryId) {
            return back()->withErrors(['request' => __('Create a business category first: every business needs one.')]);
        }

        DB::transaction(function () use ($subscriptionRequest, $categoryId): void {
            $business = Business::create([
                'company_name' => $subscriptionRequest->pharmacy_name,
                'phone_number' => $subscriptionRequest->phone,
                'business_category_id' => $categoryId,
                'status' => 1,
            ]);

            $attributes = [
                'business_id' => $business->id,
                'name' => $subscriptionRequest->pharmacy_name,
                'phone' => $subscriptionRequest->phone,
                'role' => 'shop-owner',
                'status' => 'active',
            ];

            // Email lives in auth.users in production; only the local fallback
            // mode stores it on the row (see App\Models\User::setEmailAttribute).
            if (config('supabase.fallback_eloquent')) {
                $attributes['email'] = $subscriptionRequest->email;
            }

            $user = AppUser::query()->find($subscriptionRequest->auth_user_id);

            if ($user) {
                $user->update($attributes);
            } else {
                AppUser::create(array_merge(['id' => (string) $subscriptionRequest->auth_user_id], $attributes));
            }

            $subscriptionRequest->update([
                'status' => SubscriptionRequest::STATUS_APPROVED,
                'decided_at' => now(),
                'decided_by' => auth()->id(),
            ]);
        });

        return back()->with('status', __('Approved. The business was created and the account can now sign in with Google.'));
    }

    public function reject(int $id): RedirectResponse
    {
        $this->requireSuperadmin();

        $subscriptionRequest = SubscriptionRequest::findOrFail($id);

        if ($subscriptionRequest->status !== SubscriptionRequest::STATUS_PENDING) {
            return back()->withErrors(['request' => __('This request has already been decided.')]);
        }

        $subscriptionRequest->update([
            'status' => SubscriptionRequest::STATUS_REJECTED,
            'decided_at' => now(),
            'decided_by' => auth()->id(),
        ]);

        return back()->with('status', __('Rejected. No account was created.'));
    }
}
