<header class="topbar">
    <div class="topbar-left">
        <button class="sidebar-toggle" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
        <div class="breadcrumb">
            <span class="breadcrumb-root">{{ $appSettings['system_name'] }}</span>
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
        @include('partials.theme-toggle', ['class' => 'notif-btn'])

        <div class="notif-wrapper" id="notifWrapper">
            <button class="notif-btn" id="notifBtn" title="Notifications" aria-label="Notifications">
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
                <a href="{{ route('notifications.index') }}"
                   style="display:block;padding:10px;text-align:center;font-size:12.5px;font-weight:600;color:#C2410C;text-decoration:none;border-top:1px solid #E2E8F0">
                    View all notifications
                </a>
            </div>
        </div>

        <div class="topbar-divider"></div>

        {{-- User menu (Profile / Logout) --}}
        <div class="topbar-user-wrapper" id="userMenuWrapper">
            <button class="topbar-user" id="userMenuBtn" type="button">
                <div class="topbar-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="topbar-user-info">
                    <span class="topbar-name">{{ Auth::user()->name }}</span>
                </div>
                <i class="fas fa-chevron-down" style="font-size:10px;color:#64748b;margin-left:2px"></i>
            </button>

            <div class="user-dropdown" id="userDropdown">
                <a href="{{ route('admin.profile.index') }}" class="user-dropdown-item">
                    <i class="fas fa-user-gear"></i> Profile
                </a>
                <a href="{{ route('admin.guide') }}" class="user-dropdown-item">
                    <i class="fas fa-circle-question"></i> User Guide
                </a>
                <div class="user-dropdown-divider"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="user-dropdown-item user-dropdown-logout">
                        <i class="fas fa-right-from-bracket"></i> Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>

<h1 class="ios-title">{{ $pageTitle ?? 'Dashboard' }}</h1>

<style>
    .topbar-user-wrapper {
        position: relative;
    }

    .topbar-user {
        border: none;
        background: none;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 4px 6px;
        border-radius: 8px;
        transition: background .15s;
        font-family: inherit;
    }

    .topbar-user:hover {
        background: #F1F5F9;
    }

    .user-dropdown {
        position: absolute;
        top: calc(100% + 8px);
        right: 0;
        min-width: 190px;
        background: #fff;
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        box-shadow: 0 12px 28px rgba(0,0,0,.12);
        padding: 6px;
        z-index: 300;
        display: none;
        flex-direction: column;
        gap: 2px;
    }

    .user-dropdown.open {
        display: flex;
    }

    .user-dropdown-item {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 9px 11px;
        border-radius: 7px;
        font-size: 13.5px;
        font-weight: 500;
        color: #334155;
        text-decoration: none;
        border: none;
        background: none;
        width: 100%;
        text-align: left;
        cursor: pointer;
        font-family: inherit;
    }

    .user-dropdown-item:hover {
        background: #F1F5F9;
    }

    .user-dropdown-logout {
        color: #DC2626;
    }

    .user-dropdown-logout:hover {
        background: #FEF2F2;
    }

    .user-dropdown-divider {
        height: 1px;
        background: #E2E8F0;
        margin: 4px 2px;
    }
</style>

<script>
(function () {
    const btn      = document.getElementById('userMenuBtn');
    const dropdown = document.getElementById('userDropdown');
    if (!btn || !dropdown) return;

    btn.addEventListener('click', function (e) {
        e.stopPropagation();
        dropdown.classList.toggle('open');
    });

    document.addEventListener('click', function (e) {
        if (!dropdown.contains(e.target) && e.target !== btn) {
            dropdown.classList.remove('open');
        }
    });
})();
</script>

<script>window.APP_BASE = @json(request()->getBaseUrl());</script>
<script src="{{ versioned_asset('js/admin/partials/topbar.js') }}"></script>
{{-- Styled confirm and notice dialogs --}}
<script src="{{ versioned_asset('js/confirm-dialog.js') }}" data-accent="#C93400"></script>
{{-- Submits forms without reloading the page. --}}
<div id="pageFlash" hidden
     data-success="{{ session('success') }}" data-error="{{ session('error') }}"
     data-errors="{{ $errors->any() ? '1' : '0' }}" data-first-error="{{ $errors->first() }}"></div>
<script src="{{ versioned_asset('js/vendor/idiomorph.js') }}"></script>
<script src="{{ versioned_asset('js/live-forms.js') }}"></script>
<script src="{{ versioned_asset('js/admin/partials/sidebar.js') }}"></script>