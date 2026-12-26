{{--
    Theme picker — one card, four skins, saved on the user.

    Rendered from config/themes.php, so adding a fifth theme needs no edit here.
    The choice is stored on app_users.theme by ThemeController, which is why it
    follows the user to every screen and every device instead of living in a
    cookie. Radios preview instantly; nothing is saved until the button is used.
--}}
@php
    $themes = (array) config('themes.themes', []);
    $currentTheme = active_theme();
    $isArabic = app()->getLocale() === 'ar';
@endphp

@if (count($themes) > 1)
    <div class="card mb-4" id="admin-theme-picker">
        <div class="card-header border-0">
            <h5 class="mb-1">{{ $isArabic ? 'مظهر لوحة التحكم' : 'Dashboard theme' }}</h5>
            <p class="text-muted small mb-0">
                {{ $isArabic
                    ? 'اختار الشكل اللي يريحك. الاختيار بيتحفظ على حسابك وبيتبعك في كل صفحة وعلى أي جهاز.'
                    : 'Pick the skin you like reading. The choice is saved on your account and follows you on every screen and device.' }}
            </p>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.theme.update') }}" method="post" class="theme-picker-form">
                @csrf
                <div class="theme-picker-grid">
                    @foreach ($themes as $key => $theme)
                        <label class="theme-option {{ $currentTheme === $key ? 'is-active' : '' }}"
                               data-theme-key="{{ $key }}">
                            <input type="radio" name="theme" value="{{ $key }}"
                                   @checked($currentTheme === $key)>
                            <span class="theme-swatch" aria-hidden="true">
                                @foreach ((array) ($theme['swatch'] ?? []) as $color)
                                    <i style="background: {{ $color }}"></i>
                                @endforeach
                            </span>
                            <span class="theme-name">
                                {{ $isArabic ? ($theme['label_ar'] ?? $key) : ($theme['label_en'] ?? $key) }}
                            </span>
                            <span class="theme-note">
                                {{ $isArabic ? ($theme['note_ar'] ?? '') : ($theme['note_en'] ?? '') }}
                            </span>
                            <span class="theme-tick" aria-hidden="true">
                                <i class="fas fa-check"></i>
                            </span>
                        </label>
                    @endforeach
                </div>
                <div class="d-flex justify-content-end mt-3">
                    <button type="submit" class="btn btn-primary">
                        {{ $isArabic ? 'حفظ المظهر' : 'Save theme' }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('js')
        <script>
            // Preview only. The saved value is the one the form posts, so a
            // mis-click never changes the account and a reload restores it.
            (function () {
                const picker = document.getElementById('admin-theme-picker');
                if (!picker) return;

                picker.querySelectorAll('input[name="theme"]').forEach(function (input) {
                    input.addEventListener('change', function () {
                        document.documentElement.setAttribute('data-theme', input.value);
                        picker.querySelectorAll('.theme-option').forEach(function (option) {
                            option.classList.toggle('is-active', option.dataset.themeKey === input.value);
                        });
                    });
                });
            })();
        </script>
    @endpush
@endif
