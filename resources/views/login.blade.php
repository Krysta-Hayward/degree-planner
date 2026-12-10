<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Login - Degree Planner</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/nav.css') }}?v={{ filemtime(public_path('css/nav.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}?v={{ filemtime(public_path('css/login.css')) }}">
    <script src="{{ asset('js/theme.js') }}"></script>
</head>

<body class="auth-body">
    <!-- Header: logo, Home and the theme toggle -->
    <header class="site-header">
        <div class="container site-header__inner">
            <a class="brand" href="/">
                <img src="{{ asset('degree-icon.png') }}" alt="" width="26" height="26">
                <span class="brand__name">Degree Planner</span>
            </a>

            <div class="header-actions">
                <a href="/" class="btn btn--ghost btn--sm">Home</a>

                <!-- Theme toggle: keeps the theme-toggle class that js/theme.js looks for -->
                <button type="button" class="icon-btn theme-toggle" aria-pressed="false" aria-label="Toggle dark mode">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                </button>
            </div>
        </div>
    </header>

    <main class="auth-main">
        <!-- Login card -->
        <section class="auth-card" aria-labelledby="login-title">
            <div class="auth-card__head">
                <img class="auth-card__logo" src="{{ asset('degree-icon.png') }}" alt="" width="56" height="56">
                <h1 id="login-title">Account Login</h1>
                <p>Log in to plan your degree.</p>
            </div>

            <!-- Login errors -->
            @if ($errors->any())
                <p class="auth-alert" role="alert">{{ $errors->first() }}</p>
            @endif

            <form method="POST" action="{{ route('login') }}" class="auth-form">
                @csrf

                <div class="auth-field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                        autocomplete="username" placeholder="name@example.com" required autofocus>
                </div>

                <div class="auth-field">
                    <label for="password">Password</label>
                    <div class="auth-password">
                        <input type="password" id="password" name="password" autocomplete="current-password" required>
                        <button type="button" class="auth-password__toggle" aria-controls="password" aria-pressed="false">Show</button>
                    </div>
                </div>

                <button type="submit" class="auth-submit">Log In</button>
            </form>

            <!-- New user -->
            <div class="auth-footer">
                <p>New User?</p>
                <button type="button" class="auth-secondary">Sign Up</button>
            </div>
        </section>
    </main>

    <script>
        // Show or hide the password
        document.querySelector('.auth-password__toggle').addEventListener('click', function () {
            const input = document.getElementById('password');
            const showing = input.type === 'text';

            input.type = showing ? 'password' : 'text';
            this.textContent = showing ? 'Show' : 'Hide';
            this.setAttribute('aria-pressed', showing ? 'false' : 'true');
        });
    </script>
</body>

</html>