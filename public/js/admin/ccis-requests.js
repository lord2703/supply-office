// Purchase Request tab of the admin Procurement page.

let currentThreadId = null;

// Approve modal
let prApproveQty = 0;
// Opens the approve modal of a Purchase Request.
function openPrApprove(btn) {
    const d = btn.dataset;
    prApproveQty = Number(d.qty) || 0;
    document.getElementById('prApproveForm').action = d.url;
    document.getElementById('prApproveNo').textContent = d.no;
    document.getElementById('prApproveItem').textContent = `${d.item} — ${d.qty} ${d.unit}`;
    document.getElementById('prApproveRequester').textContent = d.requester || 'CCIS';
    document.getElementById('prApprovePurpose').textContent = d.purpose || 'No justification was given.';
    document.getElementById('prApproveRemarks').textContent = d.remarks ? 'Remarks: ' + d.remarks : '';
    document.getElementById('prApproveCost').value = d.cost || '';
    updatePrApproveTotal();
    document.getElementById('prApproveModal').style.display = 'flex';
    setTimeout(() => document.getElementById('prApproveCost').focus(), 50);
}

// Updates the total in the approve modal.
function updatePrApproveTotal() {
    const unit = parseFloat(document.getElementById('prApproveCost').value) || 0;
    document.getElementById('prApproveTotal').textContent =
        '₱' + (unit * prApproveQty).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// Opens the disapprove modal.
function openDisapprove(id, item) {
    document.getElementById('disapproveInfo').innerHTML =
        'You are about to disapprove the Purchase Request for <strong>"' + escapeHtml(item) + '"</strong>.';
    document.getElementById('disapproveForm').action = appUrl('/admin/ccis-requests/' + id + '/disapprove');
    document.getElementById('disapproveModal').style.display = 'flex';
}

// Chat
// Opens the chat of a request.
function openThread(id) {
    currentThreadId = id;
    document.getElementById('msgThread').innerHTML =
        '<div style="text-align:center;color:var(--muted);font-size:13px;padding:24px"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
    document.getElementById('threadModal').style.display = 'flex';
    lastThreadData = null;
    loadThread(id);
}

let lastThreadData = null;

// Loads the chat messages; a quiet reload only redraws when something changed.
function loadThread(id, quiet = false) {
    fetch(appUrl('/admin/ccis-requests/' + id + '/messages'), {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(msgs => {
        const data = JSON.stringify(msgs);
        if (quiet && data === lastThreadData) return;
        lastThreadData = data;
        markThreadSeen(id);
        const thread = document.getElementById('msgThread');
        const atBottom = thread.scrollHeight - thread.scrollTop - thread.clientHeight < 60;

        if (!msgs.length) {
            thread.innerHTML = `
                <div style="text-align:center;padding:32px 20px">
                    <i class="fas fa-comment-slash" style="font-size:28px;color:#CBD5E1;display:block;margin-bottom:10px"></i>
                    <p style="color:#64748b;font-size:13px">No messages yet. Start the conversation below.</p>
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
                        <span>${escapeHtml(m.sender_name || '')}</span>
                        <span>&middot; ${escapeHtml(m.time || '')}</span>
                    </div>
                    <div class="msg-bubble ${isAdmin ? 'admin' : 'ccis'}">${escapeHtml(m.message)}</div>
                </div>`;
        }).join('');

        if (!quiet || atBottom) thread.scrollTop = thread.scrollHeight;
    })
    .catch(() => {
        if (quiet) return;
        document.getElementById('msgThread').innerHTML =
            '<div style="text-align:center;color:#DC2626;font-size:13px;padding:20px">Failed to load messages. Please try again.</div>';
    });
}

// Removes the unread badge of a chat and refreshes the bell.
function markThreadSeen(id) {
    document.querySelectorAll(`[data-unread-for="${id}"]`).forEach(el => el.remove());
    if (typeof window.refreshNotifications === 'function') window.refreshNotifications();
}

// Sends a chat message.
function sendMessage() {
    const input = document.getElementById('msgInput');
    const text  = input.value.trim();
    if (!text || !currentThreadId) return;

    input.disabled = true;

    fetch(appUrl('/admin/ccis-requests/' + currentThreadId + '/message'), {
        method: 'POST',
        headers: {
            'Content-Type':     'application/json',
            'Accept':           'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN':     document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
        },
        body: JSON.stringify({ message: text }),
    })
    .then(async res => {
        if (!res.ok) {
            const data = [422, 429].includes(res.status) ? await res.json().catch(() => ({})) : {};
            throw new Error(res.status === 419
                ? 'Your session expired. Refresh the page and try again.'
                : data.message || 'Your message could not be sent. Please try again.');
        }
        input.value = '';
        loadThread(currentThreadId);
    })
    .catch(err => appAlert(err instanceof TypeError
        ? 'Could not reach the server. Check your connection and try again.'
        : err.message))
    .finally(() => { input.disabled = false; input.focus(); });
}

document.getElementById('msgInput')?.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); sendMessage(); }
});

// Status filter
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

// Close modals on backdrop click
document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', e => { if (e.target === el) el.style.display = 'none'; });
});

// Live stat counts
(function () {
    // Updates the stat counts.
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
    livePoll(poll, 10000);
})();

// Shows new chat messages while a chat is open
livePoll(() => {
    if (currentThreadId && document.getElementById('threadModal')?.style.display === 'flex') {
        loadThread(currentThreadId, true);
    }
}, 3000);
