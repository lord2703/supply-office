/* CCIS Purchase Request tab: item picker, request and Activity Design modals, chat and live polling. */

let currentThreadId = null;
let itemTempIdSeq    = 0;

function allowedActivityCategories() {
    return (window.PAGE_CONFIG?.activityAllowedCategories || []).map(c => c.toLowerCase());
}

// Item picker for the Purchase Request modal: search the catalog and click
// to add, or add a typed item that isn't in the catalog. With an Activity
// Design selected, only Food, Tokens, Tarpaulins and Venue/Accommodation
// are allowed.
const PICKER = {
    req: { search: 'itemSearchInput', results: 'itemSearchResults', list: 'selectedItemsList', empty: 'selectedItemsEmpty' },
};

function pickerEls(scope) {
    const cfg = PICKER[scope];
    return {
        cfg,
        search:  document.getElementById(cfg.search),
        results: document.getElementById(cfg.results),
        list:    document.getElementById(cfg.list),
    };
}

// True when an Activity Design is selected (the category rule applies).
function isActivityMode() {
    const sel = document.getElementById('reqActivitySelect');
    return !!(sel && sel.value);
}

function refreshActivityCategoryHint() {
    const hint = document.getElementById('activityCategoryHint');
    if (hint) hint.style.display = isActivityMode() ? 'block' : 'none';
}

function handleItemSearchInput(scope, rawValue) {
    const { results } = pickerEls(scope);
    const q = rawValue.trim().toLowerCase();
    const activityMode = isActivityMode();

    const catalog = window.CCIS_ITEM_CATALOG || [];
    const allowed = allowedActivityCategories();
    const pool    = activityMode
        ? catalog.filter(it => allowed.includes((it.category || '').toLowerCase()))
        : catalog;

    // Empty box: list the whole catalog so items can be browsed.
    const isBrowsing = q === '';
    const matches = isBrowsing
        ? pool.slice(0, 50)
        : pool.filter(it => it.name.toLowerCase().includes(q)).slice(0, 8);

    if (isBrowsing && !pool.length) {
        results.innerHTML = activityMode
            ? '<div style="padding:12px 14px;font-size:12.5px;color:#64748b">No Food/Tokens/Tarpaulins/Venue items in the catalog yet. Type a name below to add one.</div>'
            :'<div style="padding:12px 14px;font-size:12.5px;color:#64748b">No items in the catalog yet. Type a name below to add one.</div>';
        results.style.display = 'block';
        return;
    }

    let html = matches.map(it => {
        const qty      = Number(it.quantity ?? 0);
        const price    = it.unit_price != null ? '₱' + Number(it.unit_price).toFixed(2) : null;
        const qtyLabel = qty > 0
            ? `${qty} in stock`
            : `<span style="color:#DC2626">Out of stock</span>`;
        const metaParts = [escapeHtml(it.category), escapeHtml(it.unit), qtyLabel];
        if (price) metaParts.push(price);

        return `
        <div class="item-search-result" onclick="addCatalogItemTo('${scope}', ${it.id}, '${escapeHtml(it.name).replace(/'/g, "\\'")}', '${escapeHtml(it.category).replace(/'/g, "\\'")}', '${escapeHtml(it.unit).replace(/'/g, "\\'")}', ${qty}, ${it.unit_price != null ? Number(it.unit_price) : 'null'})">
            <span>${escapeHtml(it.name)}</span>
            <span class="item-search-meta">${metaParts.join(' · ')}</span>
        </div>`;
    }).join('');

    // No match: offer to add the typed text as a new item.
    if (!isBrowsing) {
        const exactMatch = pool.some(it => it.name.toLowerCase() === q);
        if (!exactMatch) {
            html += `<div class="item-search-result item-search-add-new" onclick="addCustomItemPromptTo('${scope}', '${escapeHtml(rawValue.trim()).replace(/'/g, "\\'")}')">
                <span><i class="fas fa-plus"></i> Add "${escapeHtml(rawValue.trim())}" as a new item</span>
            </div>`;
        }
    }

    if (activityMode && !matches.length) {
        html = `<div style="padding:8px 14px;font-size:11.5px;color:#C2410C">No Food/Tokens/Tarpaulins/Venue items match. You can add "${escapeHtml(rawValue.trim())}" as a new item below.</div>` + html;
    }

    results.innerHTML   = html || '<div style="padding:12px 14px;font-size:12.5px;color:#64748b">No matches.</div>';
    results.style.display = 'block';
}

document.addEventListener('click', e => {
    Object.keys(PICKER).forEach(scope => {
        const { search, results } = pickerEls(scope);
        if (results && search && !results.contains(e.target) && e.target !== search) {
            results.style.display = 'none';
        }
    });
});

function resetItemSearchBox(scope) {
    const { search, results } = pickerEls(scope);
    search.value = '';
    results.style.display = 'none';
    search.focus();
}

function addCatalogItemTo(scope, id, name, category, unit, quantity, unitPrice) {
    const { list } = pickerEls(scope);
    if (isActivityMode() && !allowedActivityCategories().includes((category || '').toLowerCase())) {
        appAlert('Activity Design items can only be Food, Tokens, Tarpaulins, or Venue/Accommodation. "'
            + name + '" is categorized as "' + category + '".');
        return;
    }
    // Don't add the same catalog item twice; highlight the existing row instead.
    const existing = list.querySelector(`.selected-item-row[data-inv-id="${id}"]`);
    if (existing) {
        existing.querySelector('.sir-qty')?.focus();
        resetItemSearchBox(scope);
        return;
    }
    addSelectedItemRowTo(scope, { type: 'catalog', id, name, category, unit, quantity, unitPrice });
    resetItemSearchBox(scope);
}

function addCustomItemPromptTo(scope, name) {
    addSelectedItemRowTo(scope, { type: 'custom', name, category: '', unit: '' });
    resetItemSearchBox(scope);
}

function addSelectedItemRowTo(scope, it) {
    const { cfg, list } = pickerEls(scope);
    document.getElementById(cfg.empty)?.remove();

    const tempId = itemTempIdSeq++;
    const row = document.createElement('div');
    row.className   = 'selected-item-row';
    row.dataset.tempId = tempId;
    if (it.type === 'catalog') {
        row.dataset.invId    = it.id;
        row.dataset.category = it.category;
    }

    if (it.type === 'catalog') {
        const qty      = Number(it.quantity ?? 0);
        const price    = it.unitPrice != null ? '₱' + Number(it.unitPrice).toFixed(2) : null;
        const metaParts = [escapeHtml(it.category), escapeHtml(it.unit), `${qty} in stock`];
        if (price) metaParts.push(price);

        row.innerHTML = `
        <input type="hidden" name="items[${tempId}][inventory_item_id]" value="${it.id}">
        <div class="sir-name">${escapeHtml(it.name)}<span class="sir-meta">${metaParts.join(' · ')}</span></div>
        <input type="number" class="sir-qty" name="items[${tempId}][quantity_requested]" min="1" placeholder="Qty" aria-label="Quantity for ${escapeHtml(it.name)}" required>
        <button type="button" class="sir-remove" onclick="removeSelectedItemRowFrom('${scope}', this)" title="Remove"><i class="fas fa-trash" style="font-size:11px"></i></button>
    `;
    } else if (isActivityMode()) {
        // Custom item under an Activity Design: choose from the allowed categories.
        const options = (window.PAGE_CONFIG?.activityAllowedCategories || [])
            .map(c => `<option value="${escapeHtml(c)}">${escapeHtml(c)}</option>`).join('');
        row.innerHTML = `
        <input type="hidden" name="items[${tempId}][custom_item_name]" value="${escapeHtml(it.name)}">
        <div class="sir-name">${escapeHtml(it.name)} <span style="color:#64748b;font-weight:400;font-size:11px">(new)</span></div>
        <select class="sir-unit-input" name="items[${tempId}][custom_item_category]" aria-label="Category for ${escapeHtml(it.name)}" required>
            <option value="">Category *</option>
            ${options}
        </select>
        <input type="text" class="sir-unit-input" name="items[${tempId}][custom_item_unit]" placeholder="Unit *" aria-label="Unit for ${escapeHtml(it.name)}" required>
        <input type="number" class="sir-qty" name="items[${tempId}][quantity_requested]" min="1" placeholder="Qty" aria-label="Quantity for ${escapeHtml(it.name)}" required>
        <button type="button" class="sir-remove" onclick="removeSelectedItemRowFrom('${scope}', this)" title="Remove"><i class="fas fa-trash" style="font-size:11px"></i></button>
    `;
    } else {
        row.innerHTML = `
        <input type="hidden" name="items[${tempId}][custom_item_name]" value="${escapeHtml(it.name)}">
        <div class="sir-name">${escapeHtml(it.name)} <span style="color:#64748b;font-weight:400;font-size:11px">(new)</span></div>
        <input type="text" class="sir-unit-input" name="items[${tempId}][custom_item_unit]" placeholder="Unit *" aria-label="Unit for ${escapeHtml(it.name)}" required>
        <input type="number" class="sir-qty" name="items[${tempId}][quantity_requested]" min="1" placeholder="Qty" aria-label="Quantity for ${escapeHtml(it.name)}" required>
        <button type="button" class="sir-remove" onclick="removeSelectedItemRowFrom('${scope}', this)" title="Remove"><i class="fas fa-trash" style="font-size:11px"></i></button>
    `;
    }

    list.appendChild(row);
}

function removeSelectedItemRowFrom(scope, btn) {
    const { cfg, list } = pickerEls(scope);
    btn.closest('.selected-item-row').remove();
    if (!list.querySelector('.selected-item-row')) {
        list.innerHTML = `<div class="selected-items-empty" id="${cfg.empty}">No items added yet. Search above to add one.</div>`;
    }
}

function resetPicker(scope) {
    const { cfg, list } = pickerEls(scope);
    list.innerHTML = `<div class="selected-items-empty" id="${cfg.empty}">No items added yet. Search above to add one.</div>`;
}

// Purchase Request modal
function openBlankRequestModal() {
    resetPicker('req');
    document.getElementById('reqActivitySelect').value = '';
    document.getElementById('newRequestModal').style.display = 'flex';
    refreshActivityCategoryHint();
    setTimeout(() => pickerEls('req').search?.focus(), 50);
}

// Shows the modal without resetting it (used to reopen it after a validation error).
function openNewRequestModal() {
    document.getElementById('newRequestModal').style.display = 'flex';
    refreshActivityCategoryHint();
    setTimeout(() => pickerEls('req').search?.focus(), 50);
}

function prepNewRequestSubmit() {
    if (!document.querySelector('#selectedItemsList .selected-item-row')) {
        appAlert('Please add at least one item. Search above and click a result to add it.');
        return false;
    }

    // Check the category rule again before submitting.
    if (isActivityMode()) {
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
            appAlert('Activity Design requests can only include Food, Tokens, Tarpaulins, or '
                + 'Venue/Accommodation items. Please fix or remove: ' + bad.join(', '));
            return false;
        }
    }

    return true;
}

// Decline partial offer modal
function openDisagreeModal(id, item, qty, unit) {
    document.getElementById('disagreeInfo').innerHTML =
        `The Supply Office offered <strong>${escapeHtml(qty)} ${escapeHtml(unit)}</strong> of "<strong>${escapeHtml(item)}</strong>". Declining will cancel the request.`;
    document.getElementById('disagreeForm').action = '/ccis/requests/' + id + '/disagree';
    document.getElementById('disagreeModal').style.display = 'flex';
}

// Chat modal
function openThread(id) {
    currentThreadId = id;
    const thread = document.getElementById('msgThread');
    thread.innerHTML = '<div style="text-align:center;color:#64748b;padding:20px;font-size:13px"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
    document.getElementById('threadModal').style.display = 'flex';
    loadThread(id);
}

function loadThread(id) {
    fetch('/ccis/requests/' + id + '/messages', {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(messages => {
        markThreadSeen(id);
        const thread = document.getElementById('msgThread');
        if (!messages.length) {
            thread.innerHTML = '<div style="text-align:center;color:#64748b;padding:24px;font-size:13px"><i class="fas fa-comment-slash" style="font-size:22px;display:block;margin-bottom:8px;opacity:.4"></i>No messages yet.</div>';
            return;
        }
        thread.innerHTML = messages.map(m => {
            const isMe = m.sender_role === 'ccis';
            return `
            <div style="display:flex;flex-direction:column;align-items:${isMe ? 'flex-end' : 'flex-start'};gap:3px">
                <span style="font-size:11px;color:#64748b;padding:0 4px">
                    ${isMe ? 'You' : 'Supply Office'} &nbsp;·&nbsp; ${escapeHtml(m.time)}
                </span>
                <div style="max-width:82%;padding:10px 14px;border-radius:12px;font-size:13px;line-height:1.5;
                    ${isMe
                        ? 'background:#DCFCE7;border:1px solid #BBF7D0;border-bottom-right-radius:3px;color:#14532D;'
                        : 'background:#F1F5F9;border:1px solid #E2E8F0;border-bottom-left-radius:3px;color:#334155;'}">
                    ${escapeHtml(m.message)}
                </div>
            </div>`;
        }).join('');
        thread.scrollTop = thread.scrollHeight;
    }).catch(() => {});
}

// Opening a thread marks it read: remove its unread badge and refresh the bell.
function markThreadSeen(id) {
    document.querySelectorAll(`[data-unread-for="${id}"]`).forEach(el => el.remove());
    if (typeof window.refreshNotifications === 'function') window.refreshNotifications();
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
    .then(async res => {
        if (!res.ok) {
            // Show the server's text only for messages written for users
            // (validation, too many messages); never technical details.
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

document.getElementById('msgInput')?.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
});

// Search
document.getElementById('reqSearch')?.addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#reqTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});

// Live polling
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

// Close modals on backdrop
document.querySelectorAll('.ccis-modal').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.style.display = 'none'; });
});

// Reopen the modal whose form failed validation. Item rows aren't restored;
// other fields keep their values via old().
if (window.PAGE_CONFIG && window.PAGE_CONFIG.hasValidationErrors) {
    document.addEventListener('DOMContentLoaded', () => {
        if (window.PAGE_CONFIG.activityFormHasErrors) {
            openNewActivityModal();
        } else {
            openNewRequestModal();
        }
    });
}

// New Activity Design modal (opened fresh)
function openBlankActivityModal() {
    document.getElementById('newActivityForm').reset();
    document.getElementById('newActivityModal').style.display = 'flex';
}

// Shows the modal without resetting it (used to reopen it after a validation error).
function openNewActivityModal() {
    document.getElementById('newActivityModal').style.display = 'flex';
}

function closeNewActivityModal() {
    document.getElementById('newActivityModal').style.display = 'none';
}

document.getElementById('newActivityModal')?.addEventListener('click', e => {
    if (e.target.id === 'newActivityModal') closeNewActivityModal();
});

// Attach / replace PDF modal
function openAttachPdfModal(activityId, activityName) {
    document.getElementById('attachPdfActivityName').textContent = activityName;
    document.getElementById('attachPdfForm').action = '/ccis/activities/' + activityId + '/attach-pdf';
    document.getElementById('attachPdfFile').value = '';
    document.getElementById('attachPdfModal').style.display = 'flex';
}

function closeAttachPdfModal() {
    document.getElementById('attachPdfModal').style.display = 'none';
}

document.getElementById('attachPdfModal')?.addEventListener('click', e => {
    if (e.target.id === 'attachPdfModal') closeAttachPdfModal();
});