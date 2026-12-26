<!DOCTYPE html>
{{-- data-theme picks the skin (config/themes.php + public/assets/css/themes.css).
     data-ap-theme (light/dark) is layered on top of it by ap-theme.js. --}}
@php($activeTheme = active_theme())
@if (app()->getLocale() == 'ar')
<html lang="ar" dir="rtl" data-theme="{{ $activeTheme }}">
@else
<html lang="en" dir="auto" data-theme="{{ $activeTheme }}">
@endif
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title') @yield('title') | @endif {{ get_option('general')['title'] ?? config('app.name') }}</title>
    @include('layouts.partials.css')
</head>
<body class="ap-theme">

<!-- Side Bar Start -->
@include('layouts.partials.side-bar')
<!-- Side Bar End -->
<div class="section-container">
    <!-- header start -->
    @include('layouts.partials.header')
    <!-- header end -->
    <!-- erp-state-overview-section start -->
    @yield('main_content')
    @include('layouts.partials.footer')
    <!-- erp-state-overview-section end -->
    @stack('modal')
</div>

@include('layouts.partials.script')
</body>
</html>
