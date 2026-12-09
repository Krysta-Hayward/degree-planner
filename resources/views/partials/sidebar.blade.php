<!-- Sidebar: grouped links for admins and advisors -->
<nav class="sidebar" aria-label="{{ ucfirst(auth()->user()->role) }}">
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
</nav>