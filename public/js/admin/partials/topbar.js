/* public/js/admin/partials/topbar.js */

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
        fetch('/notifications/fetch', {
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
        fetch(`/notifications/${id}/read`, {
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
        fetch('/notifications/mark-all-read', {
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
