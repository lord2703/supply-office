/* ============================================================
   CCIS — Procurement page (PR / PO / IAR / RIS)
   public/js/ccis/procurement.js
   ============================================================ */

/* ── Purchase Request modal + item-search widget ──
   Same interaction as the "New Activity Design"/"New Request" widgets
   elsewhere in the CCIS portal: type to filter the catalog, click a
   result to add it. No unit cost here — CCIS doesn't set pricing. */
const PrForm = (() => {
    let tempIdSeq = 0;

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
        }[c]));
    }

    const searchInput = document.getElementById('prItemSearchInput');
    const results     = document.getElementById('prItemSearchResults');

    searchInput?.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        if (!q) { results.style.display = 'none'; return; }

        const catalog = window.PR_ITEM_CATALOG || [];
        const matches = catalog.filter(it => it.name.toLowerCase().includes(q)).slice(0, 8);

        const html = matches.map(it => `
            <div class="item-search-result" onclick="PrForm.addItem(${it.id})">
                <span>${escapeHtml(it.name)}</span>
                <span class="item-search-meta">${escapeHtml(it.category)} · ${escapeHtml(it.unit)}</span>
            </div>`).join('');

        results.innerHTML = html || '<div style="padding:12px 14px;font-size:12.5px;color:#94a3b8">No matching items in the catalog.</div>';
        results.style.display = 'block';
    });

    document.addEventListener('click', e => {
        if (results && !results.contains(e.target) && e.target !== searchInput) {
            results.style.display = 'none';
        }
    });

    function resetSearchBox() {
        searchInput.value = '';
        results.style.display = 'none';
        searchInput.focus();
    }

    function addItem(id) {
        const it = (window.PR_ITEM_CATALOG || []).find(x => x.id === id);
        if (!it) return;

        const existing = document.querySelector(`.selected-item-row[data-inv-id="${id}"]`);
        if (existing) {
            existing.querySelector('.sir-qty')?.focus();
            resetSearchBox();
            return;
        }

        document.getElementById('prSelectedItemsEmpty')?.remove();

        const tempId = tempIdSeq++;
        const row = document.createElement('div');
        row.className      = 'selected-item-row';
        row.dataset.tempId = tempId;
        row.dataset.invId  = id;

        row.innerHTML = `
            <input type="hidden" name="items[${tempId}][inventory_item_id]" value="${it.id}">
            <div class="sir-name">${escapeHtml(it.name)}<span class="sir-meta">${escapeHtml(it.category)} · ${escapeHtml(it.unit)}</span></div>
            <input type="number" class="sir-qty" name="items[${tempId}][quantity]" min="1" placeholder="Qty" aria-label="Quantity for ${escapeHtml(it.name)}" required>
            <button type="button" class="sir-remove" onclick="PrForm.removeItem(this)" title="Remove"><i class="fas fa-trash" style="font-size:11px"></i></button>
        `;

        document.getElementById('prSelectedItemsList').appendChild(row);
        resetSearchBox();
    }

    function removeItem(btn) {
        btn.closest('.selected-item-row').remove();
        const list = document.getElementById('prSelectedItemsList');
        if (!list.querySelector('.selected-item-row')) {
            list.innerHTML = '<div class="selected-items-empty" id="prSelectedItemsEmpty">No items added yet — search the catalog above.</div>';
        }
    }

    function open() {
        document.getElementById('newPrModal').style.display = 'flex';
        setTimeout(() => searchInput?.focus(), 50);
    }

    function close() {
        document.getElementById('newPrModal').style.display = 'none';
    }

    function validate() {
        if (!document.querySelector('#prSelectedItemsList .selected-item-row')) {
            alert('Please add at least one item — search the catalog above and click a result to add it.');
            return false;
        }
        return true;
    }

    return { addItem, removeItem, open, close, validate };
})();

/* ── Purchase Order — auto-fill from a chosen approved PR ── */
(function () {
    const select = document.getElementById('poFromPr');
    if (!select) return;

    select.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        if (!opt.value) return;

        document.getElementById('poItemDesc').value = opt.dataset.desc || '';
        document.getElementById('poCategory').value = opt.dataset.cat  || '';
        document.getElementById('poUnit').value      = opt.dataset.unit || '';
        document.getElementById('poQty').value       = opt.dataset.qty  || '';
    });
})();

/* ── Requisition — show available stock for the selected item ── */
(function () {
    const select    = document.getElementById('risItem');
    const stockDisp = document.getElementById('risAvailableStock');
    const qtyInput  = document.getElementById('risQty');
    if (!select) return;

    select.addEventListener('change', function () {
        const opt   = this.options[this.selectedIndex];
        const stock = opt.dataset.stock ?? '';
        const unit  = opt.dataset.unit  ?? '';
        stockDisp.value = stock ? `${stock} ${unit}` : '';
        qtyInput.max    = stock || '';
    });
})();

/* ── Close any modal on overlay click ── */
document.querySelectorAll('.ccis-modal').forEach(el => {
    el.addEventListener('click', e => { if (e.target === el) el.style.display = 'none'; });
});