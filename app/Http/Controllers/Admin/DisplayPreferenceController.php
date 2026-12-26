<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Per-user display preferences: the language month names are written in, and
 * how money is written (config/display.php).
 *
 * Presentation only, so it needs no permission: any signed-in member of staff
 * may read the panel in the language and currency they think in. The values
 * live on app_users (not a cookie) so they follow the user to every device and
 * every screen, exactly like the theme.
 *
 * An empty value is stored as NULL, which means "automatic": the interface
 * language for months, the default currency row for money. That is what keeps
 * an untouched account rendering exactly as it did before this existed.
 */
class DisplayPreferenceController extends Controller
{
    public function update(Request $request)
    {
        $languages = array_keys((array) config('display.month.languages', []));
        $presets = (array) config('display.currency.presets', []);

        $data = $request->validate([
            'month_language' => ['nullable', 'string', Rule::in($languages)],
            'currency_code' => ['nullable', 'string', Rule::in(array_keys($presets))],
            'currency_position' => ['nullable', 'string', Rule::in((array) config('display.currency.positions', []))],
            'currency_unit' => ['nullable', 'string', Rule::in((array) config('display.currency.units', []))],
        ]);

        $user = $request->user();

        $values = [
            'month_language' => $data['month_language'] ?? null,
            'currency_code' => $data['currency_code'] ?? null,
            'currency_position' => $data['currency_position'] ?? null,
            'currency_unit' => $data['currency_unit'] ?? null,
        ];

        // The symbol travels with the code so a saved EGP keeps ج.م even if the
        // currencies table (or a later preset) says something else.
        $code = $values['currency_code'];

        $values['currency_symbol'] = $code && isset($presets[$code])
            ? (string) ($presets[$code]['symbol'] ?? '')
            : null;

        foreach ($values as $column => $value) {
            // '' is the "automatic" option; the column stores NULL for it.
            $user->{$column} = ($value === '' ? null : $value);
        }

        $user->save();

        $message = __('Display preferences updated successfully');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'month_language' => $user->month_language,
                'currency' => display_currency(),
            ]);
        }

        return back()->with('message', $message);
    }
}
