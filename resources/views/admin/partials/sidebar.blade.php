{{-- Mobile backdrop: dims the page and closes the drawer on tap. --}}
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="sidebar" id="sidebar">

    {{-- Brand --}}
    <div class="sidebar-brand">
        <div class="brand-icon" style="background:#fff;padding:3px;overflow:hidden;">
            <img src="{{ asset('images/ua-logo.png') }}" alt="UA Logo" style="width:100%;height:100%;object-fit:contain;border-radius:5px;">
        </div>
        <div class="brand-text">
            <span class="brand-name">{{ $appSettings['system_name'] }}</span>
            <span class="brand-campus">UA - TLMC</span>
        </div>
    </div>

    <div class="sidebar-divider"></div>

    <nav class="sidebar-nav">

        <p class="nav-label">Supplies</p>

        <a href="{{ route('admin.dashboard') }}"
           class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-gauge-high"></i></div>
            <span class="nav-title">Dashboard</span>
        </a>

        <a href="{{ route('admin.inventory.index') }}"
           class="nav-item {{ request()->routeIs('admin.inventory.*') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-boxes"></i></div>
            <span class="nav-title">Inventory</span>
        </a>

        <a href="{{ route('admin.transactions.index') }}"
           class="nav-item {{ request()->routeIs('admin.transactions.*') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-right-left"></i></div>
            <span class="nav-title">Transactions</span>
        </a>

        <div class="sidebar-divider" style="margin:8px 0 6px"></div>
        <p class="nav-label">Procurement</p>

        <a href="{{ route('admin.procurement.index') }}"
           class="nav-item {{ request()->routeIs('admin.procurement.*') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-file-invoice"></i></div>
            <span class="nav-title">Procurement</span>
            @php
                // Pending PPMPs, purchase requests, activity designs, POs and RIS, plus
                // deliveries CCIS rejected (waiting to be redelivered).
                $procPending = \App\Models\ItemRequest::where('status', 'pending')->count()
                             + \App\Models\Ppmp::where('status', 'submitted')->count()
                             + \App\Models\Activity::where('status', 'pending')->count()
                             + \App\Models\PurchaseOrder::where('status', 'pending')->count()
                             + \App\Models\Ris::where('status', 'pending')->count()
                             + \App\Models\Iar::where('status', 'rejected')->count();
            @endphp
            @if($procPending > 0)
            <span style="margin-left:auto;background:#DC2626;color:#fff;font-size:10px;font-weight:700;padding:2px 6px;border-radius:10px;line-height:1.4">
                {{ $procPending }}
            </span>
            @endif
        </a>

        <div class="sidebar-divider" style="margin:8px 0 6px"></div>
        <p class="nav-label">Records and account</p>

        <a href="{{ route('admin.reports.index') }}"
           class="nav-item {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-chart-bar"></i></div>
            <span class="nav-title">Reports</span>
        </a>

        <a href="{{ route('admin.activity-log.index') }}"
           class="nav-item {{ request()->routeIs('admin.activity-log.*') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-list-check"></i></div>
            <span class="nav-title">Activity Log</span>
        </a>

        <a href="{{ route('admin.users.index') }}"
           class="nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-users"></i></div>
            <span class="nav-title">Users</span>
        </a>

        <a href="{{ route('admin.settings.index') }}"
           class="nav-item {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-gear"></i></div>
            <span class="nav-title">Settings</span>
        </a>

        <a href="{{ route('admin.profile.index') }}"
           class="nav-item {{ request()->routeIs('admin.profile.*') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-user-gear"></i></div>
            <span class="nav-title">Profile</span>
        </a>

        <a href="{{ route('admin.guide') }}"
           class="nav-item {{ request()->routeIs('admin.guide') ? 'active' : '' }}">
            <div class="nav-icon"><i class="fas fa-circle-question"></i></div>
            <span class="nav-title">User Guide</span>
        </a>

    </nav>

    {{-- Footer --}}
    <div class="sidebar-footer">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-logout">
                <i class="fas fa-right-from-bracket"></i> Logout
            </button>
        </form>
    </div>

</aside>

@include('partials.tab-bar', [
    'tabs' => [
        ['admin.dashboard', 'admin.dashboard', 'fa-gauge-high', 'Dashboard', 0],
        ['admin.inventory.index', 'admin.inventory.*', 'fa-boxes', 'Inventory', 0],
        ['admin.procurement.index', 'admin.procurement.*', 'fa-file-invoice', 'Procurement', $procPending],
        ['admin.transactions.index', 'admin.transactions.*', 'fa-right-left', 'Transactions', 0],
    ],
    'more' => ['admin.reports.*', 'admin.activity-log.*', 'admin.users.*', 'admin.settings.*', 'admin.profile.*', 'admin.guide'],
])
