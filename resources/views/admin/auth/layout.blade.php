<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | Mahalakshmi</title>
    @include('partials.favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}">
</head>

<body class="admin-login-page">
    <main class="admin-login-card">
        <img src="{{ asset('/images/logo_final.png') }}" alt="Mahalakshmi" class="admin-login-logo">
        <p class="eyebrow">MAHALAXMI ADMINISTRATION</p>
        <h1>@yield('heading')</h1>
        <p class="admin-login-intro">@yield('intro')</p>

        @if (session('status'))
            <p class="admin-auth-notice admin-auth-notice--success" role="status">{{ session('status') }}</p>
        @endif

        @yield('content')
    </main>

    <script>
        document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
            toggle.addEventListener('click', () => {
                const input = document.getElementById(toggle.dataset.passwordToggle);

                if (!input) {
                    return;
                }

                const shouldShow = input.type === 'password';
                input.type = shouldShow ? 'text' : 'password';
                toggle.textContent = shouldShow ? 'Hide' : 'Show';
                toggle.setAttribute('aria-pressed', String(shouldShow));
            });
        });

        document.querySelectorAll('[data-admin-auth-form]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                const button = form.querySelector('button[type="submit"]');

                if (button?.disabled) {
                    event.preventDefault();
                    return;
                }

                if (button) {
                    button.disabled = true;
                    button.classList.add('is-loading');
                    button.textContent = button.dataset.submitLabel;
                }
            });
        });
    </script>
    @stack('scripts')
</body>

</html>
