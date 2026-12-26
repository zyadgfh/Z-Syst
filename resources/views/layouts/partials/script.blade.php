{{-- Display preferences (config/display.php): the month names and the currency
     unit the server is rendering, published once so a chart drawn in the browser
     can never disagree with the page around it. --}}
<script>
    window.ZSystDisplay = @json(display_js_payload());
</script>
<script src="{{ asset('assets/js/jquery-3.7.1.min.js') }}"></script>
<script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/js/theme.js') }}"></script>
{{-- jquery confirm --}}
<script src="{{asset('assets/plugins/jquery-confirm/jquery-confirm.min.js')}}"></script>
{{-- jquery validation --}}
<script src="{{asset('assets/plugins/jquery-validation/jquery.validate.min.js')}}"></script>
{{-- Custom --}}
<script src="{{ asset('assets/plugins/validation-setup/validation-setup.js') }}"></script>
<script src="{{ asset('assets/plugins/custom/notification.js') }}"></script>
<script src="{{ asset('assets/plugins/custom/form.js') }}"></script>
{{-- Status --}}
<script src="{{ asset('assets/js/custom-ajax.js') }}"></script>
{{-- Toaster --}}
<script src="{{ asset('assets/js/toastr.min.js') }}"></script>
{{-- GSAP 3.15.1 — vendored locally because this app has no runtime bundler and the
     CSP (app/Http/Middleware/SecurityHeaders.php) blocks cdnjs.cloudflare.com.
     Core + ScrollTrigger are global; Flip/ScrollToPlugin are opt-in per page.
     See public/assets/js/vendor/gsap/README.md --}}
<script src="{{ asset('assets/js/vendor/gsap/gsap.min.js') }}"></script>
<script src="{{ asset('assets/js/vendor/gsap/ScrollTrigger.min.js') }}"></script>
{{-- registers ScrollTrigger once, sets project defaults, exposes window.zsMotion.
     No jQuery dependency; safe on any page. Performs no animation by itself. --}}
<script src="{{ asset('assets/js/zs-motion.js') }}"></script>
<script src="{{ asset('assets/js/custom/custom.js') }}"></script>
<script src="{{ asset('assets/js/apexcharts.min.js') }}"></script>


@stack('js')

@stack('modal-view')

{{-- Toaster Message --}}
@if(Session::has('message'))
    <script>
        toastr.success( "{{ Session::get('message') }}");
    </script>
@endif
@if(Session::has('error'))
    <script>
        toastr.error( "{{ Session::get('error') }}");
    </script>
@endif
@if($errors->any())
<script>
    toastr.warning('Error some occurs!');
</script>
@endif
{{-- Apple design layer (admin): theme, live strip, POS keys, offline queue --}}
<script src="{{ asset('assets/js/ap-theme.js') }}" defer></script>
<script src="{{ asset('assets/js/ap-live.js') }}" defer></script>
<script src="{{ asset('assets/js/pos-keys.js') }}" defer></script>
<script src="{{ asset('assets/js/pos-offline.js') }}" defer></script>
@if (auth()->check() && auth()->user()?->business_id)
<meta name="api-token" content="{{ request()->session()->get('api_token') ?? '' }}">
@endif
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('{{ asset("sw.js") }}').catch(function () {});
        });
    }
</script>
