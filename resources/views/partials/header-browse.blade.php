<!-- Browse header: public pages and the student's plan -->
<header class="site-header">
    <div class="container site-header__inner">
        <a class="brand" href="/">
            <img src="{{ asset('degree-icon.png') }}" alt="" width="26" height="26">
            Degree Planner
        </a>

        <nav class="nav" aria-label="Main">
            <a href="{{ route('public.programs') }}" aria-current="{{ request()->routeIs('public.programs*') ? 'page' : 'false' }}">Programs</a>
            <a href="{{ route('public.courses') }}" aria-current="{{ request()->routeIs('public.courses*') ? 'page' : 'false' }}">Courses</a>
            <a href="{{ route('public.terms.index') }}" aria-current="{{ request()->routeIs('public.terms*') ? 'page' : 'false' }}">Terms</a>
            <a href="{{ route('public.prereqs') }}" aria-current="{{ request()->routeIs('public.prereqs*') ? 'page' : 'false' }}">Prerequisites</a>

            @auth
                <a href="{{ route('classes') }}" aria-current="{{ request()->routeIs('classes', 'class-details') ? 'page' : 'false' }}">Classes</a>

                @if (auth()->user()->role === 'student')
                    <a href="{{ route('student.dashboard') }}" aria-current="{{ request()->routeIs('student.*') ? 'page' : 'false' }}">My Degree Plan</a>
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