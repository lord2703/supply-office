<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CCIS Portal') — UA-TLMC</title>
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/ccis/app.css') }}">
    @stack('styles')
</head>
<body>

<div class="ccis-layout">

    {{-- ── Sidebar ─────────────────────────────────── --}}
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
                <div class="ccis-nav-icon"><i class="fas fa-inbox"></i></div>
                <span>My Requests</span>
                @php $pendingCount = \App\Models\ItemRequest::where('requester_id', Auth::id())->whereIn('status',['pending','reviewing','partial_offered'])->count(); @endphp
                @if($pendingCount > 0)
                <span class="ccis-badge">{{ $pendingCount }}</span>
                @endif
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

    {{-- ── Main Content ─────────────────────────────── --}}
    <main class="ccis-main">

        {{-- Topbar --}}
        <header class="ccis-topbar">
            <div class="ccis-topbar-left">
                <button class="ccis-toggle" id="ccisToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="ccis-breadcrumb">
                    <span>CCIS Portal</span>
                    <i class="fas fa-chevron-right" style="font-size:10px;margin:0 6px;opacity:0.5"></i>
                    <span>@yield('page-title', 'Dashboard')</span>
                </div>
            </div>
            <div class="ccis-topbar-right">
                <span class="ccis-date"><i class="fas fa-calendar-days"></i> <span id="ccisDate"></span></span>

                {{-- Notification Bell --}}
                <div class="ccis-notif-wrap" id="ccisNotifWrap">
                    <button class="ccis-notif-btn" id="ccisNotifBtn">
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
                    </div>
                </div>

                <div class="ccis-topbar-user">
                    <div class="ccis-topbar-avatar"><i class="fas fa-user"></i></div>
                    <div>
                        <span style="font-size:13px;font-weight:600">{{ Auth::user()->name }}</span>
                        <span style="font-size:11px;color:#86efac;display:block">CCIS</span>
                    </div>
                </div>
            </div>
        </header>

        {{-- Page Content --}}
        <div class="ccis-page-body">
            @yield('content')
        </div>

    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {

    // Date
    document.getElementById('ccisDate').textContent = new Date().toLocaleDateString('en-US',{
        weekday:'short', year:'numeric', month:'long', day:'numeric'
    });

    // Sidebar toggle
    const toggle  = document.getElementById('ccisToggle');
    const sidebar = document.getElementById('ccisSidebar');
    toggle?.addEventListener('click', () => sidebar.classList.toggle('open'));
    document.addEventListener('click', e => {
        if (!sidebar.contains(e.target) && !toggle.contains(e.target))
            sidebar.classList.remove('open');
    });

    // Notifications
    const notifBtn      = document.getElementById('ccisNotifBtn');
    const notifDropdown = document.getElementById('ccisNotifDropdown');
    const notifBadge    = document.getElementById('ccisNotifBadge');
    const notifList     = document.getElementById('ccisNotifList');

    let lastUnread = 0;

    function fetchNotifs() {
        fetch('/admin/notifications/fetch', {
            headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}
        })
        .then(r => r.json())
        .then(data => {
            notifBadge.style.display = data.unread > 0 ? 'flex' : 'none';
            notifBadge.textContent   = data.unread > 9 ? '9+' : data.unread;
            if (data.unread > lastUnread) {
                notifBadge.classList.remove('notif-pulse');
                void notifBadge.offsetWidth;
                notifBadge.classList.add('notif-pulse');
            }
            lastUnread = data.unread;

            if (!data.notifications.length) {
                notifList.innerHTML = '<div class="ccis-notif-empty"><i class="fas fa-bell-slash"></i><p>No notifications</p></div>';
                return;
            }
            notifList.innerHTML = data.notifications.map(n => `
                <a class="ccis-notif-item ${n.is_read ? '' : 'unread'}" href="${n.link||'#'}"
                   onclick="ccisMarkRead(${n.id},this)">
                    <div class="ccis-notif-icon" style="background:${n.color}20">
                        <i class="${n.icon}" style="color:${n.color}"></i>
                    </div>
                    <div>
                        <div style="font-size:13px;font-weight:600">${n.title}</div>
                        <div style="font-size:12px;color:#64748b;margin-top:2px">${n.message}</div>
                        <div style="font-size:11px;color:#94a3b8;margin-top:3px">${n.time}</div>
                    </div>
                    ${!n.is_read ? '<div class="unread-dot"></div>' : ''}
                </a>`).join('');
        }).catch(()=>{});
    }

    window.ccisMarkRead = function(id, el) {
        fetch(`/admin/notifications/${id}/read`, {
            method:'POST',
            headers:{
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept':'application/json'
            }
        }).then(() => { el.classList.remove('unread'); el.querySelector('.unread-dot')?.remove(); fetchNotifs(); });
    };

    document.getElementById('ccisMarkAll')?.addEventListener('click', e => {
        e.stopPropagation();
        fetch('/admin/notifications/mark-all-read', {
            method:'POST',
            headers:{
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept':'application/json'
            }
        }).then(() => fetchNotifs());
    });

    notifBtn?.addEventListener('click', e => {
        e.stopPropagation();
        const open = notifDropdown.style.display === 'block';
        notifDropdown.style.display = open ? 'none' : 'block';
        if (!open) fetchNotifs();
    });
    document.addEventListener('click', e => {
        if (!document.getElementById('ccisNotifWrap')?.contains(e.target))
            notifDropdown.style.display = 'none';
    });

    // Poll notifications every 10 seconds
    fetchNotifs();
    setInterval(fetchNotifs, 10000);

    // Live page-data polling
    if (window.livePollUrl && typeof window.onLiveData === 'function') {
        function pollPageData() {
            fetch(window.livePollUrl, {
                headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}
            })
            .then(r => r.json())
            .then(data => window.onLiveData(data))
            .catch(()=>{});
        }
        pollPageData();
        setInterval(pollPageData, 10000);
    }
});
</script>

<style>
@keyframes notif-pulse { 0%{transform:scale(1)}50%{transform:scale(1.4)}100%{transform:scale(1)} }
.notif-pulse { animation:notif-pulse .35s ease; }
</style>

@stack('scripts')
</body>
</html>