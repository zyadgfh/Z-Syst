<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\PlanSubscribe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The admin theme feature: four skins, one skeleton.
 *
 * The guard that matters most is the third test: config/themes.php is the only
 * place a theme is declared, and themes.css is the only place it is painted, so
 * a theme that exists in one and not the other would render a half-styled page.
 * These tests keep the two lists locked together.
 */
class ThemeTest extends TestCase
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

    public function test_a_user_without_a_saved_theme_gets_the_editorial_default(): void
    {
        $this->assertSame('editorial', config('themes.default'));

        // A user who has never chosen anything renders the default, not a
        // half-set attribute.
        $this->actingAs($this->member(), 'sanctum');
        $this->assertSame('editorial', active_theme());
    }

    public function test_a_saved_theme_overrides_the_default(): void
    {
        $this->actingAs($this->member(['theme' => 'baseline']), 'sanctum');

        $this->assertSame('baseline', active_theme());
    }

    public function test_choosing_a_theme_persists_on_the_user(): void
    {
        $user = $this->member();

        $this->actingAs($user, 'sanctum')
            ->post(route('admin.theme.update'), ['theme' => 'baseline'])
            ->assertRedirect();

        $this->assertSame('baseline', $user->fresh()->theme);
        $this->assertSame('baseline', active_theme());
    }

    public function test_an_unknown_theme_is_rejected_and_the_stored_one_survives(): void
    {
        $user = $this->member(['theme' => 'soft']);

        $this->actingAs($user, 'sanctum')
            ->post(route('admin.theme.update'), ['theme' => 'not-a-theme'])
            ->assertSessionHasErrors('theme');

        $this->assertSame('soft', $user->fresh()->theme);
    }

    public function test_a_theme_that_is_no_longer_configured_falls_back_to_the_default(): void
    {
        // e.g. a theme removed from config after users had picked it.
        $user = $this->member(['theme' => 'retired-theme']);

        $this->actingAs($user, 'sanctum');
        $this->assertSame('editorial', active_theme());
    }

    public function test_every_configured_theme_has_a_light_and_dark_skin_in_the_css(): void
    {
        $css = (string) file_get_contents(public_path('assets/css/themes.css'));
        $themes = (array) config('themes.themes');

        $this->assertGreaterThanOrEqual(4, count($themes), 'The four directions should all be selectable.');

        foreach (array_keys($themes) as $key) {
            $this->assertStringContainsString(
                'html[data-theme="'.$key.'"]',
                $css,
                "Theme `{$key}` is in config/themes.php but has no skin in themes.css."
            );
            $this->assertStringContainsString(
                'html[data-theme="'.$key.'"][data-ap-theme="dark"]',
                $css,
                "Theme `{$key}` has no dark variant, so the dark toggle would break it."
            );
        }
    }

    public function test_the_layout_renders_the_active_theme_on_the_html_element(): void
    {
        $layout = (string) file_get_contents(resource_path('views/layouts/master.blade.php'));

        $this->assertStringContainsString('data-theme="{{ $activeTheme }}"', $layout);
        $this->assertStringContainsString('active_theme()', $layout);
    }

    public function test_the_skin_stylesheet_loads_after_the_layers_it_overrides(): void
    {
        $partial = (string) file_get_contents(resource_path('views/layouts/partials/css.blade.php'));

        $themes = strpos($partial, 'assets/css/themes.css');
        $apple = strpos($partial, 'assets/css/apple-admin.css');

        $this->assertNotFalse($themes, 'themes.css is not linked.');
        $this->assertNotFalse($apple);
        $this->assertGreaterThan($apple, $themes, 'themes.css must load last or RTL stays blue.');
    }

    public function test_the_finance_chart_speaks_the_language_of_the_screen(): void
    {
        // The chart axis was English in an Arabic RTL dashboard: a translation
        // tell, and the one piece of text every user reads on the home screen.
        $user = $this->member();
        $business = Business::factory()->create();
        PlanSubscribe::factory()->create([
            'business_id' => $business->id,
            'created_at' => now()->startOfYear()->addMonths(11),
        ]);

        $this->actingAs($user, 'sanctum');

        // ?lang= is how the panel switches locale, so the request carries it.
        $arabic = $this->getJson(route('admin.dashboard.subscriptions').'?lang=ar')->assertOk()->json();
        $months = array_column($arabic, 'month');
        $this->assertContains('ديسمبر', $months);
        $this->assertNotContains('December', $months);

        $english = $this->getJson(route('admin.dashboard.subscriptions').'?lang=en')->assertOk()->json();
        $this->assertContains('December', array_column($english, 'month'));
    }
}
