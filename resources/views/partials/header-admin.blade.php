<!-- Slim header: admin and advisor areas -->
<header class="site-header">
    <div class="site-header__inner site-header__inner--slim">
        <a class="brand" href="{{ auth()->user()->role === 'admin' ? route('admin.dashboard') : route('advisor.dashboard') }}">
            <img src="{{ asset('degree-icon.png') }}" alt="" width="26" height="26">
            <span class="brand__name">Degree Planner</span>
            <span class="brand__tag">{{ ucfirst(auth()->user()->role) }}</span>
        </a>

        <a class="view-site" href="/" aria-label="View site">
            <span class="view-site__text">View site</span>
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>

        <!-- Phone menu button: opens the sidebar links -->
        <button type="button" class="nav-toggle" aria-expanded="false" aria-controls="sidebar-links" data-menu-target=".sidebar">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            <span class="nav-toggle__text">Menu</span>
        </button>

        <div class="header-actions">
            @include('partials.user-menu')
        </div>
    </div>
</header>