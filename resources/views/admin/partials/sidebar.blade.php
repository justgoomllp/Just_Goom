<nav class="sidebar sidebar-offcanvas" id="sidebar">
    <a class="sidebar-brand" href="{{ route('admin.dashboard') }}">
        <span class="sidebar-logo-icon">JG</span>
        <span class="sidebar-logo-text">Just Goom</span>
    </a>
    <ul class="nav">
        <li class="nav-item sidebar-category">
            <p>Menu</p>
        </li>
        @if (!empty($adminModules['dashboard']))
        <li class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                <i class="mdi mdi-view-dashboard-outline menu-icon"></i>
                <span class="menu-title">Dashboard</span>
            </a>
        </li>
        @endif

        @if (!empty($adminModules['categories']) || !empty($adminModules['sub-categories']) || !empty($adminModules['advertisements']))
        <li class="nav-item sidebar-category">
            <p>Pages</p>
        </li>
        @endif
        @if (!empty($adminModules['categories']))
        <li class="nav-item {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
            <a class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}">
                <i class="mdi mdi-shape-outline menu-icon"></i>
                <span class="menu-title">Categories</span>
            </a>
        </li>
        @endif
        @if (!empty($adminModules['sub-categories']))
        <li class="nav-item {{ request()->routeIs('admin.sub-categories.*') ? 'active' : '' }}">
            <a class="nav-link {{ request()->routeIs('admin.sub-categories.*') ? 'active' : '' }}" href="{{ route('admin.sub-categories.index') }}">
                <i class="mdi mdi-file-tree menu-icon"></i>
                <span class="menu-title">Sub Categories</span>
            </a>
        </li>
        @endif
        @if (!empty($adminModules['advertisements']))
        <li class="nav-item {{ request()->routeIs('admin.advertisements.*') ? 'active' : '' }}">
            <a class="nav-link {{ request()->routeIs('admin.advertisements.*') ? 'active' : '' }}" href="{{ route('admin.advertisements.index') }}">
                <i class="mdi mdi-bullhorn-outline menu-icon"></i>
                <span class="menu-title">Advertisements</span>
            </a>
        </li>
        @endif

        @if (!empty($adminModules['users']) || !empty($adminModules['assign-users']) || !empty($adminModules['report-center']) || !empty($adminModules['commission']) || !empty($adminModules['notifications']) || !empty($adminModules['contact-messages']) || !empty($adminModules['settings']))
        <li class="nav-item sidebar-category">
            <p>Components</p>
        </li>
        @endif
        @if (!empty($adminModules['users']))
        <li class="nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
            <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
                <i class="mdi mdi-account-circle-outline menu-icon"></i>
                <span class="menu-title">Users</span>
            </a>
        </li>
        @endif
        @if (!empty($adminModules['assign-users']))
        <li class="nav-item {{ request()->routeIs('admin.assign-users.*') ? 'active' : '' }}">
            <a class="nav-link {{ request()->routeIs('admin.assign-users.*') ? 'active' : '' }}" href="{{ route('admin.assign-users.index') }}">
                <i class="mdi mdi-account-switch menu-icon"></i>
                <span class="menu-title">Assign Agent</span>
            </a>
        </li>
        @endif
        @if (!empty($adminModules['report-center']))
        <li class="nav-item {{ request()->routeIs('admin.report-center.*') ? 'active' : '' }}">
            <a class="nav-link {{ request()->routeIs('admin.report-center.*') ? 'active' : '' }}" href="{{ route('admin.report-center.index') }}">
                <i class="mdi mdi-chart-bar menu-icon"></i>
                <span class="menu-title">Report Center</span>
            </a>
        </li>
        @endif
        @if (!empty($adminModules['commission']))
        @php
            $isCommissionGroup = request()->routeIs('admin.commission.*');
            $isPayoutsRoute = request()->routeIs('admin.commission.payouts.*');
        @endphp
        <li class="nav-item admin-nav-dropdown {{ $isCommissionGroup ? 'active' : '' }}">
            <a class="nav-link admin-nav-dropdown-toggle {{ $isCommissionGroup ? '' : 'collapsed' }}" href="#commissionMenu" role="button" aria-expanded="{{ $isCommissionGroup ? 'true' : 'false' }}" aria-controls="commissionMenu">
                <i class="mdi mdi-percent menu-icon"></i>
                <span class="menu-title">Commission</span>
                <i class="menu-arrow"></i>
            </a>
            <div class="collapse admin-nav-dropdown-menu {{ $isCommissionGroup ? 'show' : '' }}" id="commissionMenu">
                <ul class="nav flex-column sub-menu">
                    <li class="nav-item">
                        <a class="nav-link {{ $isCommissionGroup && ! $isPayoutsRoute ? 'active' : '' }}" href="{{ route('admin.commission.index') }}">Commission Rates</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $isPayoutsRoute ? 'active' : '' }}" href="{{ route('admin.commission.payouts.index') }}">Commission Payouts</a>
                    </li>
                </ul>
            </div>
        </li>
        @endif
        @if (!empty($adminModules['notifications']))
        <li class="nav-item {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}">
            <a class="nav-link {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}" href="{{ route('admin.notifications.index') }}">
                <i class="mdi mdi-bell-outline menu-icon"></i>
                <span class="menu-title">Notifications</span>
            </a>
        </li>
        @endif
        @if (!empty($adminModules['contact-messages']))
        <li class="nav-item {{ request()->routeIs('admin.contact-messages.*') ? 'active' : '' }}">
            <a class="nav-link {{ request()->routeIs('admin.contact-messages.*') ? 'active' : '' }}" href="{{ route('admin.contact-messages.index') }}">
                <i class="mdi mdi-email-outline menu-icon"></i>
                <span class="menu-title">Contact Messages</span>
            </a>
        </li>
        @endif
        @if (!empty($adminModules['settings']))
        <li class="nav-item {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
            <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}">
                <i class="mdi mdi-cog-outline menu-icon"></i>
                <span class="menu-title">Settings</span>
            </a>
        </li>
        @endif
    </ul>
</nav>
