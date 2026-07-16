/* public/js/ccis/partials/topbar.js — sidebar toggle, date, notifications, live-poll */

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
        fetch('/notifications/fetch', {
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
        fetch(`/notifications/${id}/read`, {
            method:'POST',
            headers:{
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept':'application/json'
            }
        }).then(() => { el.classList.remove('unread'); el.querySelector('.unread-dot')?.remove(); fetchNotifs(); });
    };

    document.getElementById('ccisMarkAll')?.addEventListener('click', e => {
        e.stopPropagation();
        fetch('/notifications/mark-all-read', {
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
