<aside class="sidebar p-3">
    <div class="brand-box mb-4 px-2">
        OfficeIQ Pro
    </div>

    <nav class="nav flex-column">
        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            Dashboard
        </a>

        <a href="{{ route('letters.index') }}" class="nav-link {{ request()->routeIs('letters.*') ? 'active' : '' }}">
            Letters
        </a>

        <a href="{{ route('recent.index') }}" class="nav-link {{ request()->routeIs('recent.*') ? 'active' : '' }}">
            Recent
        </a>

        <a href="{{ route('assets.index') }}" class="nav-link {{ request()->routeIs('assets.*') ? 'active' : '' }}">
            Assets
        </a>

        <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
            Users
        </a>

        <a href="{{ route('settings.index') }}" class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
            Settings
        </a>
    </nav>
</aside>