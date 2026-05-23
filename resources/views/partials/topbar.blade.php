<header class="topbar">
    <div class="topbar-left">
        <button class="sidebar-toggle" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
        <div class="breadcrumb">
            <span class="breadcrumb-root">Supply Office</span>
            <i class="fas fa-chevron-right breadcrumb-sep"></i>
            <span class="breadcrumb-current">@yield('page-title', 'Dashboard')</span>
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
                <span class="topbar-role">{{ ucfirst(Auth::user()->role) }}</span>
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

<style>
/* ── Topbar shell — must NOT clip children ───────────── */
.topbar {
    background: var(--topbar-bg);
    border-bottom: 1px solid var(--border);
    padding: 0 28px;
    height: 64px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: sticky;
    top: 0;
    z-index: 200;
    box-shadow: 0 1px 4px rgba(0,0,0,0.05);
    overflow: visible; /* CRITICAL — do NOT use overflow:hidden here */
}

.topbar-left  { display:flex; align-items:center; gap:16px; }
.topbar-right { display:flex; align-items:center; gap:20px; overflow:visible; }

/* Breadcrumb */
.breadcrumb       { display:flex; align-items:center; gap:7px; font-size:13px; color:var(--muted); }
.breadcrumb-root  { font-weight:600; color:var(--text); }
.breadcrumb-sep   { font-size:10px; opacity:.4; }
.breadcrumb-current { color:var(--muted); }

/* Sidebar toggle (mobile) */
.sidebar-toggle {
    display:none;
    background:none; border:none;
    font-size:18px; cursor:pointer;
    color:var(--muted); padding:6px;
    border-radius:8px;
    transition:background var(--transition);
}
.sidebar-toggle:hover { background:var(--border); }

/* Date */
.topbar-date   { display:flex; align-items:center; gap:7px; font-size:13px; color:var(--muted); }
.topbar-date i { color:var(--gold); }

/* Divider */
.topbar-divider { width:1px; height:28px; background:var(--border); }

/* ── Notification Wrapper ────────────────────────────── */
.notif-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}

/* Bell button — overflow MUST be visible so badge pops outside */
.notif-btn {
    position: relative;
    width: 38px;
    height: 38px;
    background: rgba(0,0,0,0.04);
    border: 1.5px solid var(--border);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 15px;
    color: var(--muted);
    transition: all .2s;
    overflow: visible; /* CRITICAL */
}
.notif-btn:hover { background:rgba(245,197,24,0.1); border-color:var(--gold); color:var(--gold); }

/* Badge — absolutely positioned outside button bounds */
.notif-badge {
    display: none; /* hidden by default; JS shows/hides */
    position: absolute;
    top: -7px;
    right: -7px;
    min-width: 19px;
    height: 19px;
    background: #EF4444;
    color: #fff;
    font-size: 10px;
    font-weight: 800;
    border-radius: 10px;
    align-items: center;
    justify-content: center;
    padding: 0 5px;
    border: 2.5px solid var(--topbar-bg, #fff);
    z-index: 9999;
    line-height: 1;
    pointer-events: none;
    white-space: nowrap;
}

/* Dropdown */
.notif-dropdown {
    display: none; /* hidden by default */
    position: absolute;
    top: calc(100% + 10px);
    right: 0;
    width: 340px;
    background: #fff;
    border-radius: 14px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.15);
    z-index: 9999;
    overflow: hidden;
    border: 1px solid #f1f5f9;
}

.notif-header        { display:flex;align-items:center;justify-content:space-between;padding:14px 16px;border-bottom:1px solid #f1f5f9; }
.notif-title         { font-size:14px;font-weight:700;color:#0f172a; }
.notif-mark-all      { background:none;border:none;font-size:12px;color:#64748b;cursor:pointer;display:flex;align-items:center;gap:5px;font-family:'Inter',sans-serif; }
.notif-mark-all:hover{ color:#0f172a; }

.notif-list        { max-height:360px; overflow-y:auto; }
.notif-item        { display:flex;align-items:flex-start;gap:10px;padding:12px 16px;border-bottom:1px solid #f8fafc;text-decoration:none;color:inherit;transition:background .15s; }
.notif-item:hover  { background:#f8fafc; }
.notif-item.unread { background:#fffbeb; }
.notif-icon        { width:34px;height:34px;border-radius:9px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px; }
.notif-body        { flex:1;min-width:0; }
.notif-item-title  { font-size:13px;font-weight:600;color:#0f172a;margin-bottom:2px; }
.notif-item-msg    { font-size:12px;color:#64748b;overflow:hidden;text-overflow:ellipsis;white-space:nowrap; }
.notif-item-time   { font-size:11px;color:#94a3b8;margin-top:3px; }
.unread-dot        { width:8px;height:8px;background:var(--gold,#F5C518);border-radius:50%;flex-shrink:0;margin-top:6px; }

.notif-empty   { padding:32px 16px;text-align:center;color:#94a3b8;font-size:13px; }
.notif-empty i { font-size:24px;display:block;margin-bottom:8px;opacity:.5; }

@keyframes notif-pulse { 0%{transform:scale(1)}50%{transform:scale(1.35)}100%{transform:scale(1)} }
.notif-pulse { animation:notif-pulse .4s ease; }

/* ── User Area ───────────────────────────────────────── */
.topbar-user      { display:flex;align-items:center;gap:10px; }
.topbar-avatar    { width:36px;height:36px;background:linear-gradient(135deg,var(--gold),var(--gold-dark));border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:14px;color:#000;flex-shrink:0; }
.topbar-user-info { display:flex;flex-direction:column; }
.topbar-name      { font-size:13.5px;font-weight:600;color:var(--text);line-height:1.3; }
.topbar-role      { font-size:11px;color:var(--muted);text-transform:capitalize; }
.topbar-logout    { background:none;border:none;cursor:pointer;font-size:15px;color:var(--muted);padding:6px;border-radius:8px;transition:all .2s; }
.topbar-logout:hover { color:#EF4444;background:rgba(239,68,68,0.08); }

@media (max-width:768px) {
    .sidebar-toggle { display:flex; }
    .topbar-user-info { display:none; }
    .topbar-date span { display:none; }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // ── Date ─────────────────────────────────────────────
    const dateEl = document.getElementById('currentDate');
    if (dateEl) {
        dateEl.textContent = new Date().toLocaleDateString('en-US', {
            weekday:'short', year:'numeric', month:'long', day:'numeric'
        });
    }

    // ── Sidebar toggle ───────────────────────────────────
    const toggle  = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
        document.addEventListener('click', e => {
            if (!sidebar.contains(e.target) && !toggle.contains(e.target))
                sidebar.classList.remove('open');
        });
    }

    // ── Notifications ────────────────────────────────────
    const notifBtn      = document.getElementById('notifBtn');
    const notifDropdown = document.getElementById('notifDropdown');
    const notifBadge    = document.getElementById('notifBadge');
    const notifList     = document.getElementById('notifList');
    const markAllBtn    = document.getElementById('markAllRead');
    const notifWrapper  = document.getElementById('notifWrapper');

    if (!notifBtn) return;

    let lastUnread = 0;

    function fetchNotifications() {
        fetch('/admin/notifications/fetch', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            // Badge
            if (data.unread > 0) {
                notifBadge.textContent   = data.unread > 9 ? '9+' : data.unread;
                notifBadge.style.display = 'flex';
                if (data.unread > lastUnread) {
                    notifBadge.classList.remove('notif-pulse');
                    void notifBadge.offsetWidth; // reflow trick
                    notifBadge.classList.add('notif-pulse');
                }
            } else {
                notifBadge.style.display = 'none';
            }
            lastUnread = data.unread;

            // List
            if (!data.notifications || !data.notifications.length) {
                notifList.innerHTML = '<div class="notif-empty"><i class="fas fa-bell-slash"></i><p>No notifications yet</p></div>';
                return;
            }

            notifList.innerHTML = data.notifications.map(n => `
                <a class="notif-item ${n.is_read ? '' : 'unread'}"
                   href="${n.link || '#'}"
                   onclick="markNotifRead(${n.id}, this)">
                    <div class="notif-icon" style="background:${n.color}20">
                        <i class="${n.icon}" style="color:${n.color}"></i>
                    </div>
                    <div class="notif-body">
                        <div class="notif-item-title">${n.title}</div>
                        <div class="notif-item-msg">${n.message}</div>
                        <div class="notif-item-time">${n.time}</div>
                    </div>
                    ${!n.is_read ? '<div class="unread-dot"></div>' : ''}
                </a>
            `).join('');
        })
        .catch(() => {});
    }

    // Toggle open/close
    notifBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        const isOpen = notifDropdown.style.display === 'block';
        notifDropdown.style.display = isOpen ? 'none' : 'block';
        if (!isOpen) fetchNotifications();
    });

    // Close on outside click
    document.addEventListener('click', function (e) {
        if (notifWrapper && !notifWrapper.contains(e.target)) {
            notifDropdown.style.display = 'none';
        }
    });

    // Mark single as read
    window.markNotifRead = function (id, el) {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        fetch(`/admin/notifications/${id}/read`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
        }).catch(() => {});
        if (el) {
            el.classList.remove('unread');
            el.querySelector('.unread-dot')?.remove();
        }
        // Update badge
        const unreadCount = notifList.querySelectorAll('.notif-item.unread').length;
        if (unreadCount > 0) {
            notifBadge.textContent   = unreadCount > 9 ? '9+' : unreadCount;
            notifBadge.style.display = 'flex';
        } else {
            notifBadge.style.display = 'none';
        }
    };

    // Mark all as read
    markAllBtn?.addEventListener('click', function () {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        fetch('/admin/notifications/mark-all-read', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
        })
        .then(() => {
            notifBadge.style.display = 'none';
            lastUnread = 0;
            notifList.querySelectorAll('.notif-item').forEach(el => {
                el.classList.remove('unread');
                el.querySelector('.unread-dot')?.remove();
            });
        }).catch(() => {});
    });

    // Initial fetch + poll every 30s
    fetchNotifications();
    setInterval(fetchNotifications, 30000);
});
</script>