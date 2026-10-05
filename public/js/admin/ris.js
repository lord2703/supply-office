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


/* ── Filters ───────────────────────────────────────────── */
(function () {
    const search = document.getElementById('searchInput');
    const status = document.getElementById('statusFilter');
    if (!search || !status) return;

    function filter() {
        const q    = search.value.toLowerCase();
        const stat = status.value;
        // Looked up on every filter so rows replaced after an action are included.
        document.querySelectorAll('#risTable tbody tr').forEach(row => {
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