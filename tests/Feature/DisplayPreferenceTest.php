<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Currency;
use App\Models\Plan;
use App\Models\PlanSubscribe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Month-name language and currency display: two per-user presentation choices
 * stored on app_users and read through config/display.php.
 *
 * The guard that matters most is the first test: an account that never touches
 * the setting must render exactly what it rendered before this existed — the
 * interface language for months, the default currency row for money.
 *
 * The second guard is the one that was broken: the finance chart is drawn in
 * the browser, so it has to read the same month names and the same unit the
 * server renders. It used to hardcode "January" and "$" while the product sells
 * in EGP.
 */
class DisplayPreferenceTest extends TestCase
{
    use RefreshDatabase;

    private function member(array $attributes = []): User
    {
        $business = Business::factory()->create();

        return User::factory()->create(array_merge([
            'business_id' => $business->id,
            'name' => 'صيدلي تجريبي',
            'email' => 'pharmacist@example.com',
            'role' => 'superadmin',
        ], $attributes));
    }

    /** The currency row the app falls back to when nothing is configured. */
    private function defaultCurrency(): Currency
    {
        // default_currency() memoizes the row; drop it so the test's own row is
        // the one every call sees.
        cache()->forget('default_currency');

        return Currency::create([
            'name' => 'Egyptian Pound',
            'country_name' => 'Egypt',
            'code' => 'EGP',
            'rate' => 1,
            'symbol' => 'ج.م',
            'position' => 'right',
            'status' => 1,
            'is_default' => 1,
        ]);
    }

    public function test_an_untouched_account_renders_exactly_what_it_rendered_before(): void
    {
        $this->defaultCurrency();
        $this->actingAs($this->member(), 'sanctum');

        // Months follow the interface language, as the dashboard always did.
        $this->assertSame('en', display_month_language());
        $this->assertSame('January', display_month_name(1));

        app()->setLocale('ar');
        $this->assertSame('يناير', display_month_name(1));
        app()->setLocale('en');

        // Money follows the default currency row: symbol, its own side.
        $currency = display_currency();
        $this->assertSame('EGP', $currency->code);
        $this->assertSame('ج.م', $currency->symbol);
        $this->assertSame('right', $currency->position);
        $this->assertSame('symbol', $currency->unit);
        $this->assertSame('1,234.50ج.م', currency_format(1234.5));
    }

    public function test_the_month_language_can_be_pinned_independently_of_the_interface(): void
    {
        $user = $this->member(['month_language' => 'ar']);

        $this->actingAs($user, 'sanctum');

        // Interface in English, months in Arabic — that is the whole point of
        // the setting: a bilingual team, one screen each.
        $this->assertSame('ar', display_month_language());
        $this->assertSame('يناير', display_month_name(1));
        $this->assertSame('ديس', display_month_name(12, 'short'));

        app()->setLocale('ar');
        $user->month_language = 'en';
        $user->save();
        $this->assertSame('January', display_month_name(1));
    }

    public function test_choosing_a_currency_persists_code_symbol_side_and_unit(): void
    {
        $this->defaultCurrency();
        $user = $this->member();

        $this->actingAs($user, 'sanctum')
            ->post(route('admin.display.update'), [
                'month_language' => 'en',
                'currency_code' => 'EGP',
                'currency_position' => 'left',
                'currency_unit' => 'code',
            ])
            ->assertRedirect();

        $user->refresh();

        $this->assertSame('en', $user->month_language);
        $this->assertSame('EGP', $user->currency_code);
        $this->assertSame('ج.م', $user->currency_symbol);
        $this->assertSame('left', $user->currency_position);
        $this->assertSame('code', $user->currency_unit);

        // An exported sheet wants the code, before the amount.
        $this->assertSame('EGP 1,234.50', currency_format(1234.5));
    }

    public function test_automatic_puts_the_account_back_to_the_default(): void
    {
        $this->defaultCurrency();
        $user = $this->member([
            'month_language' => 'ar',
            'currency_code' => 'USD',
            'currency_symbol' => '$',
            'currency_position' => 'left',
            'currency_unit' => 'code',
        ]);

        $this->actingAs($user, 'sanctum')
            ->post(route('admin.display.update'), [
                'month_language' => '',
                'currency_code' => '',
                'currency_position' => '',
                'currency_unit' => '',
            ])
            ->assertRedirect();

        $user->refresh();

        $this->assertNull($user->month_language);
        $this->assertNull($user->currency_code);
        $this->assertNull($user->currency_symbol);
        $this->assertNull($user->currency_position);
        $this->assertNull($user->currency_unit);

        $this->assertSame('en', display_month_language());
        $this->assertSame('1,234.50ج.م', currency_format(1234.5));
    }

    public function test_an_unknown_currency_or_language_is_rejected_and_the_stored_value_survives(): void
    {
        $user = $this->member(['month_language' => 'ar', 'currency_code' => 'EGP']);

        $this->actingAs($user, 'sanctum')
            ->post(route('admin.display.update'), [
                'month_language' => 'fr',
                'currency_code' => 'XAU',
            ])
            ->assertSessionHasErrors(['month_language', 'currency_code']);

        $user->refresh();
        $this->assertSame('ar', $user->month_language);
        $this->assertSame('EGP', $user->currency_code);
    }

    public function test_an_explicit_currency_keeps_its_own_symbol_and_side(): void
    {
        // A gateway charges in its own currency; the user's display preference is
        // for the app's money and must not rewrite someone else's amount.
        $this->defaultCurrency();
        $this->actingAs($this->member(['currency_code' => 'EGP', 'currency_unit' => 'code']), 'sanctum');

        $dollar = (object) ['code' => 'USD', 'symbol' => '$', 'position' => 'left'];

        $this->assertSame('$10.00', currency_format(10, 'symbol', 2, $dollar));
        $this->assertSame('USD 10.00', currency_format(10, 'code', 2, $dollar));
    }

    public function test_the_finance_chart_payload_carries_the_month_number_and_the_chosen_language(): void
    {
        $user = $this->member(['month_language' => 'ar']);
        $business = Business::factory()->create();
        PlanSubscribe::factory()->create([
            'business_id' => $business->id,
            'created_at' => now()->startOfYear()->addMonths(11),
        ]);

        $this->actingAs($user, 'sanctum');

        // Interface in English, months pinned to Arabic.
        $payload = $this->getJson(route('admin.dashboard.subscriptions').'?lang=en&year='.now()->year)
            ->assertOk()
            ->json();

        $december = collect($payload)->firstWhere('month_number', 12);

        $this->assertNotNull($december, 'The payload must carry the month number the chart matches on.');
        $this->assertSame('ديسمبر', $december['month']);
    }

    public function test_the_tenant_dashboard_axis_follows_the_same_setting(): void
    {
        $user = $this->member(['month_language' => 'ar']);

        $this->actingAs($user, 'sanctum');

        $response = $this->getJson('/api/v1/dashboard?duration=yearly&lang=ar');

        $response->assertOk();

        $labels = array_column($response->json('data.sales'), 'date');

        // Short labels, like the axis they feed: 'ينا' not 'يناير', and never 'Jan'.
        $this->assertSame('ينا', $labels[0]);
        $this->assertNotContains('Jan', $labels);
    }

    public function test_the_picker_is_offered_where_the_theme_picker_is(): void
    {
        foreach (['admin/settings/general.blade.php', 'admin/profile/index.blade.php'] as $view) {
            $markup = (string) file_get_contents(resource_path('views/'.$view));

            $this->assertStringContainsString("@include('admin.partials.theme-picker')", $markup);
            $this->assertStringContainsString("@include('admin.partials.display-picker')", $markup);
        }
    }

    public function test_the_chart_reads_its_labels_and_unit_from_the_page_instead_of_hardcoding_them(): void
    {
        $js = (string) file_get_contents(public_path('assets/plugins/custom/dashboard.js'));

        // The three places the dollar sign used to be: the total, the dataset
        // label and the Y-axis tick.
        $this->assertStringNotContainsString("'$' +", $js);
        $this->assertStringNotContainsString('"January"', $js);
        $this->assertStringContainsString('window.ZSystDisplay', $js);
        $this->assertStringContainsString('formatMoney', $js);
        $this->assertStringContainsString('displayMonths', $js);

        // And the page really does publish it.
        $partial = (string) file_get_contents(resource_path('views/layouts/partials/script.blade.php'));
        $this->assertStringContainsString('window.ZSystDisplay', $partial);
        $this->assertStringContainsString('display_js_payload()', $partial);
    }

    public function test_every_configured_currency_preset_can_be_rendered(): void
    {
        $presets = (array) config('display.currency.presets');

        $this->assertArrayHasKey('EGP', $presets);
        $this->assertSame('ج.م', $presets['EGP']['symbol']);

        foreach ($presets as $code => $preset) {
            $this->assertNotSame('', (string) ($preset['symbol'] ?? ''), "Preset {$code} has no symbol.");
            $this->assertContains($preset['position'], ['left', 'right'], "Preset {$code} has no valid side.");
        }

        foreach ((array) config('display.month.names') as $language => $styles) {
            $this->assertCount(12, $styles['long'], "Month names for {$language} must cover 12 months.");
            $this->assertCount(12, $styles['short'], "Short month names for {$language} must cover 12 months.");
        }
    }

    public function test_the_plan_export_uses_the_same_currency_as_the_screen(): void
    {
        $this->defaultCurrency();
        $this->actingAs($this->member([
            'currency_code' => 'EGP',
            'currency_position' => 'left',
            'currency_unit' => 'code',
        ]), 'sanctum');

        $plan = Plan::factory()->create(['subscriptionPrice' => 250, 'offerPrice' => null]);

        $html = view('admin.plans.excel-csv', ['plans' => collect([$plan])])->render();

        $this->assertStringContainsString('EGP 250.00', $html);
        $this->assertStringNotContainsString('$', $html);
    }
}
