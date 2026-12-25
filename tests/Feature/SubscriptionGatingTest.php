<?php

namespace Tests\Feature;

use App\Models\AppUser;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\SubscriptionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The paid-signup door.
 *
 * Zyad's rule: no account exists before the payment is verified, and Google
 * sign-in must not be switched off to enforce it (that would block the paying
 * customer too). So a Google identity that has no app_users row is not an
 * error and not an account: it is a subscription request waiting for an admin.
 */
class SubscriptionGatingTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-jwt-secret';

    private const SUB = '11111111-1111-1111-1111-111111111111';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'supabase.jwt.secret' => self::SECRET,
            'supabase.jwt.issuer' => 'https://example.supabase.co/auth/v1',
            'supabase.jwt.audience' => 'authenticated',
            'supabase.fallback_eloquent' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function token(array $overrides = []): string
    {
        $claims = array_merge([
            'sub' => self::SUB,
            'email' => 'new@example.com',
            'aud' => 'authenticated',
            'iss' => 'https://example.supabase.co/auth/v1',
            'exp' => time() + 3600,
            'iat' => time(),
        ], $overrides);

        $b64 = static fn (string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        $header = $b64((string) json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = $b64((string) json_encode($claims));
        $signature = $b64(hash_hmac('sha256', $header.'.'.$payload, self::SECRET, true));

        return $header.'.'.$payload.'.'.$signature;
    }

    public function test_a_google_identity_without_an_account_is_sent_to_subscribe(): void
    {
        $response = $this->postJson(route('auth.supabase'), ['access_token' => $this->token()]);

        $response->assertOk()->assertJson(['redirect' => route('subscribe.show')]);
        $this->assertGuest();
        $this->assertSame(self::SUB, session('supabase_pending')['id'] ?? null);
        $this->assertDatabaseCount('app_users', 0);
    }

    public function test_a_token_with_a_bad_signature_is_refused(): void
    {
        $response = $this->postJson(route('auth.supabase'), ['access_token' => 'not.a.token']);

        $response->assertStatus(401);
        $this->assertGuest();
    }

    public function test_the_subscribe_page_needs_a_verified_identity(): void
    {
        $this->get(route('subscribe.show'))->assertRedirect(route('login'));
    }

    public function test_the_subscribe_form_records_a_request_without_creating_an_account(): void
    {
        $response = $this->withSession(['supabase_pending' => ['id' => self::SUB, 'email' => 'new@example.com']])
            ->post(route('subscribe.store'), [
                'pharmacy_name' => 'El-Nour Pharmacy',
                'phone' => '01000000000',
                'branches' => 2,
            ]);

        $response->assertRedirect(route('subscribe.show'));
        $this->assertDatabaseHas('subscription_requests', [
            'auth_user_id' => self::SUB,
            'pharmacy_name' => 'El-Nour Pharmacy',
            'status' => SubscriptionRequest::STATUS_PENDING,
        ]);
        $this->assertDatabaseCount('app_users', 0);
        $this->assertDatabaseCount('businesses', 0);
    }

    public function test_an_active_provisioned_user_is_logged_in(): void
    {
        $business = Business::factory()->create();
        $user = User::factory()->create([
            'id' => self::SUB,
            'business_id' => $business->id,
            'status' => 'active',
            'role' => 'admin',
        ]);

        $response = $this->postJson(route('auth.supabase'), ['access_token' => $this->token()]);

        $response->assertOk()->assertJson(['redirect' => url('/dashboard')]);
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_admin_approval_creates_the_business_and_the_owner(): void
    {
        BusinessCategory::factory()->create();
        $admin = User::factory()->superAdmin()->create();

        $subscriptionRequest = SubscriptionRequest::create([
            'auth_user_id' => self::SUB,
            'email' => 'new@example.com',
            'pharmacy_name' => 'El-Nour Pharmacy',
            'phone' => '01000000000',
            'branches' => 1,
            'status' => SubscriptionRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.subscription-requests.approve', $subscriptionRequest->id))
            ->assertRedirect();

        $this->assertDatabaseHas('subscription_requests', [
            'id' => $subscriptionRequest->id,
            'status' => SubscriptionRequest::STATUS_APPROVED,
        ]);
        $this->assertDatabaseHas('businesses', ['company_name' => 'El-Nour Pharmacy']);
        $this->assertDatabaseHas('app_users', [
            'id' => self::SUB,
            'role' => 'shop-owner',
            'status' => 'active',
        ]);
    }

    public function test_a_rejected_request_creates_no_account(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $subscriptionRequest = SubscriptionRequest::create([
            'auth_user_id' => self::SUB,
            'email' => 'new@example.com',
            'pharmacy_name' => 'El-Nour Pharmacy',
            'phone' => '01000000000',
            'branches' => 1,
            'status' => SubscriptionRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.subscription-requests.reject', $subscriptionRequest->id))
            ->assertRedirect();

        $this->assertDatabaseHas('subscription_requests', [
            'id' => $subscriptionRequest->id,
            'status' => SubscriptionRequest::STATUS_REJECTED,
        ]);
        $this->assertDatabaseCount('app_users', 1); // the admin only
        $this->assertDatabaseCount('businesses', 0);
    }
}
