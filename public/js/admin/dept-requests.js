/* public/js/admin/dept-requests.js — extracted from dept-requests.blade.php inline script */

let currentThreadId = null;

// ── Admin action modals ──────────────────────────────────
function openPartial(id, item, qty, unit, available) {
    document.getElementById('partialInfo').innerHTML =
        '<strong>' + item + '</strong><br>' +
        'Requested: <strong>' + qty + ' ' + unit + '</strong>' +
        ' &nbsp;·&nbsp; In Stock: <strong style="color:' + (available >= qty ? '#15803D' : '#DC2626') + '">' + available + ' ' + unit + '</strong>';
    document.getElementById('partialQty').max   = qty;
    document.getElementById('partialQty').value = Math.min(available, qty - 1 > 0 ? available : 1);
    document.getElementById('partialReqId').value = id;
    document.getElementById('partialForm').action = '/admin/dept-requests/' + id + '/partial';
    document.getElementById('partialModal').style.display = 'flex';
}

function openDisapprove(id, item) {
    document.getElementById('disapproveInfo').innerHTML =
        'You are about to disapprove the request for <strong>"' + item + '"</strong> due to no available stock.';
    document.getElementById('disapproveForm').action = '/admin/dept-requests/' + id + '/disapprove';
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
    fetch('/admin/dept-requests/' + id + '/messages', {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(msgs => {
        const thread = document.getElementById('msgThread');

        if (!msgs.length) {
            thread.innerHTML = `
                <div style="text-align:center;padding:32px 20px">
                    <i class="fas fa-comment-slash" style="font-size:28px;color:#CBD5E1;display:block;margin-bottom:10px"></i>
                    <p style="color:#94a3b8;font-size:13px">No messages yet. Start the conversation.</p>
                </div>`;
            return;
        }

        const roleMeta = {
            admin: { bg: '#FDF1EA', border: '#F0C9AE', tag: '#B84F1E', tagBg: '#FBE3D3', label: 'Supply Office' },
            ccis:  { bg: '#EDF6F1', border: '#BEDDCC', tag: '#1F6B45', tagBg: '#DCEFE4', label: 'CCIS' },
        };

        thread.innerHTML = msgs.map(m => {
            const r = roleMeta[m.sender_role] || { bg: '#F3F4F6', border: '#E5E7EB', tag: '#374151', tagBg: '#F3F4F6', label: m.sender_role };
            return `
            <div class="msg-bubble-wrap">
                <div class="msg-meta">
                    <span class="msg-role-tag" style="background:${r.tagBg};color:${r.tag}">${r.label}</span>
                    <span style="font-weight:600;color:#374151">${m.sender_name}</span>
                    <span style="margin-left:auto">${m.time}</span>
                </div>
                <div class="msg-bubble ${m.sender_role}"
                     style="background:${r.bg};border-color:${r.border}">
                    ${m.message}
                </div>
            </div>`;
        }).join('');

        thread.scrollTop = thread.scrollHeight;
    }).catch(() => {});
}

function sendMessage() {
    const input = document.getElementById('msgInput');
    const msg   = input.value.trim();
    if (!msg || !currentThreadId) return;

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    input.disabled = true;

    fetch('/admin/dept-requests/' + currentThreadId + '/message', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ message: msg })
    })
    .then(() => {
        input.value    = '';
        input.disabled = false;
        input.focus();
        loadThread(currentThreadId);
    })
    .catch(() => { input.disabled = false; });
}

document.getElementById('msgInput')?.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
});

// ── Filters ───────────────────────────────────────────
document.getElementById('statusFilter')?.addEventListener('change', function () {
    const val = this.value;
    document.querySelectorAll('#reqTable tbody tr').forEach(row => {
        row.style.display = !val || row.dataset.status === val ? '' : 'none';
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

// ── Reopen the Partial modal if validation failed ─────
if (window.PAGE_CONFIG && window.PAGE_CONFIG.hasValidationErrors) {
    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('partialModal').style.display = 'flex';
    });
}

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