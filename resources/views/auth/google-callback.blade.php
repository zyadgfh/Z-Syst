<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Signing you in') }}</title>
</head>
<body>
    <p id="zs-status">{{ __('Signing you in…') }}</p>

    <script>
        (function () {
            var status = document.getElementById('zs-status');
            var fragment = new URLSearchParams(window.location.hash.replace(/^#/, ''));
            var query = new URLSearchParams(window.location.search);
            var token = fragment.get('access_token');
            var error = fragment.get('error_description') || query.get('error_description');

            if (!token) {
                status.textContent = error || @json(__('That sign-in did not complete. Please try again.'));
                return;
            }

            fetch(@json(route('auth.supabase')), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({ access_token: token })
            }).then(function (response) {
                return response.json();
            }).then(function (data) {
                if (data && data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }
                status.textContent = @json(__('That sign-in could not be verified.'));
            }).catch(function () {
                status.textContent = @json(__('That sign-in could not be verified.'));
            });
        })();
    </script>
</body>
</html>
