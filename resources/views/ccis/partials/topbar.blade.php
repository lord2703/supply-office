{{-- Topbar --}}
<header class="ccis-topbar">
    <div class="ccis-topbar-left">
        <button class="ccis-toggle" id="ccisToggle">
            <i class="fas fa-bars"></i>
        </button>
        <div class="ccis-breadcrumb">
            <span>CCIS Portal</span>
            <i class="fas fa-chevron-right" style="font-size:10px;margin:0 6px;opacity:0.5"></i>
            <span>{{ $pageTitle ?? 'Dashboard' }}</span>
        </div>
    </div>
    <div class="ccis-topbar-right">
        <span class="ccis-date"><i class="fas fa-calendar-days"></i> <span id="ccisDate"></span></span>

        @include('partials.theme-toggle', ['class' => 'ccis-notif-btn'])

        {{-- Notification Bell --}}
        <div class="ccis-notif-wrap" id="ccisNotifWrap">
            <button class="ccis-notif-btn" id="ccisNotifBtn" title="Notifications" aria-label="Notifications">
                <i class="fas fa-bell"></i>
                <span class="ccis-notif-badge" id="ccisNotifBadge" style="display:none">0</span>
            </button>
            <div class="ccis-notif-dropdown" id="ccisNotifDropdown" style="display:none">
                <div class="ccis-notif-header">
                    <span>Notifications</span>
                    <button id="ccisMarkAll" class="ccis-mark-all">Mark all read</button>
                </div>
                <div class="ccis-notif-list" id="ccisNotifList">
                    <div class="ccis-notif-empty"><i class="fas fa-bell-slash"></i><p>No notifications</p></div>
                </div>
                <a href="{{ route('notifications.index') }}"
                   style="display:block;padding:10px;text-align:center;font-size:12.5px;font-weight:600;color:#15803D;text-decoration:none;border-top:1px solid #E2E8F0">
                    View all notifications
                </a>
            </div>
        </div>

        {{-- User menu (Profile / Logout) --}}
        <div class="ccis-user-wrapper" id="ccisUserWrapper">
            <button class="ccis-topbar-user" id="ccisUserBtn" type="button">
                <div class="ccis-topbar-avatar"><i class="fas fa-user"></i></div>
                <div>
                    <span class="topbar-name" style="font-size:13px;font-weight:600">{{ Auth::user()->name }}</span>
                    <span style="font-size:11px;color:#15803D;display:block">CCIS</span>
                </div>
                <i class="fas fa-chevron-down" style="font-size:10px;color:#15803D;margin-left:2px"></i>
            </button>

            <div class="ccis-user-dropdown" id="ccisUserDropdown">
                <a href="{{ route('ccis.profile') }}" class="ccis-user-dropdown-item">
                    <i class="fas fa-user-gear"></i> Profile
                </a>
                <a href="{{ route('ccis.guide') }}" class="ccis-user-dropdown-item">
                    <i class="fas fa-circle-question"></i> User Guide
                </a>
                <div class="ccis-user-dropdown-divider"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="ccis-user-dropdown-item ccis-user-dropdown-logout">
                        <i class="fas fa-right-from-bracket"></i> Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>

<h1 class="ios-title">{{ $pageTitle ?? 'Dashboard' }}</h1>

<style>
    .ccis-user-wrapper {
        position: relative;
    }

    .ccis-topbar-user {
        border: none;
        background: none;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 4px 6px;
        border-radius: 8px;
        font-family: inherit;
        transition: background .15s;
    }

    .ccis-topbar-user:hover {
        background: rgba(255,255,255,.08);
    }

    .ccis-user-dropdown {
        position: absolute;
        top: calc(100% + 8px);
        right: 0;
        min-width: 190px;
        background: #fff;
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        box-shadow: 0 12px 28px rgba(0,0,0,.18);
        padding: 6px;
        z-index: 300;
        display: none;
        flex-direction: column;
        gap: 2px;
    }

    .ccis-user-dropdown.open {
        display: flex;
    }

    .ccis-user-dropdown-item {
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

    .ccis-user-dropdown-item:hover {
        background: #F1F5F9;
    }

    .ccis-user-dropdown-logout {
        color: #DC2626;
    }

    .ccis-user-dropdown-logout:hover {
        background: #FEF2F2;
    }

    .ccis-user-dropdown-divider {
        height: 1px;
        background: #E2E8F0;
        margin: 4px 2px;
    }
</style>

<script>
(function () {
    const btn      = document.getElementById('ccisUserBtn');
    const dropdown = document.getElementById('ccisUserDropdown');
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
<script src="{{ versioned_asset('js/ccis/partials/topbar.js') }}"></script>
{{-- Styled confirm and notice dialogs --}}
<script src="{{ versioned_asset('js/confirm-dialog.js') }}" data-accent="#1F7F37"></script>
{{-- Submits forms without reloading the page. --}}
<div id="pageFlash" hidden
     data-success="{{ session('success') }}" data-error="{{ session('error') }}"
     data-errors="{{ $errors->any() ? '1' : '0' }}" data-first-error="{{ $errors->first() }}"></div>
<script src="{{ versioned_asset('js/vendor/idiomorph.js') }}"></script>
<script src="{{ versioned_asset('js/live-forms.js') }}"></script>