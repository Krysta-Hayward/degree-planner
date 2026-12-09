<!-- Slim header: admin and advisor areas -->
<header class="site-header">
    <div class="site-header__inner site-header__inner--slim">
        <a class="brand" href="{{ auth()->user()->role === 'admin' ? route('admin.dashboard') : route('advisor.dashboard') }}">
            <img src="{{ asset('degree-icon.png') }}" alt="" width="26" height="26">
            Degree Planner
            <span class="brand__tag">{{ ucfirst(auth()->user()->role) }}</span>
        </a>

        <a class="view-site" href="/">
            View site
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>

        <div class="header-actions">
            @include('partials.user-menu')
        </div>
    </div>
</header>