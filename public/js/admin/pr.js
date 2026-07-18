/* public/js/admin/pr.js — extracted from pr.blade.php inline script */

(function () {
    function pollStats() {
        fetch(window.PAGE_CONFIG.liveUrl, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            Object.keys(data).forEach(key => {
                const el = document.querySelector(`[data-stat="${key}"]`);
                if (el) el.textContent = data[key];
            });
        }).catch(() => {});
    }
    pollStats();
    setInterval(pollStats, 20000);
})();

function applyFilters() {
    const status  = document.getElementById('statusFilter').value;
    const quarter = document.getElementById('quarterFilter').value;
    const q       = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('#prTable tbody tr').forEach(row => {
        const matchStatus  = !status  || row.dataset.status  === status;
        const matchQuarter = !quarter || row.dataset.quarter === quarter;
        const matchSearch  = !q       || row.textContent.toLowerCase().includes(q);
        row.style.display = matchStatus && matchQuarter && matchSearch ? '' : 'none';
    });
}

document.getElementById('statusFilter') ?.addEventListener('change', applyFilters);
document.getElementById('quarterFilter')?.addEventListener('change', applyFilters);
document.getElementById('searchInput')  ?.addEventListener('input',  applyFilters);

if (window.PAGE_CONFIG && window.PAGE_CONFIG.hasValidationErrors) {
    document.addEventListener('DOMContentLoaded', () => {
        openNewPrModal();
    });
}

/* ── Item search-and-click-to-add widget (catalog only) ──
   Same interaction as the CCIS request form: type to filter the catalog,
   click a result to add it, box clears and refocuses for the next search.
   Admin's version is catalog-only (no "add as new" option) since admin
   manages the item catalog directly via the Inventory page — anything
   not yet in the catalog should be added there first, not typed here. */
let prItemTempIdSeq = 0;

function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[c]));
}

const prItemSearchInput   = document.getElementById('itemSearchInput');
const prItemSearchResults = document.getElementById('itemSearchResults');

prItemSearchInput?.addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    if (!q) { prItemSearchResults.style.display = 'none'; return; }

    const catalog = window.PR_ITEM_CATALOG || [];
    const matches = catalog.filter(it => it.name.toLowerCase().includes(q)).slice(0, 8);

    const html = matches.map(it => `
        <div class="item-search-result" onclick="addPrCatalogItem(${it.id})">
            <span>${escapeHtml(it.name)}</span>
            <span class="item-search-meta">${escapeHtml(it.category)} · ${escapeHtml(it.unit)} · ₱${Number(it.unitPrice).toFixed(2)}</span>
        </div>`).join('');

    prItemSearchResults.innerHTML   = html || '<div style="padding:12px 14px;font-size:12.5px;color:#94a3b8">No matching items in the catalog. Add it via the Inventory page first.</div>';
    prItemSearchResults.style.display = 'block';
});

document.addEventListener('click', e => {
    if (prItemSearchResults && !prItemSearchResults.contains(e.target) && e.target !== prItemSearchInput) {
        prItemSearchResults.style.display = 'none';
    }
});

function resetPrItemSearchBox() {
    prItemSearchInput.value = '';
    prItemSearchResults.style.display = 'none';
    prItemSearchInput.focus();
}

function addPrCatalogItem(id) {
    const it = (window.PR_ITEM_CATALOG || []).find(x => x.id === id);
    if (!it) return;

    const existing = document.querySelector(`.selected-item-row[data-inv-id="${id}"]`);
    if (existing) {
        existing.querySelector('.sir-qty')?.focus();
        resetPrItemSearchBox();
        return;
    }

    document.getElementById('selectedItemsEmpty')?.remove();

    const tempId = prItemTempIdSeq++;
    const row = document.createElement('div');
    row.className      = 'selected-item-row';
    row.dataset.tempId = tempId;
    row.dataset.invId  = id;

    row.innerHTML = `
        <input type="hidden" name="items[${tempId}][inventory_item_id]" value="${it.id}">
        <div class="sir-name">${escapeHtml(it.name)}<span class="sir-meta">${escapeHtml(it.category)} · ${escapeHtml(it.unit)}</span></div>
        <input type="number" class="sir-qty" name="items[${tempId}][quantity]" min="1" placeholder="Qty" aria-label="Quantity for ${escapeHtml(it.name)}" required>
        <input type="number" class="sir-cost" name="items[${tempId}][unit_cost]" min="0" step="0.01" value="${Number(it.unitPrice).toFixed(2)}" required aria-label="Unit cost for ${escapeHtml(it.name)}" title="Unit cost — pre-filled from the catalog, editable">
        <button type="button" class="sir-remove" onclick="removePrItemRow(this)" title="Remove"><i class="fas fa-trash" style="font-size:11px"></i></button>
    `;

    document.getElementById('selectedItemsList').appendChild(row);
}

function removePrItemRow(btn) {
    btn.closest('.selected-item-row').remove();
    const list = document.getElementById('selectedItemsList');
    if (!list.querySelector('.selected-item-row')) {
        list.innerHTML = '<div class="selected-items-empty" id="selectedItemsEmpty">No items added yet — search the catalog above.</div>';
    }
}

function openNewPrModal() {
    document.getElementById('selectedItemsList').innerHTML =
        '<div class="selected-items-empty" id="selectedItemsEmpty">No items added yet — search the catalog above.</div>';
    document.getElementById('prModal').style.display = 'flex';
    setTimeout(() => prItemSearchInput?.focus(), 50);
}

function prepNewPrSubmit() {
    if (!document.querySelector('#selectedItemsList .selected-item-row')) {
        alert('Please add at least one item — search the catalog above and click a result to add it.');
        return false;
    }
    return true;
}