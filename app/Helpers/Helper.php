<?php

use App\Models\Currency;
use App\Models\Gateway;
use App\Models\Option;
use App\Models\User;
use App\Notifications\SendNotification;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

function cache_remember(string $key, callable $callback, int $ttl = 1800): mixed
{
    return cache()->remember($key, config('cache.default_ttl') ?? $ttl, $callback);
}

function normalize_manage_pages_option($value)
{
    $value = is_string($value) ? json_decode($value, true) : $value;
    $value = is_array($value) ? $value : [];

    $value['headings'] = is_array($value['headings'] ?? null) ? $value['headings'] : [];
    $value['footer_socials_icons'] = is_array($value['footer_socials_icons'] ?? null) ? $value['footer_socials_icons'] : [];

    return $value;
}

function get_option($key)
{
    return cache_remember($key, function () use ($key) {
        try {
            $option = Option::where('key', $key)->first();
            $value = $option?->value ?? [];
        } catch (Throwable $e) {
            $value = [];
        }

        if ($key === 'manage-pages') {
            return normalize_manage_pages_option($value);
        }

        return $value;
    });
}

function formatted_date(?string $date = null, string $format = 'd M, Y'): ?string
{
    return ! empty($date) ? Date::parse($date)->format($format) : null;
}

function sendNotification($id, $url, $message, $user = null)
{
    $notify = [
        'id' => $id,
        'url' => $url,
        'user' => $user,
        'message' => $message,
    ];

    $notify_user = User::where('role', 'superadmin')->first();
    Notification::send($notify_user, new SendNotification($notify));
}

function currency_format($amount, $type = 'icon', $decimals = 2, $currency = null)
{
    $amount = number_format($amount, $decimals);

    // The user's display preference (config/display.php) governs the app's own
    // money: no currency argument and a plain unit string. It decides code vs
    // symbol and the side, so a pharmacy reading EGP / ج.م sees it everywhere
    // the server renders an amount, exports and PDFs included. An explicit
    // currency (a gateway's) keeps its own symbol and side, and a non-string
    // $type is left exactly as it behaved before.
    if ($currency === null && is_string($type)) {
        $display = display_currency();

        $currency = (object) [
            'code' => $display->code,
            'symbol' => $display->symbol,
            'position' => $display->position,
        ];
        $type = $display->unit === 'code' ? 'code' : 'symbol';
    }

    $currency = $currency ?? default_currency();

    if ($type == 'icon' || $type == 'symbol') {
        if ($currency->position == 'right') {
            return $amount.$currency->symbol;
        } else {
            return $currency->symbol.$amount;
        }
    } else {
        if ($currency->position == 'right') {
            return $amount.' '.$currency->code;
        } else {
            return $currency->code.' '.$amount;
        }
    }
}

function convert_money($amount, $currency, $multiply = true)
{
    if ($currency->code == default_currency('code')) {
        return $amount;
    } else {
        if ($multiply) {
            return $amount * $currency->rate;
        } else {
            return $amount / $currency->rate;
        }
    }
}

function payable(float|int $amount, Gateway $gateway)
{
    if ($gateway->currency->code == default_currency('code')) {
        return $amount + $gateway->charge;
    } else {
        return (convert_to_default_amount($gateway->charge, $gateway->currency) * $gateway->currency->rate) + $gateway->charge;
    }
}

function convert_to_default_amount($amount, $currency)
{
    return $amount * $currency->rate;
}

function default_currency($key = null, ?Currency $currency = null): object|int|string
{
    $currency = $currency ?? cache_remember('default_currency', function () {
        $currency = Currency::whereIsDefault(1)->first();

        if (! $currency) {
            $currency = (object) ['name' => 'US Dollar', 'code' => 'USD', 'rate' => 1, 'symbol' => '$', 'position' => 'left', 'status' => true, 'is_default' => true];
        }

        return $currency;
    });

    return $key ? $currency->$key : $currency;
}

function dueCollectMessage($data, $party, $business_name, $invoice_number)
{
    if ($invoice_number) {
        $message = 'Dear '.$party->name.'
We have received a payment of: '.$data->paid_amount.'
Your Total Previous Due: '.$party->due.'
Thanks, '.$business_name;
    } else {
        $message = 'Dear '.$party->name.'
Your Invoice : '.$data->invoice_number.'
We have received a payment of: '.$data->paid_amount.'
Your Total Previous Due: '.$party->due.'
Thanks, '.$business_name;
    }

    return $message;
}

function saleMessage($sale, $party, $business_name)
{
    $message = 'Dear '.$party->name.'
Your Invoice No: '.$sale->invoice_number.'
Total Bill: '.$sale->total_amount.'
Paid: '.$sale->paid_amount.'
Due: '.$sale->due_amount.'
Total Previous Due: '.$party->due.'
Thanks, '.$business_name;

    return $message;
}

function dueMessage($party, $business_name)
{
    $message = 'Dear '.$party->name.'
You have pending payment of: '.$party->due.'
Kindly pay it as soon as possible.
Thanks, '.$business_name;

    return $message;
}

function sendMessage($numbers, $message)
{
    $settings = get_option('sms-settings');
    $response = Http::withHeaders([
        'Authorization' => 'Bearer '.$settings['api_token'],
        'Content-Type' => 'application/json',
        'Accept' => 'application/json',
    ])->post($settings['api_url'], [
        'recipient' => $numbers,
        'sender_id' => $settings['sender_id'],
        'type' => $settings['type'],
        'message' => $message,
    ]);

    return $response;
}

function languages()
{
    return [
        'en' => ['name' => 'English', 'flag' => 'us'],
        'ar' => ['name' => 'Arabic', 'flag' => 'sa'],
        'bn' => ['name' => 'Bengali', 'flag' => 'bd'],
        'zh' => ['name' => 'Chinese', 'flag' => 'cn'],
        'fr' => ['name' => 'French', 'flag' => 'fr'],
        'de' => ['name' => 'German', 'flag' => 'de'],
        'hi' => ['name' => 'Hindi', 'flag' => 'in'],
        'es' => ['name' => 'Spanish', 'flag' => 'es'],
        'ja' => ['name' => 'Japanese', 'flag' => 'jp'],
        'rum' => ['name' => 'Romanian', 'flag' => 'ro'],
        'vi' => ['name' => 'Vietnamese', 'flag' => 'vn'],
        'it' => ['name' => 'Italian', 'flag' => 'it'],
        'th' => ['name' => 'Thai', 'flag' => 'th'],
        'bs' => ['name' => 'Bosnian', 'flag' => 'ba'],
        'nl' => ['name' => 'Dutch', 'flag' => 'nl'],
        'pt' => ['name' => 'Portuguese', 'flag' => 'pt'],
        'pl' => ['name' => 'Polish', 'flag' => 'pl'],
        'he' => ['name' => 'Hebrew', 'flag' => 'il'],
        'hu' => ['name' => 'Hungarian', 'flag' => 'hu'],
        'fi' => ['name' => 'Finnish', 'flag' => 'fi'],
        'el' => ['name' => 'Greek', 'flag' => 'gr'],
        'ko' => ['name' => 'Korean', 'flag' => 'kr'],
        'ms' => ['name' => 'Malay', 'flag' => 'my'],
        'id' => ['name' => 'Indonesian', 'flag' => 'id'],
        'fa' => ['name' => 'Persian', 'flag' => 'ir'],
        'tr' => ['name' => 'Turkish', 'flag' => 'tr'],
        'sr' => ['name' => 'Serbian', 'flag' => 'rs'],
        'km' => ['name' => 'Khmer', 'flag' => 'khm'],
        'uk' => ['name' => 'Ukrainian', 'flag' => 'ua'],
        'lo' => ['name' => 'Lao', 'flag' => 'la'],
        'ru' => ['name' => 'Russian', 'flag' => 'ru'],
        'cs' => ['name' => 'Czech', 'flag' => 'cz'],
        'kn' => ['name' => 'Kannada', 'flag' => 'ka'],
        'mr' => ['name' => 'Marathi', 'flag' => 'mh'],
        'sv' => ['name' => 'Swedish', 'flag' => 'se'],
        'da' => ['name' => 'Danish', 'flag' => 'dk'],
        'ur' => ['name' => 'Urdu', 'flag' => 'pk'],
        'sq' => ['name' => 'Albanian', 'flag' => 'al'],
        'sk' => ['name' => 'Slovak', 'flag' => 'sk'],
        'bur' => ['name' => 'Burmese', 'flag' => 'mm'],
        'ti' => ['name' => 'Tigrinya', 'flag' => 'er'],
        'kz' => ['name' => 'Kazakh', 'flag' => 'kz'],
        'az' => ['name' => 'Azerbaijani', 'flag' => 'az'],
        'zh-cn' => ['name' => 'Chinese (CN)', 'flag' => 'zh-cn'],
        'zh-tw' => ['name' => 'Chinese (TW)', 'flag' => 'zh-tw'],
        'pt-br' => ['name' => 'Portuguese (BR)', 'flag' => 'pt-br'],
        'tz' => ['name' => 'Swahili', 'flag' => 'tz'],
        'ps' => ['name' => 'Pashto', 'flag' => 'af'],
        'prs' => ['name' => 'Dari', 'flag' => 'afdari'],
        'ca' => ['name' => 'Catalan', 'flag' => 'ad'],
        'bt' => ['name' => 'Dzongkha', 'flag' => 'dz'],
        'drcfr' => ['name' => 'Congo (DRC)', 'flag' => 'drc'],
        'cgfr' => ['name' => 'Congo (Republic)', 'flag' => 'cg'],
        'escr' => ['name' => 'Costa Rica (Spanish)', 'flag' => 'cr'],
        'enbw' => ['name' => 'Botswana (English)', 'flag' => 'bw'],
        'bws' => ['name' => 'Botswana (Setswana)', 'flag' => 'bws'],
        'deat' => ['name' => 'Austria(German)', 'flag' => 'at'],
        'enbs' => ['name' => 'Bahamas(English)', 'flag' => 'bs'],
        'arbh' => ['name' => 'Bahrain(Arabic)', 'flag' => 'bh'],
        'pt-ao' => ['name' => 'Angola(Portuguese)', 'flag' => 'ao'],
        'es-ar' => ['name' => 'Argentina(Spanish)', 'flag' => 'ar'],
        'hy' => ['name' => 'Armenian', 'flag' => 'am'],
        'au-en' => ['name' => 'Australia', 'flag' => 'au'],
        'bb-en' => ['name' => 'Barbados(English)', 'flag' => 'bb'],
        'be' => ['name' => 'Belarusian', 'flag' => 'by'],
        'nl-be' => ['name' => 'Belgium(Dutch)', 'flag' => 'be'],
        'bz-en' => ['name' => 'Belize(English)', 'flag' => 'bz'],
        'bj-fr' => ['name' => 'Benin(French)', 'flag' => 'bj'],
        'bo-es' => ['name' => 'Bolivia(Spanish)', 'flag' => 'bo'],
        'bn-ms' => ['name' => 'Brunei(Malay)', 'flag' => 'bn'],
        'bg' => ['name' => 'Bulgarian', 'flag' => 'bg'],
        'bf-fr' => ['name' => 'Burkina Faso(French)', 'flag' => 'bf'],
        'cm-fr' => ['name' => 'Cameroon(French)', 'flag' => 'cm'],
        'ca-en' => ['name' => 'Canada(English)', 'flag' => 'ca'],
        'cl-es' => ['name' => 'Chile(Spanish)', 'flag' => 'cl'],
        'co-es' => ['name' => 'Colombia(Spanish)', 'flag' => 'co'],
        'km-ar' => ['name' => 'Comoros(Arabic)', 'flag' => 'km'],
        'hr' => ['name' => 'Croatian', 'flag' => 'hr'],
        'cu-es' => ['name' => 'Cuba(Spanish)', 'flag' => 'cu'],
        'cy-el' => ['name' => 'Cyprus(Greek)', 'flag' => 'cy'],
        'dj-fr' => ['name' => 'Djibouti(French)', 'flag' => 'dj'],
        'dm-en' => ['name' => 'Dominica(English)', 'flag' => 'dm'],
        'tet' => ['name' => 'Tetum', 'flag' => 'tl'],
        'ec-es' => ['name' => 'Ecuador(Spanish)', 'flag' => 'ec'],
        'eg-ar' => ['name' => 'Egypt(Arabic)', 'flag' => 'eg'],
        'sv-es' => ['name' => 'El Salvador(Spanish)', 'flag' => 'sv'],
        'gq-es' => ['name' => 'Equatorial Guinea(Spanish)', 'flag' => 'gq'],
        'et' => ['name' => 'Estonian', 'flag' => 'ee'],
        'ss' => ['name' => 'Swati', 'flag' => 'sz'],
        'am' => ['name' => 'Amharic', 'flag' => 'et'],
        'fj' => ['name' => 'Fijian', 'flag' => 'fj'],
        'ga-fr' => ['name' => 'Gabon(French)', 'flag' => 'ga'],
        'gm-en' => ['name' => 'Gambia(English)', 'flag' => 'gm'],
        'ka' => ['name' => 'Georgian', 'flag' => 'ge'],
        'gh-en' => ['name' => 'Ghana(English)', 'flag' => 'gh'],
        'gd-en' => ['name' => 'Grenada(English)', 'flag' => 'gd'],
        'gt-en' => ['name' => 'Guatemala(English)', 'flag' => 'gt'],
        'gn-fr' => ['name' => 'Guinea(French)', 'flag' => 'gn'],
        'gy-en' => ['name' => 'Guyana(English)', 'flag' => 'gy'],
        'ht-fr' => ['name' => 'Haiti(French)', 'flag' => 'ht'],
        'hn-es' => ['name' => 'Honduras(Spanish)', 'flag' => 'hn'],
    ];
}

/**
 * The admin theme this request should render.
 *
 * A theme is presentation only, so a missing or unknown value never breaks a
 * page: it falls back to the configured default (config/themes.php), which is
 * the theme the panel shipped with until the owner picks another default.
 */
function active_theme(): string
{
    $themes = (array) config('themes.themes', []);
    $default = (string) config('themes.default', 'baseline');

    try {
        $chosen = auth()->user()?->theme;
    } catch (Throwable $e) {
        $chosen = null;
    }

    return is_string($chosen) && $chosen !== '' && array_key_exists($chosen, $themes)
        ? $chosen
        : (array_key_exists($default, $themes) ? $default : (string) array_key_first($themes));
}

/**
 * The user whose display preferences apply to this request, or null.
 *
 * Resolved defensively: helpers are called from console commands, queue
 * workers and unauthenticated pages, where auth() throws or has no user.
 */
function display_preference_user(): ?object
{
    try {
        return auth()->user();
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * The language month names are written in for this request.
 *
 * 'ar' or 'en'. A user who has chosen one always gets it; everyone else gets
 * the interface language, which is what the dashboard already did before the
 * setting existed (see tests/Feature/ThemeTest.php).
 */
function display_month_language(): string
{
    $languages = array_keys((array) config('display.month.languages', []));

    $chosen = display_preference_user()?->month_language ?? null;

    if (is_string($chosen) && in_array($chosen, $languages, true)) {
        return $chosen;
    }

    return app()->getLocale() === 'ar' ? 'ar' : 'en';
}

/**
 * Twelve month names (1-12) in the language this request renders.
 *
 * $style is 'long' (January) or 'short' (Jan). Unknown styles fall back to
 * long, so a typo degrades to a readable label instead of an empty axis.
 */
function display_month_names(string $style = 'long'): array
{
    $language = display_month_language();
    $names = (array) config('display.month.names', []);

    $long = (array) ($names[$language]['long'] ?? []);
    $short = (array) ($names[$language]['short'] ?? []);

    return $style === 'short' ? ($short ?: $long) : ($long ?: $short);
}

/**
 * One month name: display_month_name(12) => 'ديسمبر' or 'December'.
 */
function display_month_name(int $month, string $style = 'long'): string
{
    return (string) (display_month_names($style)[$month] ?? '');
}

/**
 * How money is written for this request: code, symbol, side and unit.
 *
 * With nothing stored on the user this returns exactly what currency_format()
 * used before the setting existed: the default currency row's code, symbol and
 * side, with the symbol as the unit.
 */
function display_currency(): object
{
    $default = default_currency();

    $currency = (object) [
        'code' => (string) ($default->code ?? ''),
        'symbol' => (string) ($default->symbol ?? ''),
        'position' => ($default->position ?? 'left') === 'right' ? 'right' : 'left',
        'unit' => in_array(config('display.currency.default_unit'), ['symbol', 'code'], true)
            ? config('display.currency.default_unit')
            : 'symbol',
    ];

    $user = display_preference_user();

    if (! $user) {
        return $currency;
    }

    $presets = (array) config('display.currency.presets', []);

    $code = $user->currency_code ?? null;

    if (is_string($code) && array_key_exists($code, $presets)) {
        $currency->code = $code;

        // The preset carries its own symbol and side, so picking EGP means
        // ج.م on the right even if the currencies row says otherwise.
        $currency->symbol = (string) ($user->currency_symbol ?: ($presets[$code]['symbol'] ?? $currency->symbol));
        $currency->position = (string) ($presets[$code]['position'] ?? $currency->position);
    }

    $position = $user->currency_position ?? null;

    if (in_array($position, (array) config('display.currency.positions', []), true)) {
        $currency->position = $position;
    }

    $unit = $user->currency_unit ?? null;

    if (in_array($unit, (array) config('display.currency.units', []), true)) {
        $currency->unit = $unit;
    }

    return $currency;
}

/**
 * The same display values for client-side charts.
 *
 * The finance chart draws month labels and the total in the browser, so it has
 * to read the identical names and unit the server renders — otherwise the page
 * says ج.م and the chart says $. One payload, one source of truth.
 */
function display_js_payload(): array
{
    $currency = display_currency();

    return [
        'month_language' => display_month_language(),
        'months' => [
            'long' => array_values(display_month_names('long')),
            'short' => array_values(display_month_names('short')),
        ],
        'currency' => [
            'code' => $currency->code,
            'symbol' => $currency->symbol,
            'position' => $currency->position,
            'unit' => $currency->unit,
        ],
    ];
}
