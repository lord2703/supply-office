/* public/js/admin/partials/topbar.js — date, notifications, live-poll
   (sidebar toggle lives in sidebar.js)

   FIX (broken on admin side): this file previously targeted #ccisDate,
   #ccisNotifBtn, #ccisNotifDropdown, #ccisNotifBadge, #ccisNotifList,
   #ccisMarkAll and #ccisNotifWrap — none of which exist in the admin
   topbar markup (which uses #currentDate, #notifBtn, #notifDropdown,
   #notifBadge, #notifList, #markAllRead, #notifWrapper). Because of
   that mismatch the date never rendered and the notification bell was
   completely non-functional on every admin page. IDs corrected below,
   and the generated notification markup now uses the real CSS classes
   already defined in topbar.css (.notif-item, .notif-icon, .notif-body,
   etc.) instead of inline styles. */

document.addEventListener('DOMContentLoaded', function() {

    // Date
    const dateEl = document.getElementById('currentDate');
    if (dateEl) {
        dateEl.textContent = new Date().toLocaleDateString('en-US', {
            weekday: 'short', year: 'numeric', month: 'long', day: 'numeric'
        });
    }

    // Notifications
    const notifBtn      = document.getElementById('notifBtn');
    const notifDropdown = document.getElementById('notifDropdown');
    const notifBadge    = document.getElementById('notifBadge');
    const notifList     = document.getElementById('notifList');

    let lastUnread = 0;

    function fetchNotifs() {
        if (!notifBadge || !notifList) return;

        fetch('/notifications/fetch', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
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
                notifList.innerHTML = '<div class="notif-empty"><i class="fas fa-bell-slash"></i><p>No notifications</p></div>';
                return;
            }
            notifList.innerHTML = data.notifications.map(n => `
                <a class="notif-item ${n.is_read ? '' : 'unread'}" href="${n.link || '#'}"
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
                </a>`).join('');
        }).catch(() => {});
    }

    window.markNotifRead = function(id, el) {
        fetch(`/notifications/${id}/read`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json'
            }
        }).then(() => { el.classList.remove('unread'); el.querySelector('.unread-dot')?.remove(); fetchNotifs(); });
    };

    document.getElementById('markAllRead')?.addEventListener('click', e => {
        e.stopPropagation();
        fetch('/notifications/mark-all-read', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json'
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
        if (!document.getElementById('notifWrapper')?.contains(e.target))
            notifDropdown.style.display = 'none';
    });

    // Poll notifications every 10 seconds
    fetchNotifs();
    setInterval(fetchNotifs, 10000);
    // Lets pages refresh the bell right away (e.g. after opening a chat
    // marks its message notifications read) instead of waiting for the poll.
    window.refreshNotifications = fetchNotifs;

    // Live page-data polling
    if (window.livePollUrl && typeof window.onLiveData === 'function') {
        function pollPageData() {
            fetch(window.livePollUrl, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => window.onLiveData(data))
            .catch(() => {});
        }
        pollPageData();
        setInterval(pollPageData, 10000);
    }
});