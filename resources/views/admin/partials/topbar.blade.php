<header class="topbar">
    <div class="topbar-left">
        <button class="sidebar-toggle" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
        <div class="breadcrumb">
            <span class="breadcrumb-root">Supply Office</span>
            <i class="fas fa-chevron-right breadcrumb-sep"></i>
            <span class="breadcrumb-current">{{ $pageTitle ?? 'Dashboard' }}</span>
        </div>
    </div>

    <div class="topbar-right">
        <div class="topbar-date">
            <i class="fas fa-calendar-days"></i>
            <span id="currentDate"></span>
        </div>

        <div class="topbar-divider"></div>

        {{-- Notification Bell --}}
        <div class="notif-wrapper" id="notifWrapper">
            <button class="notif-btn" id="notifBtn" title="Notifications">
                <i class="fas fa-bell"></i>
                <span class="notif-badge" id="notifBadge">0</span>
            </button>

            <div class="notif-dropdown" id="notifDropdown">
                <div class="notif-header">
                    <span class="notif-title">Notifications</span>
                    <button class="notif-mark-all" id="markAllRead" type="button">
                        <i class="fas fa-check-double"></i> Mark all read
                    </button>
                </div>
                <div class="notif-list" id="notifList">
                    <div class="notif-empty">
                        <i class="fas fa-bell-slash"></i>
                        <p>No notifications yet</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="topbar-divider"></div>

        <div class="topbar-user">
            <div class="topbar-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="topbar-user-info">
                <span class="topbar-name">{{ Auth::user()->name }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}" style="margin:0">
                @csrf
                <button type="submit" class="topbar-logout" title="Logout">
                    <i class="fas fa-right-from-bracket"></i>
                </button>
            </form>
        </div>
    </div>
</header>


<script src="{{ asset('js/admin/partials/topbar.js') }}"></script>
