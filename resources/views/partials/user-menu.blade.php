<!-- Theme toggle: keeps the theme-toggle class that js/theme.js looks for -->
<button type="button" class="icon-btn theme-toggle" aria-pressed="false" aria-label="Toggle dark mode">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
</button>

@auth
    <!-- User menu: <details> opens and closes without JavaScript -->
    <details class="user-menu">
        <summary>
            <span class="avatar" aria-hidden="true">{{ collect(explode(' ', Auth::user()->name))->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->join('') }}</span>
            <span class="user-menu__name">{{ Auth::user()->name }}</span>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </summary>
        <div class="menu">
            <div class="menu__header">
                <strong>{{ Auth::user()->name }}</strong>
                <span class="muted">{{ Auth::user()->email }} &middot; {{ ucfirst(Auth::user()->role) }}</span>
            </div>
            <hr>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Log Out</button>
            </form>
        </div>
    </details>
@else
    <a class="btn btn--primary btn--sm" href="{{ route('login') }}">Log In</a>
@endauth