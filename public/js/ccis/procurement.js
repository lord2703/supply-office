/* ============================================================
   CCIS — Procurement page (PO / IAR / RIS)
   public/js/ccis/procurement.js
   ============================================================ */

/* ── Purchase Order — auto-fill from a chosen Purchase Request ──
   Quantity is the shortfall stock couldn't cover. A request's category
   or unit may not be in the fixed dropdowns (custom items, "Food"...),
   so add it as an option rather than leaving the required field blank. */
(function () {
    const select = document.getElementById('poFromPr');
    if (!select) return;

    function setSelect(id, value) {
        const el = document.getElementById(id);
        if (value && ![...el.options].some(o => o.value === value)) {
            el.add(new Option(value, value));
        }
        el.value = value || '';
    }

    select.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        if (!opt.value) return;

        document.getElementById('poItemDesc').value = opt.dataset.desc || '';
        setSelect('poCategory', opt.dataset.cat);
        setSelect('poUnit', opt.dataset.unit);
        document.getElementById('poQty').value = opt.dataset.qty || '';
    });

    // "Raise PO" on the Purchase Requests page links here with ?from=<id>
    // — open the New PO modal with that request already picked.
    const from = new URLSearchParams(window.location.search).get('from');
    if (from && [...select.options].some(o => o.value === from)) {
        select.value = from;
        select.dispatchEvent(new Event('change'));
        document.getElementById('newPoModal').style.display = 'flex';
    }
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