/* public/js/ccis/requests.js — extracted from requests.blade.php inline script */

let currentThreadId = null;
let itemLineCounter  = 0;

// ── Fill item info on select / reveal custom-item fields (per line) ──
function fillItemInfo(sel) {
    const line         = sel.closest('.ccis-item-line');
    const opt          = sel.options[sel.selectedIndex];
    const infoBox      = line.querySelector('.line-item-info');
    const customFields = line.querySelector('.line-custom-fields');

    if (sel.value === '__custom__') {
        infoBox.style.display      = 'none';
        customFields.style.display = 'block';
        return;
    }
    customFields.style.display = 'none';

    if (sel.value) {
        line.querySelector('.line-item-category').textContent = opt.dataset.category || '—';
        line.querySelector('.line-item-unit').textContent     = opt.dataset.unit      || '—';
        infoBox.style.display = 'block';
    } else {
        infoBox.style.display = 'none';
    }
}

// ── Reveal new-Activity fields when "+ Create a new Activity Design" is picked ──
function toggleNewActivityFields(sel) {
    document.getElementById('newActivityFields').style.display =
        sel.value === '__new__' ? 'block' : 'none';
}

// ── Repeatable item lines ──────────────────────────────
function addItemLine() {
    const tpl  = document.getElementById('itemLineTemplate');
    const html = tpl.innerHTML.replaceAll('__INDEX__', itemLineCounter++);
    const wrap = document.createElement('div');
    wrap.innerHTML = html.trim();
    document.getElementById('itemLines').appendChild(wrap.firstElementChild);
    updateLineRemoveButtons();
}

function removeItemLine(btn) {
    btn.closest('.ccis-item-line').remove();
    updateLineRemoveButtons();
}

// Only show the remove (trash) button once there's more than one line —
// a lone item line can't be removed, since a request needs at least one.
function updateLineRemoveButtons() {
    const lines = document.querySelectorAll('#itemLines .ccis-item-line');
    lines.forEach(line => {
        line.querySelector('.line-remove-btn').style.display = lines.length > 1 ? 'flex' : 'none';
    });
}

// Resets the form to a single blank item line each time it's opened fresh.
function openNewRequestModal() {
    const container = document.getElementById('itemLines');
    if (container.children.length === 0) {
        addItemLine();
    }
    document.getElementById('newRequestModal').style.display = 'flex';
}

// ── Clean up sentinel select values before the New Request form submits ──
// The "+ Item not in the list..." and "+ Create a new Activity Design..." options
// use placeholder values (__custom__ / __new__) purely to trigger the UI reveal.
// If submitted as-is they'd hit the server as literal strings and fail the
// exists:inventory_items,id / exists:activities,id validation — so clear them
// to an empty value right before submit, and require the matching typed fields.
function prepNewRequestSubmit() {
    const lines = document.querySelectorAll('#itemLines .ccis-item-line');
    if (lines.length === 0) {
        alert('Please add at least one item.');
        return false;
    }

    for (const line of lines) {
        const itemSel      = line.querySelector('.line-item-select');
        const customName   = line.querySelector('input[name*="[custom_item_name]"]');
        const customUnit   = line.querySelector('input[name*="[custom_item_unit]"]');
        const qtyInput     = line.querySelector('input[name*="[quantity_requested]"]');

        if (itemSel.value === '__custom__') {
            itemSel.value = '';
            if (!customName.value.trim() || !customUnit.value.trim()) {
                alert('Please enter both a name and a unit for each new item.');
                return false;
            }
        } else if (!itemSel.value) {
            alert('Please select an item, or choose "+ Item not in the list..." to type one, for every item line.');
            return false;
        }

        if (!qtyInput.value || Number(qtyInput.value) < 1) {
            alert('Please enter a quantity for every item.');
            return false;
        }
    }

    const activitySel = document.getElementById('reqActivitySelect');
    if (activitySel.value === '__new__') {
        activitySel.value = '';
        if (!document.getElementById('newActivityName').value.trim()) {
            alert('Please enter a name for the new Activity Design.');
            return false;
        }
    }

    return true;
}

// ── Disagree modal ────────────────────────────────────
function openDisagreeModal(id, item, qty, unit) {
    document.getElementById('disagreeInfo').innerHTML =
        `The Supply Office offered <strong>${qty} ${unit}</strong> of "<strong>${item}</strong>". Declining will cancel the request.`;
    document.getElementById('disagreeForm').action = '/ccis/requests/' + id + '/disagree';
    document.getElementById('disagreeModal').style.display = 'flex';
}

// ── Thread modal — CCIS ↔ Supply Office ──────────
function openThread(id) {
    currentThreadId = id;
    const thread = document.getElementById('msgThread');
    thread.innerHTML = '<div style="text-align:center;color:#94a3b8;padding:20px;font-size:13px"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
    document.getElementById('threadModal').style.display = 'flex';
    loadThread(id);
}

function loadThread(id) {
    fetch('/ccis/requests/' + id + '/messages', {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(messages => {
        const thread = document.getElementById('msgThread');
        if (!messages.length) {
            thread.innerHTML = '<div style="text-align:center;color:#94a3b8;padding:24px;font-size:13px"><i class="fas fa-comment-slash" style="font-size:22px;display:block;margin-bottom:8px;opacity:.4"></i>No messages yet.</div>';
            return;
        }
        thread.innerHTML = messages.map(m => {
            const isMe = m.sender_role === 'ccis';
            return `
            <div style="display:flex;flex-direction:column;align-items:${isMe ? 'flex-end' : 'flex-start'};gap:3px">
                <span style="font-size:11px;color:#94a3b8;padding:0 4px">
                    ${isMe ? 'You' : 'Supply Office'} &nbsp;·&nbsp; ${m.time}
                </span>
                <div style="max-width:82%;padding:10px 14px;border-radius:12px;font-size:13px;line-height:1.5;
                    ${isMe
                        ? 'background:#DCFCE7;border:1px solid #BBF7D0;border-bottom-right-radius:3px;color:#14532D;'
                        : 'background:#F1F5F9;border:1px solid #E2E8F0;border-bottom-left-radius:3px;color:#334155;'}">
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
    const csrf  = document.querySelector('meta[name="csrf-token"]')?.content || '';
    input.disabled = true;
    fetch('/ccis/requests/' + currentThreadId + '/message', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ message: msg })
    })
    .then(() => { input.value = ''; input.disabled = false; input.focus(); loadThread(currentThreadId); })
    .catch(() => { input.disabled = false; });
}

document.getElementById('msgInput')?.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
});

// ── Search ────────────────────────────────────────────
document.getElementById('reqSearch')?.addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#reqTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});

// ── Live polling ──────────────────────────────────────
window.livePollUrl = window.PAGE_CONFIG.liveUrl;
window.onLiveData  = function(data) {
    document.querySelectorAll('[data-stat="total"]').forEach(el      => el.textContent = data.total);
    document.querySelectorAll('[data-stat="pending"]').forEach(el    => el.textContent = data.pending);
    document.querySelectorAll('[data-stat="approved"]').forEach(el   => el.textContent = data.approved);
    document.querySelectorAll('[data-stat="disapproved"]').forEach(el=> el.textContent = data.disapproved);

    data.requests.forEach(req => {
        // Update status badge with friendly label
        const badge = document.querySelector('[data-req-status="' + req.id + '"]');
        if (badge) {
            badge.className  = 'ccis-status ' + req.status_class;
            badge.textContent = req.status_label;
        }
        // Show/hide agree+decline buttons
        const agreeEl    = document.querySelector('[data-req-agree="'    + req.id + '"]');
        const disagreeEl = document.querySelector('[data-req-disagree="' + req.id + '"]');
        if (agreeEl)    agreeEl.style.display    = req.status === 'partial_offered' ? '' : 'none';
        if (disagreeEl) disagreeEl.style.display = req.status === 'partial_offered' ? '' : 'none';
    });
};

// ── Close modals on backdrop ──────────────────────────
document.querySelectorAll('.ccis-modal').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.style.display = 'none'; });
});

// ── Auto-open modal if validation errors ──────────────
// Note: item lines are not restored from old() input on validation failure
// (repeatable array fields are non-trivial to reconstruct client-side) —
// the modal reopens with one blank line; Purpose/Needed By/Remarks/Activity
// still keep their previously typed values via old().
if (window.PAGE_CONFIG && window.PAGE_CONFIG.hasValidationErrors) {
    document.addEventListener('DOMContentLoaded', () => {
        openNewRequestModal();
    });
}