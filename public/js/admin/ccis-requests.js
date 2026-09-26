/* public/js/admin/ccis-requests.js — CCIS Requests (admin side) */

let currentThreadId = null;

// ── Admin action modals ──────────────────────────────────
// ── Approve a PR — the Supply Office sets the estimated unit cost ──
let prApproveQty = 0;
function openPrApprove(btn) {
    const d = btn.dataset;
    prApproveQty = Number(d.qty) || 0;
    document.getElementById('prApproveForm').action = d.url;
    document.getElementById('prApproveNo').textContent = d.no;
    document.getElementById('prApproveItem').textContent = `${d.item} — ${d.qty} ${d.unit}`;
    document.getElementById('prApproveCost').value = d.cost || '';
    updatePrApproveTotal();
    document.getElementById('prApproveModal').style.display = 'flex';
    setTimeout(() => document.getElementById('prApproveCost').focus(), 50);
}

function updatePrApproveTotal() {
    const unit = parseFloat(document.getElementById('prApproveCost').value) || 0;
    document.getElementById('prApproveTotal').textContent =
        '₱' + (unit * prApproveQty).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function openDisapprove(id, item) {
    document.getElementById('disapproveInfo').innerHTML =
        'You are about to disapprove the Purchase Request for <strong>"' + escapeHtml(item) + '"</strong>.';
    document.getElementById('disapproveForm').action = '/admin/ccis-requests/' + id + '/disapprove';
    document.getElementById('disapproveModal').style.display = 'flex';
}

// ── Thread modal ──────────────────────────────────────
function openThread(id) {
    currentThreadId = id;
    document.getElementById('msgThread').innerHTML =
        '<div style="text-align:center;color:var(--muted);font-size:13px;padding:24px"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
    document.getElementById('threadModal').style.display = 'flex';
    loadThread(id);
}

function loadThread(id) {
    fetch('/admin/ccis-requests/' + id + '/messages', {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(msgs => {
        markThreadSeen(id);
        const thread = document.getElementById('msgThread');

        if (!msgs.length) {
            thread.innerHTML = `
                <div style="text-align:center;padding:32px 20px">
                    <i class="fas fa-comment-slash" style="font-size:28px;color:#CBD5E1;display:block;margin-bottom:10px"></i>
                    <p style="color:#94a3b8;font-size:13px">No messages yet. Start the conversation below.</p>
                </div>`;
            return;
        }

        thread.innerHTML = msgs.map(m => {
            const isAdmin  = m.sender_role === 'admin';
            const roleTag  = isAdmin
                ? '<span class="msg-role-tag" style="background:#FDF1EA;color:#C2410C">Supply Office</span>'
                : '<span class="msg-role-tag" style="background:#EDF6F1;color:#15803D">CCIS</span>';

            return `
                <div class="msg-bubble-wrap" style="align-items:${isAdmin ? 'flex-end' : 'flex-start'}">
                    <div class="msg-meta">
                        ${roleTag}
                        <span>${m.sender_name || ''}</span>
                        <span>&middot; ${m.time || ''}</span>
                    </div>
                    <div class="msg-bubble ${isAdmin ? 'admin' : 'ccis'}">${escapeHtml(m.message)}</div>
                </div>`;
        }).join('');

        thread.scrollTop = thread.scrollHeight;
    })
    .catch(() => {
        document.getElementById('msgThread').innerHTML =
            '<div style="text-align:center;color:#DC2626;font-size:13px;padding:20px">Failed to load messages. Please try again.</div>';
    });
}

// Opening a thread marks it seen server-side — drop its unread badge and
// refresh the bell, like Messenger.
function markThreadSeen(id) {
    document.querySelectorAll(`[data-unread-for="${id}"]`).forEach(el => el.remove());
    if (typeof window.refreshNotifications === 'function') window.refreshNotifications();
}

function sendMessage() {
    const input = document.getElementById('msgInput');
    const text  = input.value.trim();
    if (!text || !currentThreadId) return;

    input.disabled = true;

    fetch('/admin/ccis-requests/' + currentThreadId + '/message', {
        method: 'POST',
        headers: {
            'Content-Type':     'application/json',
            'Accept':           'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN':     document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
        },
        body: JSON.stringify({ message: text }),
    })
    .then(r => r.json())
    .then(() => {
        input.value = '';
        loadThread(currentThreadId);
    })
    .catch(() => appAlert('Failed to send message. Please try again.'))
    .finally(() => { input.disabled = false; input.focus(); });
}

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}

document.getElementById('msgInput')?.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); sendMessage(); }
});

// ── Status filter ─────────────────────────────────────
document.getElementById('statusFilter')?.addEventListener('change', function () {
    const val = this.value;
    document.querySelectorAll('#reqTable tbody tr').forEach(row => {
        row.style.display = (!val || row.dataset.status === val) ? '' : 'none';
    });
});

document.getElementById('searchInput')?.addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#reqTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});

// ── Close on backdrop ─────────────────────────────────
document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', e => { if (e.target === el) el.style.display = 'none'; });
});

// ── Stat polling ──────────────────────────────────────
(function () {
    function poll() {
        fetch(window.PAGE_CONFIG.liveUrl, {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(d => {
            ['total','pending','approved','offered','closed'].forEach(k => {
                const el = document.querySelector(`[data-stat="${k}"]`);
                if (el && d[k] !== undefined) el.textContent = d[k];
            });
        }).catch(() => {});
    }
    poll();
    setInterval(poll, 20000);
})();