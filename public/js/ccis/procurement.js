/* ============================================================
   CCIS — Procurement page (PO / IAR / RIS)
   public/js/ccis/procurement.js
   ============================================================ */

/* ── Purchase Order — show the chosen Purchase Request's details ──
   Read-only: the server takes item/category/unit/quantity from the PR. */
(function () {
    const select = document.getElementById('poFromPr');
    if (!select) return;

    function fill() {
        const opt = select.options[select.selectedIndex];
        document.getElementById('poItemDesc').value = opt?.dataset.desc || '';
        document.getElementById('poCategory').value = opt?.dataset.cat  || '';
        document.getElementById('poUnit').value     = opt?.dataset.unit || '';
        document.getElementById('poQty').value      = opt?.dataset.qty  || '';
    }
    select.addEventListener('change', fill);
    fill();

    // "Raise PO" on the Purchase Requests page links here with ?from=<id>
    // — open the New PO modal with that request already picked.
    const from = new URLSearchParams(window.location.search).get('from');
    if (from && [...select.options].some(o => o.value === from)) {
        select.value = from;
        fill();
        document.getElementById('newPoModal').style.display = 'flex';
    }
})();

/* ── Edit a pending Purchase Order (delivery terms + remarks) ── */
function openEditPo(btn) {
    const d = btn.dataset;
    document.getElementById('editPoForm').action   = d.url;
    document.getElementById('editPoNo').textContent = d.no;
    document.getElementById('editPoItem').value     = d.item;
    document.getElementById('editPoRemarks').value  = d.remarks || '';

    // Keep a value saved earlier even if it's no longer one of the listed options
    const terms = document.getElementById('editPoTerms');
    if (d.terms && ![...terms.options].some(o => o.value === d.terms)) {
        terms.add(new Option(d.terms, d.terms));
    }
    terms.value = d.terms || '';

    document.getElementById('editPoModal').style.display = 'flex';
    setTimeout(() => terms.focus(), 50);
}

/* ── Inspection (IAR) — accept or reject what was delivered ── */
function openIarAccept(btn) {
    const d   = btn.dataset;
    const qty = document.getElementById('iarAcceptQty');
    document.getElementById('iarAcceptForm').action     = d.url;
    document.getElementById('iarAcceptNo').textContent  = d.no;
    document.getElementById('iarAcceptItem').value      = `${d.item} — ${d.qty} ${d.unit} delivered`;
    document.getElementById('iarAcceptRemarks').value   = '';
    qty.value = d.qty;
    qty.max   = d.qty;
    document.getElementById('iarAcceptModal').style.display = 'flex';
    setTimeout(() => qty.focus(), 50);
}

function openIarReject(btn) {
    const d = btn.dataset;
    document.getElementById('iarRejectForm').action     = d.url;
    document.getElementById('iarRejectNo').textContent  = d.no;
    document.getElementById('iarRejectItem').textContent = d.item;
    document.getElementById('iarRejectReason').value    = '';
    document.getElementById('iarRejectModal').style.display = 'flex';
    setTimeout(() => document.getElementById('iarRejectReason').focus(), 50);
}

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