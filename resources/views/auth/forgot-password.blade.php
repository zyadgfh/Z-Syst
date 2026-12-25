@extends('layouts.auth.app', [
    'title' => __('Forget Password')
])

@section('main_content')
<div class="footer">
    <div class="footer-logo w-100 mx-4">
        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="Z-Syst Logo">
    </div>
    <div class="mybazar-login-section">
        <div class="mybazar-login-avatar">
            <img src="{{ asset('assets/images/login/login.png') }}" alt="">
        </div>
        <div class="mybazar-login-wrapper">
            <div class="login-wrapper">
                <div class="login-header">
                    <h4>{{ config('app.name', 'Z-Syst') }}</h4>
                </div>
                <div class="login-body w-100">
                    <h2>{{ __('Forgot Password') }}</h2>
                    <h6>{{ __('Enter the email address associated with your account') }}</h6>
                    <form method="POST" action="{{ route('password.email') }}" class="ajaxform">
                        @csrf
                        <div class="input-group">
                            <span><img src="{{ asset('assets/images/icons/envelope.png') }}" alt="img"></span>
                            <input type="email" name="email" class="form-control" placeholder="{{ __('Enter your Email') }}">
                        </div>

                        {{-- GoTrue puts /recover behind the same CAPTCHA middleware as
                             /token: with CAPTCHA protection on, a recovery request
                             without a verified token is refused and no email is sent. --}}
                        @if (config('supabase.captcha.enabled'))
                            <div class="form-group mb-3">
                                <input type="hidden" name="captcha_token" id="forgot_captcha_token" value="{{ old('captcha_token') }}">
                                <div class="h-captcha"
                                     data-sitekey="{{ config('supabase.captcha.site_key') }}"
                                     data-callback="zsystForgotCaptchaDone"
                                     data-expired-callback="zsystForgotCaptchaExpired"></div>
                                @error('captcha_token')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <script src="https://js.hcaptcha.com/1/api.js" async defer></script>
                                <script>
                                    function zsystForgotCaptchaDone(token) {
                                        document.getElementById('forgot_captcha_token').value = token;
                                    }

                                    function zsystForgotCaptchaExpired() {
                                        document.getElementById('forgot_captcha_token').value = '';
                                    }

                                    // Tokens are single-use: after a failed attempt the
                                    // widget must be reset or the next submit is refused.
                                    document.addEventListener('DOMContentLoaded', function () {
                                        var form = document.querySelector('form.ajaxform');
                                        if (form) {
                                            form.addEventListener('submit', function () {
                                                setTimeout(function () {
                                                    try { if (window.hcaptcha) hcaptcha.reset(); } catch (e) {}
                                                }, 0);
                                            });
                                        }
                                    });
                                </script>
                            </div>
                        @endif

                        <button type="submit" class="btn login-btn submit-btn">{{ __('Continue') }}</button>
                    </form>
                    <div class="back-to-login">
                        <img src="{{ asset('assets/images/user-img/user.png') }}" alt="img">
                        <a href="{{ route('login') }}">{{ __('Back to Login') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
