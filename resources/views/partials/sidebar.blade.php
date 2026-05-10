<aside class="sidebar" id="sidebar">

    {{-- Brand --}}
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="fas fa-boxes-stacked"></i></div>
        <div class="brand-text">
            <span class="brand-name">Supply Office</span>
            <span class="brand-campus">UA - TLMC</span>
        </div>
    </div>

    <div class="sidebar-divider"></div>
    <p class="nav-label">MAIN MENU</p>

    <nav class="sidebar-nav">

        {{-- Admin only --}}
        @if(Auth::user()->isAdmin())
        <a href="{{ route('admin.dashboard') }}"
           class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-gauge-high"></i></div>
            <span class="nav-title">Dashboard</span>
        </a>

        <a href="{{ route('admin.inventory.index') }}"
           class="nav-item {{ request()->routeIs('admin.inventory*') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-boxes"></i></div>
            <span class="nav-title">Inventory</span>
        </a>

        <a href="{{ route('admin.transactions.index') }}"
           class="nav-item {{ request()->routeIs('admin.transactions*') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-right-left"></i></div>
            <span class="nav-title">Transactions</span>
        </a>

        <a href="{{ route('admin.suppliers.index') }}"
           class="nav-item {{ request()->routeIs('admin.suppliers*') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-truck"></i></div>
            <span class="nav-title">Suppliers</span>
        </a>

        <a href="{{ route('admin.departments.index') }}"
           class="nav-item {{ request()->routeIs('admin.departments*') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-building"></i></div>
            <span class="nav-title">Departments</span>
        </a>
        @endif

        <div class="sidebar-divider" style="margin:8px 0 6px;"></div>
        <p class="nav-label">PROCUREMENT</p>

        <a href="{{ route('admin.ppmp.index') }}"
           class="nav-item {{ request()->routeIs('admin.ppmp*') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-file-lines"></i></div>
            <span class="nav-title">PPMP</span>
        </a>

        <a href="{{ route('admin.pr.index') }}"
           class="nav-item {{ request()->routeIs('admin.pr.index') || request()->routeIs('admin.pr.approve') || request()->routeIs('admin.pr.reject') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-file-invoice"></i></div>
            <span class="nav-title">Purchase Request</span>
        </a>

        <a href="{{ route('admin.po.index') }}"
           class="nav-item {{ request()->routeIs('admin.po*') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-file-contract"></i></div>
            <span class="nav-title">Purchase Order</span>
        </a>

        <a href="{{ route('admin.iar.index') }}"
           class="nav-item {{ request()->routeIs('admin.iar*') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-clipboard-list"></i></div>
            <span class="nav-title">IAR</span>
        </a>

        <a href="{{ route('admin.ris.index') }}"
           class="nav-item {{ request()->routeIs('admin.ris*') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-file-signature"></i></div>
            <span class="nav-title">RIS</span>
        </a>

        <div class="sidebar-divider" style="margin:8px 0 6px;"></div>
        <p class="nav-label">REPORTS & ACCOUNT</p>

        {{-- Admin only --}}
        @if(Auth::user()->isAdmin())
        <a href="{{ route('admin.reports.index') }}"
           class="nav-item {{ request()->routeIs('admin.reports*') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-chart-bar"></i></div>
            <span class="nav-title">Reports</span>
        </a>

        <a href="{{ route('admin.settings.index') }}"
           class="nav-item {{ request()->routeIs('admin.settings*') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-gear"></i></div>
            <span class="nav-title">Settings</span>
        </a>
        @endif

        <a href="{{ route('admin.profile.index') }}"
           class="nav-item {{ request()->routeIs('admin.profile*') && !request()->routeIs('admin.pr*') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-user-gear"></i></div>
            <span class="nav-title">Profile</span>
        </a>

    {{-- User + Logout --}}
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="su-avatar"><i class="fas fa-user"></i></div>
            <div class="su-info">
                <span class="su-name">{{ Auth::user()->name }}</span>
                <span class="su-role">{{ ucfirst(Auth::user()->role) }}</span>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-logout">
                <i class="fas fa-right-from-bracket"></i>
                <span>Log Out</span>
            </button>
        </form>
    </div>

</aside>