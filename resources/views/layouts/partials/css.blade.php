
<link rel="shortcut icon" type="image/x-icon" href="{{ asset(get_option('general')['favicon'] ?? 'assets/images/logo/logo.png')}}">
<!-- Bootstrap -->
<link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
<!-- Fontawesome -->
<link rel="stylesheet" href="{{ asset('assets/fonts/fontawesome/css/fontawesome-all.min.css') }}">
{{-- jquery-confirm --}}
<link rel="stylesheet" href="{{ asset('assets/plugins/jquery-confirm/jquery-confirm.min.css') }}">

<!-- Lily -->
<link rel="stylesheet" href="{{ asset('assets/css/lity.css') }}">
<!-- Style -->
<link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/custom.css') }}">
<!-- Toaster -->
<link rel="stylesheet" href="{{ asset('assets/css/toastr.min.css') }}">
<!-- ApexChart -->
<link rel="stylesheet" href="{{ asset('assets/css/apexcharts.css') }}">

<!-- Design System -->
<link rel="stylesheet" href="{{ asset('css/design-system.css') }}">

@stack('css')

@if (app()->getLocale() == 'ar')
<link rel="stylesheet" href="{{ asset('assets/css/arabic.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/bootstrap.rtl.min.css') }}">
@endif
<!-- Apple design layer (admin) -->
<link rel="stylesheet" href="{{ asset('assets/css/apple.css') }}">
<!-- Apple design layer (admin components: cards, tables, pills, sheets) -->
<link rel="stylesheet" href="{{ asset('assets/css/apple-admin.css') }}">

<!-- Admin skins. Last on purpose: a theme overrides the layers above it, and it
     has to beat the !important rules in arabic.css for RTL to follow the skin.
     Contract + how to add a fifth theme: public/assets/css/themes.css. -->
<link rel="stylesheet" href="{{ asset('assets/css/themes.css') }}">
