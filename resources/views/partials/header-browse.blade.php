<!-- Browse header: public pages and the student's plan -->
<header class="site-header">
    <div class="container site-header__inner">
        <a class="brand" href="/">
            <img src="{{ asset('degree-icon.png') }}" alt="" width="26" height="26">
            <span class="brand__name">Degree Planner</span>
        </a>

        <!-- Phone menu button: opens the main links -->
        <button type="button" class="nav-toggle" aria-expanded="false" aria-controls="main-nav">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            Menu
        </button>

        <nav class="nav" id="main-nav" aria-label="Main">
            <a href="{{ route('public.programs') }}" aria-current="{{ request()->routeIs('public.programs*') ? 'page' : 'false' }}">Programs</a>
            <a href="{{ route('public.courses') }}" aria-current="{{ request()->routeIs('public.courses*') ? 'page' : 'false' }}">Courses</a>
            <a href="{{ route('public.terms.index') }}" aria-current="{{ request()->routeIs('public.terms*') ? 'page' : 'false' }}">Terms</a>
            <a href="{{ route('public.prereqs') }}" aria-current="{{ request()->routeIs('public.prereqs*') ? 'page' : 'false' }}">Prerequisites</a>

            @auth
                <a href="{{ route('classes') }}" aria-current="{{ request()->routeIs('classes', 'class-details') ? 'page' : 'false' }}">Classes</a>

                @if (auth()->user()->role === 'student')
                    <a href="{{ route('student.dashboard') }}" aria-current="{{ request()->routeIs('student.*') ? 'page' : 'false' }}">My Degree Plan</a>
                @endif

                <!-- Phones: the dashboard button moves into the menu -->
                @if (auth()->user()->role === 'admin')
                    <a class="nav__phone-only" href="{{ route('admin.dashboard') }}">Admin Dashboard</a>
                @elseif (auth()->user()->role === 'advisor')
                    <a class="nav__phone-only" href="{{ route('advisor.dashboard') }}">Advisor Dashboard</a>
                @endif
            @endauth
        </nav>

        <div class="header-actions">
            @auth
                @if (auth()->user()->role === 'admin')
                    <a class="btn btn--ghost btn--sm" href="{{ route('admin.dashboard') }}">Admin Dashboard</a>
                @elseif (auth()->user()->role === 'advisor')
                    <a class="btn btn--ghost btn--sm" href="{{ route('advisor.dashboard') }}">Advisor Dashboard</a>
                @endif
            @endauth

            @include('partials.user-menu')
        </div>
    </div>
</header>

<script>
    // Phone menus (main links and the admin/advisor sidebar): open and close on tap
    if (!window.phoneMenusReady) {
        window.phoneMenusReady = true;

        document.addEventListener('click', event => {
            const toggle = event.target.closest('.nav-toggle, .sidebar__toggle');
            if (!toggle) return;

            // The header button on admin/advisor pages opens the sidebar
            const box = toggle.dataset.menuTarget
                ? document.querySelector(toggle.dataset.menuTarget)
                : toggle.closest('.site-header, .sidebar');
            if (!box) return;

            const isOpen = toggle.getAttribute('aria-expanded') === 'true';

            toggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
            box.classList.toggle(box.classList.contains('sidebar') ? 'sidebar--open' : 'site-header--open', !isOpen);
        });
    }
</script>