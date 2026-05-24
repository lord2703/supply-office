<aside class="sidebar" id="sidebar">

    {{-- Brand --}}
    <div class="sidebar-brand">
        <div class="brand-icon" style="background:#fff;padding:3px;overflow:hidden;">
            <img src="{{ asset('images/ua-logo.png') }}" alt="UA Logo" style="width:100%;height:100%;object-fit:contain;border-radius:5px;">
        </div>
        <div class="brand-text">
            @if(Auth::user()->isAdmin())
                <span class="brand-name">Supply Office</span>
            @else
                <span class="brand-name">PPMP Portal</span>
            @endif
            <span class="brand-campus">UA - TLMC</span>
        </div>
    </div>

    <div class="sidebar-divider"></div>

    <nav class="sidebar-nav">

        {{-- ══ ADMIN SIDEBAR ══════════════════════════════════ --}}
        @if(Auth::user()->isAdmin())

            <p class="nav-label">MAIN MENU</p>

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

            <div class="sidebar-divider" style="margin:8px 0 6px"></div>
            <p class="nav-label">PROCUREMENT</p>

            <a href="{{ route('admin.pr.index') }}"
               class="nav-item {{ request()->routeIs('admin.pr*') ? 'active' : '' }}">
                <div class="nav-icon"><i class="fas fa-file-invoice"></i></div>
                <span class="nav-title">Purchase Request</span>
            </a>

            <a href="{{ route('admin.po.index') }}"
               class="nav-item {{ request()->routeIs('admin.po*') ? 'active' : '' }}">
                <div class="nav-icon"><i class="fas fa-file-contract"></i></div>
                <span class="nav-title">Purchase Order</span>
            </a>

            <a href="{{ route('admin.supply-requests.index') }}"
               class="nav-item {{ request()->routeIs('admin.supply-requests*') ? 'active' : '' }}">
                <div class="nav-icon"><i class="fas fa-boxes-stacked"></i></div>
                <span class="nav-title">Supply Requests</span>
                @php $supplyPending = \App\Models\ItemRequest::where('status','sent_to_admin')->count(); @endphp
                @if($supplyPending > 0)
                <span style="margin-left:auto;background:#EF4444;color:#fff;font-size:10px;font-weight:700;padding:2px 6px;border-radius:10px;line-height:1.4">
                    {{ $supplyPending }}
                </span>
                @endif
            </a>

            <div class="sidebar-divider" style="margin:8px 0 6px"></div>
            <p class="nav-label">REPORTS & ACCOUNT</p>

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

            <a href="{{ route('admin.profile.index') }}"
               class="nav-item {{ request()->routeIs('admin.profile*') ? 'active' : '' }}">
                <div class="nav-icon"><i class="fas fa-user-gear"></i></div>
                <span class="nav-title">Profile</span>
            </a>

        {{-- ══ PPMP SIDEBAR ════════════════════════════════════ --}}
        @else

            <p class="nav-label">MAIN MENU</p>

            <a href="{{ route('admin.ppmp.dashboard') }}"
               class="nav-item {{ request()->routeIs('admin.ppmp.dashboard') ? 'active' : '' }}">
                <div class="nav-icon"><i class="fas fa-gauge-high"></i></div>
                <span class="nav-title">Dashboard</span>
            </a>

            <div class="sidebar-divider" style="margin:8px 0 6px"></div>
            <p class="nav-label">PROCUREMENT</p>

            <a href="{{ route('admin.ppmp.index') }}"
               class="nav-item {{ request()->routeIs('admin.ppmp.index') ? 'active' : '' }}">
                <div class="nav-icon"><i class="fas fa-file-lines"></i></div>
                <span class="nav-title">Procurement Plan</span>
            </a>

            <a href="{{ route('admin.ppmp.print', ['year' => date('Y')]) }}"
               target="_blank"
               class="nav-item {{ request()->routeIs('admin.ppmp.print') ? 'active' : '' }}">
                <div class="nav-icon"><i class="fas fa-print"></i></div>
                <span class="nav-title">Print PPMP</span>
            </a>

            <a href="{{ route('admin.pr.index') }}"
               class="nav-item {{ request()->routeIs('admin.pr*') ? 'active' : '' }}">
                <div class="nav-icon"><i class="fas fa-file-invoice"></i></div>
                <span class="nav-title">Purchase Request</span>
            </a>

            <a href="{{ route('admin.po.index') }}"
               class="nav-item {{ request()->routeIs('admin.po*') ? 'active' : '' }}">
                <div class="nav-icon"><i class="fas fa-file-contract"></i></div>
                <span class="nav-title">Purchase Order</span>
            </a>

            <a href="{{ route('admin.dept-requests.index') }}"
               class="nav-item {{ request()->routeIs('admin.dept-requests*') ? 'active' : '' }}">
                <div class="nav-icon"><i class="fas fa-inbox"></i></div>
                <span class="nav-title">Dept. Requests</span>
                @php
                    $deptPending = \App\Models\ItemRequest::whereIn('status', [
                        'pending', 'reviewing', 'admin_approved',
                        'admin_partial', 'admin_disapproved', 'partial_agreed'
                    ])->count();
                @endphp
                @if($deptPending > 0)
                <span style="margin-left:auto;background:#EF4444;color:#fff;font-size:10px;font-weight:700;padding:2px 6px;border-radius:10px;line-height:1.4">
                    {{ $deptPending }}
                </span>
                @endif
            </a>

            <div class="sidebar-divider" style="margin:8px 0 6px"></div>
            <p class="nav-label">ACCOUNT</p>

            <a href="{{ route('admin.profile.index') }}"
               class="nav-item {{ request()->routeIs('admin.profile*') ? 'active' : '' }}">
                <div class="nav-icon"><i class="fas fa-user-circle"></i></div>
                <span class="nav-title">Profile</span>
            </a>

        @endif

    </nav>

    {{-- Footer --}}
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="su-avatar">
                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
            </div>
            <div class="su-info">
                <span class="su-name">{{ Auth::user()->name }}</span>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-logout">
                <i class="fas fa-right-from-bracket"></i> Logout
            </button>
        </form>
    </div>

</aside>