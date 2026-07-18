/* ============================================================
   Supply Office — RIS Page Scripts
   public/js/admin/ris.js
   ============================================================ */

const RISForm = (() => {

    const modal = document.getElementById('issueModal');
    const form  = document.getElementById('issueForm');

    function openIssue(r) {
        document.getElementById('issueItem').value      = r.inventory_item?.name ?? '—';
        document.getElementById('issueRequested').value = r.quantity_requested;
        document.getElementById('issueRisId').value      = r.id;
        document.getElementById('issueQty').value       = '';
        document.getElementById('issueQty').max         = r.quantity_requested;
        form.action = '/admin/ris/' + r.id + '/issue';
        modal.style.display = 'flex';
    }

    function closeModal() {
        modal.style.display = 'none';
        form.reset();
    }

    // Close on overlay click
    modal.addEventListener('click', e => {
        if (e.target === modal) closeModal();
    });

    return { openIssue, closeModal };
})();


/* ── Item select — show available stock ────────────────── */
(function () {
    const select    = document.getElementById('risItem');
    const stockDisp = document.getElementById('availableStock');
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


/* ── Filters ───────────────────────────────────────────── */
(function () {
    const search = document.getElementById('searchInput');
    const status = document.getElementById('statusFilter');
    const rows   = document.querySelectorAll('#risTable tbody tr');

    function filter() {
        const q    = search.value.toLowerCase();
        const stat = status.value;
        rows.forEach(row => {
            const matchQ    = row.textContent.toLowerCase().includes(q);
            const matchStat = !stat || row.dataset.status === stat;
            row.style.display = matchQ && matchStat ? '' : 'none';
        });
    }

    search.addEventListener('input',  filter);
    status.addEventListener('change', filter);
})();

// ── Reopen the Issue modal if its validation failed ─────
if (window.PAGE_CONFIG && window.PAGE_CONFIG.hasValidationErrors && window.PAGE_CONFIG.isIssueError) {
    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('issueModal').style.display = 'flex';
    });
}