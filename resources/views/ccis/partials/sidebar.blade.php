{{-- Mobile backdrop: dims the page and closes the drawer on tap.
     FIX: there was previously no way to dismiss the open drawer by
     tapping outside of it in a discoverable way on touch devices. --}}
<div class="ccis-sidebar-overlay" id="ccisSidebarOverlay"></div>

<aside class="ccis-sidebar" id="ccisSidebar">
        <div class="ccis-brand">
            {{-- UA Logo replacing the old laptop-code icon --}}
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
            <p class="ccis-nav-label">MAIN MENU</p>

            <a href="{{ route('ccis.dashboard') }}"
               class="ccis-nav-item {{ request()->routeIs('ccis.dashboard') ? 'active' : '' }}">
                <div class="ccis-nav-icon"><i class="fas fa-gauge-high"></i></div>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('ccis.requests.index') }}"
               class="ccis-nav-item {{ request()->routeIs('ccis.requests*') ? 'active' : '' }}">
                <div class="ccis-nav-icon"><i class="fas fa-file-invoice"></i></div>
                <span>Purchase Requests</span>
                @php $pendingCount = \App\Models\ItemRequest::where('requester_id', Auth::id())->whereIn('status',['pending','reviewing','partial_offered'])->count(); @endphp
                @if($pendingCount > 0)
                <span class="ccis-badge">{{ $pendingCount }}</span>
                @endif
            </a>

            {{-- Procurement — PO / IAR / RIS. Per the client, CCIS initiates
                 these (a PO from any Purchase Request stock couldn't cover);
                 Admin only views/approves/rejects. --}}
            <a href="{{ route('ccis.procurement.index') }}"
               class="ccis-nav-item {{ request()->routeIs('ccis.procurement.*') ? 'active' : '' }}">
                <div class="ccis-nav-icon"><i class="fas fa-file-contract"></i></div>
                <span>Procurement</span>
                @php
                    $procPending = \App\Models\PurchaseOrder::where('created_by', Auth::id())->where('status', 'pending')->count()
                                 + \App\Models\Ris::where('requested_by', Auth::id())->where('status', 'pending')->count();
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
            <p class="ccis-nav-label">ACCOUNT</p>

            <a href="{{ route('ccis.profile') }}"
               class="ccis-nav-item {{ request()->routeIs('ccis.profile') ? 'active' : '' }}">
                <div class="ccis-nav-icon"><i class="fas fa-user-circle"></i></div>
                <span>Profile</span>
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

<script src="{{ asset('js/ccis/partials/sidebar.js') }}"></script>