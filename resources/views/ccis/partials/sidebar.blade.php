{{-- Mobile backdrop: dims the page and closes the drawer on tap. --}}
<div class="ccis-sidebar-overlay" id="ccisSidebarOverlay"></div>

<aside class="ccis-sidebar" id="ccisSidebar">
        <div class="ccis-brand">
            {{-- UA logo --}}
            <div class="ccis-brand-icon" style="background:#fff;padding:4px;overflow:hidden;">
                <img src="{{ asset('images/ua-logo.png') }}" alt="UA Logo" style="width:100%;height:100%;object-fit:contain;">
            </div>
            <div>
                <span class="ccis-brand-name">CCIS Portal</span>
                <span class="ccis-brand-sub">UA - TLMC</span>
            </div>
        </div>

        <div class="ccis-divider"></div>

        <nav class="ccis-nav">
            <p class="ccis-nav-label">Requests</p>

            <a href="{{ route('ccis.dashboard') }}"
               class="ccis-nav-item {{ request()->routeIs('ccis.dashboard') ? 'active' : '' }}">
                <div class="ccis-nav-icon"><i class="fas fa-gauge-high"></i></div>
                <span>Dashboard</span>
            </a>

            {{-- Procurement: PPMP, Purchase Requests, PO, IAR and RIS --}}
            <a href="{{ route('ccis.procurement.index') }}"
               class="ccis-nav-item {{ request()->routeIs('ccis.procurement.*') ? 'active' : '' }}">
                <div class="ccis-nav-icon"><i class="fas fa-file-invoice"></i></div>
                <span>Procurement</span>
                @php
                    // Requests awaiting a decision (including partial offers), plus own POs
                    // and RIS pending review and deliveries waiting for inspection.
                    $procPending = \App\Models\ItemRequest::where('requester_id', Auth::id())->whereIn('status', ['pending', 'reviewing', 'partial_offered'])->count()
                                 + \App\Models\PurchaseOrder::where('created_by', Auth::id())->where('status', 'pending')->count()
                                 + \App\Models\Ris::where('requested_by', Auth::id())->where('status', 'pending')->count()
                                 + \App\Models\Iar::where('created_by', Auth::id())->where('status', 'for_inspection')->count();
                @endphp
                @if($procPending > 0)
                <span class="ccis-badge">{{ $procPending }}</span>
                @endif
            </a>

            <a href="{{ route('ccis.inventory.index') }}"
               class="ccis-nav-item {{ request()->routeIs('ccis.inventory*') ? 'active' : '' }}">
                <div class="ccis-nav-icon"><i class="fas fa-boxes-stacked"></i></div>
                <span>My Inventory</span>
            </a>

            <a href="{{ route('ccis.reports.index') }}"
               class="ccis-nav-item {{ request()->routeIs('ccis.reports*') ? 'active' : '' }}">
                <div class="ccis-nav-icon"><i class="fas fa-chart-bar"></i></div>
                <span>Reports</span>
            </a>

            <div class="ccis-divider" style="margin:8px 0 6px"></div>
            <p class="ccis-nav-label">Account</p>

            <a href="{{ route('ccis.profile') }}"
               class="ccis-nav-item {{ request()->routeIs('ccis.profile') ? 'active' : '' }}">
                <div class="ccis-nav-icon"><i class="fas fa-user-circle"></i></div>
                <span>Profile</span>
            </a>

            <a href="{{ route('ccis.guide') }}"
               class="ccis-nav-item {{ request()->routeIs('ccis.guide') ? 'active' : '' }}">
                <div class="ccis-nav-icon"><i class="fas fa-circle-question"></i></div>
                <span>User Guide</span>
            </a>
        </nav>

        <div class="ccis-sidebar-footer">
            <div class="ccis-user">
                <div class="ccis-user-avatar"><i class="fas fa-user"></i></div>
                <div class="ccis-user-info">
                    <span class="ccis-user-name">{{ Auth::user()->name }}</span>
                    <span class="ccis-user-role">CCIS Department</span>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="ccis-logout">
                    <i class="fas fa-right-from-bracket"></i> Log Out
                </button>
            </form>
        </div>
    </aside>

@include('partials.tab-bar', [
    'tabs' => [
        ['ccis.dashboard', 'ccis.dashboard', 'fa-gauge-high', 'Dashboard', 0],
        ['ccis.procurement.index', 'ccis.procurement.*', 'fa-file-invoice', 'Procurement', $procPending],
        ['ccis.inventory.index', 'ccis.inventory*', 'fa-boxes-stacked', 'Inventory', 0],
        ['ccis.reports.index', 'ccis.reports*', 'fa-chart-bar', 'Reports', 0],
        ['ccis.profile', 'ccis.profile', 'fa-user-circle', 'Profile', 0],
    ],
])


<script src="{{ versioned_asset('js/ccis/partials/sidebar.js') }}"></script>