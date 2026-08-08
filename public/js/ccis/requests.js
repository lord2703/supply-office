/* public/js/ccis/requests.js — extracted from requests.blade.php inline script */

let currentThreadId = null;
let itemTempIdSeq    = 0;

function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[c]));
}

// ── Is the current submission attached to an Activity Design? ─
// True whenever an existing activity is picked from the dropdown — the
// PPMP rule (Food/Tokens/Tarpaulins/Venue-Accommodation only) applies.
function isActivityMode() {
    const sel = document.getElementById('reqActivitySelect');
    return !!(sel && sel.value);
}

function allowedActivityCategories() {
    return (window.PAGE_CONFIG?.activityAllowedCategories || []).map(c => c.toLowerCase());
}

// ── Refresh the category-restriction hint when the Activity Design
// dropdown changes (Activity Design creation is its own separate
// modal now — this dropdown only ever selects an existing one). ──
function toggleNewActivityFields(sel) {
    refreshActivityCategoryHint();
}

function refreshActivityCategoryHint() {
    const hint = document.getElementById('activityCategoryHint');
    if (hint) hint.style.display = isActivityMode() ? 'block' : 'none';
}

// ── Item search-and-click-to-add widget ──────────────
// Typing filters the catalog live; clicking a result adds it to the running
// list below, clears the search box, and refocuses it so the next item can
// be searched for immediately — repeat as many times as needed. Typing
// something with no catalog match offers adding it as a brand-new item.
const itemSearchInput   = document.getElementById('itemSearchInput');
const itemSearchResults = document.getElementById('itemSearchResults');

itemSearchInput?.addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    if (!q) { itemSearchResults.style.display = 'none'; return; }

    const catalog       = window.CCIS_ITEM_CATALOG || [];
    const activityMode  = isActivityMode();
    const allowed       = allowedActivityCategories();
    const pool          = activityMode
        ? catalog.filter(it => allowed.includes((it.category || '').toLowerCase()))
        : catalog;

    const matches = pool.filter(it => it.name.toLowerCase().includes(q)).slice(0, 8);

    let html = matches.map(it => `
        <div class="item-search-result" onclick="addCatalogItem(${it.id}, '${escapeHtml(it.name).replace(/'/g, "\\'")}', '${escapeHtml(it.category).replace(/'/g, "\\'")}', '${escapeHtml(it.unit).replace(/'/g, "\\'")}')">
            <span>${escapeHtml(it.name)}</span>
            <span class="item-search-meta">${escapeHtml(it.category)} · ${escapeHtml(it.unit)}</span>
        </div>`).join('');

    // No exact/near match — offer to add the typed text as a brand-new item.
    const exactMatch = pool.some(it => it.name.toLowerCase() === q);
    if (!exactMatch) {
        html += `<div class="item-search-result item-search-add-new" onclick="addCustomItemPrompt('${escapeHtml(this.value.trim()).replace(/'/g, "\\'")}')">
            <span><i class="fas fa-plus"></i> Add "${escapeHtml(this.value.trim())}" as a new item</span>
        </div>`;
    }

    itemSearchResults.innerHTML   = html || '<div style="padding:12px 14px;font-size:12.5px;color:#94a3b8">No matches.</div>';
    itemSearchResults.style.display = 'block';
});

document.addEventListener('click', e => {
    if (itemSearchResults && !itemSearchResults.contains(e.target) && e.target !== itemSearchInput) {
        itemSearchResults.style.display = 'none';
    }
});

function resetItemSearchBox() {
    itemSearchInput.value = '';
    itemSearchResults.style.display = 'none';
    itemSearchInput.focus();
}

function addCatalogItem(id, name, category, unit) {
    if (isActivityMode() && !allowedActivityCategories().includes((category || '').toLowerCase())) {
        alert('Activity Design requests can only include Food, Tokens, Tarpaulins, or Venue/Accommodation items. "'
            + name + '" is categorized as "' + category + '".');
        return;
    }
    // Prevent adding the same catalog item twice — just point at the existing row instead.
    const existing = document.querySelector(`.selected-item-row[data-inv-id="${id}"]`);
    if (existing) {
        existing.querySelector('.sir-qty')?.focus();
        resetItemSearchBox();
        return;
    }
    addSelectedItemRow({ type: 'catalog', id, name, category, unit });
    resetItemSearchBox();
}

function addCustomItemPrompt(name) {
    addSelectedItemRow({ type: 'custom', name, category: '', unit: '' });
    resetItemSearchBox();
}

function addSelectedItemRow(it) {
    document.getElementById('selectedItemsEmpty')?.remove();

    const tempId = itemTempIdSeq++;
    const row = document.createElement('div');
    row.className   = 'selected-item-row';
    row.dataset.tempId = tempId;
    if (it.type === 'catalog') {
        row.dataset.invId    = it.id;
        row.dataset.category = it.category;
    }

    if (it.type === 'catalog') {
        row.innerHTML = `
        <input type="hidden" name="items[${tempId}][inventory_item_id]" value="${it.id}">
        <div class="sir-name">${escapeHtml(it.name)}<span class="sir-meta">${escapeHtml(it.category)} · ${escapeHtml(it.unit)}</span></div>
        <input type="number" class="sir-qty" name="items[${tempId}][quantity_requested]" min="1" placeholder="Qty" aria-label="Quantity for ${escapeHtml(it.name)}" required>
        <button type="button" class="sir-remove" onclick="removeSelectedItemRow(this)" title="Remove"><i class="fas fa-trash" style="font-size:11px"></i></button>
    `;
    } else if (isActivityMode()) {
        // Custom item under an Activity Design — category must be one of the
        // 4 PPMP-allowed values, so give a restricted dropdown instead of
        // leaving it uncategorized.
        const options = (window.PAGE_CONFIG?.activityAllowedCategories || [])
            .map(c => `<option value="${escapeHtml(c)}">${escapeHtml(c)}</option>`).join('');
        row.innerHTML = `
        <input type="hidden" name="items[${tempId}][custom_item_name]" value="${escapeHtml(it.name)}">
        <div class="sir-name">${escapeHtml(it.name)} <span style="color:#94a3b8;font-weight:400;font-size:11px">(new)</span></div>
        <select class="sir-unit-input" name="items[${tempId}][custom_item_category]" aria-label="Category for ${escapeHtml(it.name)}" required>
            <option value="">Category *</option>
            ${options}
        </select>
        <input type="text" class="sir-unit-input" name="items[${tempId}][custom_item_unit]" placeholder="Unit *" aria-label="Unit for ${escapeHtml(it.name)}" required>
        <input type="number" class="sir-qty" name="items[${tempId}][quantity_requested]" min="1" placeholder="Qty" aria-label="Quantity for ${escapeHtml(it.name)}" required>
        <button type="button" class="sir-remove" onclick="removeSelectedItemRow(this)" title="Remove"><i class="fas fa-trash" style="font-size:11px"></i></button>
    `;
    } else {
        row.innerHTML = `
        <input type="hidden" name="items[${tempId}][custom_item_name]" value="${escapeHtml(it.name)}">
        <div class="sir-name">${escapeHtml(it.name)} <span style="color:#94a3b8;font-weight:400;font-size:11px">(new)</span></div>
        <input type="text" class="sir-unit-input" name="items[${tempId}][custom_item_unit]" placeholder="Unit *" aria-label="Unit for ${escapeHtml(it.name)}" required>
        <input type="number" class="sir-qty" name="items[${tempId}][quantity_requested]" min="1" placeholder="Qty" aria-label="Quantity for ${escapeHtml(it.name)}" required>
        <button type="button" class="sir-remove" onclick="removeSelectedItemRow(this)" title="Remove"><i class="fas fa-trash" style="font-size:11px"></i></button>
    `;
    }

    document.getElementById('selectedItemsList').appendChild(row);
}

function removeSelectedItemRow(btn) {
    btn.closest('.selected-item-row').remove();
    const list = document.getElementById('selectedItemsList');
    if (!list.querySelector('.selected-item-row')) {
        list.innerHTML = '<div class="selected-items-empty" id="selectedItemsEmpty">No items added yet — search above.</div>';
    }
}

// Resets the form to an empty item list each time it's opened fresh.
function openNewRequestModal() {
    document.getElementById('selectedItemsList').innerHTML =
        '<div class="selected-items-empty" id="selectedItemsEmpty">No items added yet — search above.</div>';
    document.getElementById('newRequestModal').style.display = 'flex';
    refreshActivityCategoryHint();
    setTimeout(() => itemSearchInput?.focus(), 50);
}

// Opened from the "Add items to this activity" button on an Activity
// Design row that has no items yet — pre-selects that activity so the
// person doesn't have to hunt for it in the dropdown themselves.
function openRequestModalForActivity(activityId) {
    openNewRequestModal();
    const sel = document.getElementById('reqActivitySelect');
    if (sel) {
        sel.value = String(activityId);
        refreshActivityCategoryHint();
    }
}

// ── Final check before the New Request form submits ───
function prepNewRequestSubmit() {
    if (!document.querySelector('#selectedItemsList .selected-item-row')) {
        alert('Please add at least one item — search above and click a result to add it.');
        return false;
    }

    const activitySel     = document.getElementById('reqActivitySelect');
    const activityModeNow = !!activitySel.value;

    // Safety net — the search picker and click-to-add already prevent most
    // mismatches, but this catches items added before an Activity was chosen,
    // or a custom item whose category select was left blank.
    if (activityModeNow) {
        const allowed = allowedActivityCategories();
        const bad = [];
        document.querySelectorAll('#selectedItemsList .selected-item-row').forEach(row => {
            const category = row.dataset.category
                || row.querySelector('select[name*="custom_item_category"]')?.value
                || '';
            if (!allowed.includes(category.toLowerCase())) {
                bad.push(row.querySelector('.sir-name')?.textContent?.trim() || 'an item');
            }
        });
        if (bad.length) {
            alert('Activity Design requests can only include Food, Tokens, Tarpaulins, or '
                + 'Venue/Accommodation items. Please fix or remove: ' + bad.join(', '));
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
        if (window.PAGE_CONFIG.activityFormHasErrors) {
            openNewActivityModal();
        } else {
            openNewRequestModal();
        }
    });
}

// ── New Activity Design modal ──────────────────────────
function openNewActivityModal() {
    document.getElementById('newActivityModal').style.display = 'flex';
}

function closeNewActivityModal() {
    document.getElementById('newActivityModal').style.display = 'none';
}

document.getElementById('newActivityModal')?.addEventListener('click', e => {
    if (e.target.id === 'newActivityModal') closeNewActivityModal();
});