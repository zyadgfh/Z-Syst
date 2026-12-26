{{--
    Display preferences — month-name language and currency.

    The sibling of the theme picker: per-user, stored on app_users by
    DisplayPreferenceController, so the choice follows the user to every screen
    and device instead of living in a cookie. Everything it offers comes from
    config/display.php; nothing here decides a month name or a symbol itself.

    The first option of every field is "automatic", which is stored as NULL:
    months follow the interface language, money follows the default currency
    row. An account that never touches this form renders exactly as it did
    before the setting existed.
--}}
@php
    $isArabic = app()->getLocale() === 'ar';

    $monthLanguages = (array) config('display.month.languages', []);
    $currentLanguage = display_month_language();

    $presets = (array) config('display.currency.presets', []);
    $currentCurrency = display_currency();
    $defaultCurrency = default_currency();

    // What "automatic" resolves to right now, so the option can say it instead
    // of leaving the user to guess.
    $automaticCurrency = (object) [
        'code' => (string) ($defaultCurrency->code ?? ''),
        'symbol' => (string) ($defaultCurrency->symbol ?? ''),
        'position' => ($defaultCurrency->position ?? 'left') === 'right' ? 'right' : 'left',
        'unit' => 'symbol',
    ];

    $monthPreviewMap = [
        'ar' => (array) config('display.month.names.ar.long', []),
        'en' => (array) config('display.month.names.en.long', []),
    ];

    $sampleAmount = 1234.5;
@endphp

<div class="card mb-4" id="admin-display-picker">
    <div class="card-header border-0">
        <h5 class="mb-1">{{ $isArabic ? 'أسماء الشهور والعملة' : 'Month names and currency' }}</h5>
        <p class="text-muted small mb-0">
            {{ $isArabic
                ? 'إعداد شخصي لحسابك: بيتحفظ على حسابك وبيتبعك في كل صفحة وعلى أي جهاز. الاختيار التلقائي بيسيب كل حاجة زي ما هي دلوقتي.'
                : 'A personal setting on your account: it follows you on every screen and device. Automatic leaves everything exactly as it is today.' }}
        </p>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.display.update') }}" method="post" class="display-picker-form" id="admin-display-form">
            @csrf

            <div class="row">
                <div class="col-lg-6 mb-3">
                    <label class="form-label" for="display-month-language">
                        {{ $isArabic ? 'لغة أسماء الشهور' : 'Month-name language' }}
                    </label>
                    <select name="month_language" id="display-month-language" class="form-control">
                        <option value="" @selected(! in_array(display_preference_user()?->month_language, array_keys($monthLanguages), true))>
                            {{ $isArabic ? 'تلقائي (يتبع لغة الواجهة)' : 'Automatic (follows the interface language)' }}
                        </option>
                        @foreach ($monthLanguages as $key => $language)
                            <option value="{{ $key }}" @selected(display_preference_user()?->month_language === $key)>
                                {{ $isArabic ? ($language['label_ar'] ?? $key) : ($language['label_en'] ?? $key) }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted d-block mt-2">
                        {{ $isArabic ? 'معاينة:' : 'Preview:' }}
                        <span id="display-month-preview">
                            {{ implode(' · ', array_slice(display_month_names('long'), 0, 4)) }}
                        </span>
                    </small>
                </div>

                <div class="col-lg-6 mb-3">
                    <label class="form-label" for="display-currency-code">
                        {{ $isArabic ? 'العملة' : 'Currency' }}
                    </label>
                    <select name="currency_code" id="display-currency-code" class="form-control">
                        <option value="" @selected(! array_key_exists((string) display_preference_user()?->currency_code, $presets))>
                            {{ $isArabic
                                ? 'تلقائي (عملة التطبيق: '.$automaticCurrency->code.' / '.$automaticCurrency->symbol.')'
                                : 'Automatic (app currency: '.$automaticCurrency->code.' / '.$automaticCurrency->symbol.')' }}
                        </option>
                        @foreach ($presets as $code => $preset)
                            <option value="{{ $code }}" @selected(display_preference_user()?->currency_code === $code)>
                                {{ $code }} / {{ $preset['symbol'] ?? '' }}
                                — {{ $isArabic ? ($preset['label_ar'] ?? $code) : ($preset['label_en'] ?? $code) }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted d-block mt-2">
                        {{ $isArabic
                            ? 'العرض بس: الأرقام مش بتتحول، بس شكل العملة اللي بتتكتب.'
                            : 'Display only: amounts are not converted, only how the currency is written.' }}
                    </small>
                </div>

                <div class="col-lg-6 mb-3">
                    <label class="form-label" for="display-currency-position">
                        {{ $isArabic ? 'مكان العملة' : 'Currency position' }}
                    </label>
                    <select name="currency_position" id="display-currency-position" class="form-control">
                        <option value="" @selected(! in_array(display_preference_user()?->currency_position, ['left', 'right'], true))>
                            {{ $isArabic ? 'تلقائي' : 'Automatic' }}
                        </option>
                        <option value="left" @selected(display_preference_user()?->currency_position === 'left')>
                            {{ $isArabic ? 'قبل الرقم' : 'Before the amount' }}
                        </option>
                        <option value="right" @selected(display_preference_user()?->currency_position === 'right')>
                            {{ $isArabic ? 'بعد الرقم' : 'After the amount' }}
                        </option>
                    </select>
                </div>

                <div class="col-lg-6 mb-3">
                    <label class="form-label" for="display-currency-unit">
                        {{ $isArabic ? 'شكل العملة' : 'Currency written as' }}
                    </label>
                    <select name="currency_unit" id="display-currency-unit" class="form-control">
                        <option value="" @selected(! in_array(display_preference_user()?->currency_unit, ['symbol', 'code'], true))>
                            {{ $isArabic ? 'تلقائي (الرمز)' : 'Automatic (symbol)' }}
                        </option>
                        <option value="symbol" @selected(display_preference_user()?->currency_unit === 'symbol')>
                            {{ $isArabic ? 'الرمز (ج.م)' : 'Symbol (ج.م)' }}
                        </option>
                        <option value="code" @selected(display_preference_user()?->currency_unit === 'code')>
                            {{ $isArabic ? 'الكود (EGP)' : 'Code (EGP)' }}
                        </option>
                    </select>
                    <small class="text-muted d-block mt-2">
                        {{ $isArabic ? 'مثال:' : 'Example:' }}
                        <span id="display-currency-preview" dir="auto">{{ currency_format($sampleAmount) }}</span>
                    </small>
                </div>
            </div>

            <div class="d-flex justify-content-end mt-2">
                <button type="submit" class="btn btn-primary">
                    {{ $isArabic ? 'حفظ الإعدادات' : 'Save preferences' }}
                </button>
            </div>
        </form>
    </div>

    @push('js')
        <script>
            // Preview only, and it mirrors currency_format() exactly: the unit
            // goes before or after the amount with no space for a symbol and one
            // for a code. Nothing is saved until the button is used.
            (function () {
                const form = document.getElementById('admin-display-form');
                if (!form) return;

                const presets = @json($presets);
                const automatic = @json($automaticCurrency);
                const monthNames = @json($monthPreviewMap);
                const interfaceLanguage = @json($currentLanguage);
                const sample = 1234.50;

                const codeSelect = form.querySelector('[name="currency_code"]');
                const positionSelect = form.querySelector('[name="currency_position"]');
                const unitSelect = form.querySelector('[name="currency_unit"]');
                const languageSelect = form.querySelector('[name="month_language"]');
                const currencyOut = document.getElementById('display-currency-preview');
                const monthOut = document.getElementById('display-month-preview');

                function renderCurrency() {
                    const code = codeSelect.value;
                    const preset = presets[code] || null;
                    const effective = preset
                        ? { code: code, symbol: preset.symbol, position: preset.position, unit: 'symbol' }
                        : automatic;

                    const position = positionSelect.value || effective.position;
                    const unit = unitSelect.value || effective.unit;
                    const amount = sample.toFixed(2);
                    const text = unit === 'code' ? effective.code : effective.symbol;

                    currencyOut.textContent = position === 'right'
                        ? (unit === 'code' ? amount + ' ' + text : amount + text)
                        : (unit === 'code' ? text + ' ' + amount : text + amount);
                }

                function renderMonths() {
                    const language = languageSelect.value || interfaceLanguage;
                    const names = monthNames[language] || monthNames.en;
                    monthOut.textContent = Object.keys(names).slice(0, 4).map(k => names[k]).join(' · ');
                }

                [codeSelect, positionSelect, unitSelect].forEach(el => el.addEventListener('change', renderCurrency));
                languageSelect.addEventListener('change', renderMonths);
            })();
        </script>
    @endpush
</div>
