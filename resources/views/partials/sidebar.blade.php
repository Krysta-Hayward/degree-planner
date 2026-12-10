<!-- Sidebar: grouped links for admins and advisors -->
<nav class="sidebar" aria-label="{{ ucfirst(auth()->user()->role) }}">
    <!-- Phone menu button: opens the links -->
    <button type="button" class="sidebar__toggle" aria-expanded="false" aria-controls="sidebar-links">
        <svg class="sidebar__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        Menu
    </button>

    <div class="sidebar__links" id="sidebar-links">
        @if (auth()->user()->role === 'admin')
            <!-- Admin links -->
            <div class="sidebar__group">
                <p class="sidebar__title">Overview</p>
                <a href="{{ route('admin.dashboard') }}" aria-current="{{ request()->routeIs('admin.dashboard') ? 'page' : 'false' }}">Dashboard</a>
                <a href="{{ route('admin.data') }}" aria-current="{{ request()->routeIs('admin.data') ? 'page' : 'false' }}">Database Overview</a>
            </div>

            <div class="sidebar__group">
                <p class="sidebar__title">People</p>
                <a href="{{ route('admin.users') }}" aria-current="{{ request()->routeIs('admin.users*') ? 'page' : 'false' }}">Users</a>
                <a href="{{ route('admin.advisors') }}" aria-current="{{ request()->routeIs('admin.advisors*') ? 'page' : 'false' }}">Advisors</a>
                <a href="{{ route('admin.students') }}" aria-current="{{ request()->routeIs('admin.students*') ? 'page' : 'false' }}">Students</a>
            </div>

            <div class="sidebar__group">
                <p class="sidebar__title">Catalog</p>
                <a href="{{ route('admin.programs.index') }}" aria-current="{{ request()->routeIs('admin.programs.*') ? 'page' : 'false' }}">Programs</a>
                <a href="{{ route('admin.courses.index') }}" aria-current="{{ request()->routeIs('admin.courses.*') ? 'page' : 'false' }}">Courses</a>
                <a href="{{ route('admin.prereqs.index') }}" aria-current="{{ request()->routeIs('admin.prereqs.*') ? 'page' : 'false' }}">Prerequisites</a>
                <a href="{{ route('admin.terms.index') }}" aria-current="{{ request()->routeIs('admin.terms.*') ? 'page' : 'false' }}">Terms</a>
            </div>

            <div class="sidebar__group">
                <p class="sidebar__title">Planning</p>
                <a href="{{ route('admin.plans') }}" aria-current="{{ request()->routeIs('admin.plans*') ? 'page' : 'false' }}">Plans</a>
                <a href="{{ route('admin.classrooms.index') }}" aria-current="{{ request()->routeIs('admin.classrooms.*') ? 'page' : 'false' }}">Classrooms</a>
            </div>
        @elseif (auth()->user()->role === 'advisor')
            <!-- Advisor links -->
            <div class="sidebar__group">
                <p class="sidebar__title">Overview</p>
                <a href="{{ route('advisor.dashboard') }}" aria-current="{{ request()->routeIs('advisor.dashboard') ? 'page' : 'false' }}">Dashboard</a>
            </div>

            <div class="sidebar__group">
                <p class="sidebar__title">Students</p>
                <a href="{{ route('advisor.students.index') }}" aria-current="{{ request()->routeIs('advisor.students.*') ? 'page' : 'false' }}">My Students</a>
                <a href="{{ route('advisor.attention.index') }}" aria-current="{{ request()->routeIs('advisor.attention.*') ? 'page' : 'false' }}">Needs Attention</a>
            </div>

            <div class="sidebar__group">
                <p class="sidebar__title">Reviews</p>
                <a href="{{ route('advisor.plans.index') }}" aria-current="{{ request()->routeIs('advisor.plans.*') ? 'page' : 'false' }}">Plan Reviews</a>
            </div>
        @endif
    </div>
</nav>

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