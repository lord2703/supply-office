// Requisition (RIS) tab of the admin Procurement page.

const RISForm = (() => {
    const modal = document.getElementById('issueModal');
    const form  = document.getElementById('issueForm');

    // Opens the issue modal.
    function openIssue(r) {
        document.getElementById('issueItem').value      = r.inventory_item?.name ?? '—';
        document.getElementById('issueRequested').value = r.quantity_requested;
        document.getElementById('issueRisId').value      = r.id;
        document.getElementById('issueQty').value       = '';
        document.getElementById('issueQty').max         = r.quantity_requested;
        form.action = appUrl('/admin/ris/' + r.id + '/issue');
        modal.style.display = 'flex';
    }

    // Closes a modal.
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

// Filters
(function () {
    const search = document.getElementById('searchInput');
    const status = document.getElementById('statusFilter');
    if (!search || !status) return;

    // Filters the RIS rows.
    function filter() {
        const q    = search.value.toLowerCase();
        const stat = status.value;
        document.querySelectorAll('#risTable tbody tr').forEach(row => {
            const matchQ    = row.textContent.toLowerCase().includes(q);
            const matchStat = !stat || row.dataset.status === stat;
            row.style.display = matchQ && matchStat ? '' : 'none';
        });
    }

    search.addEventListener('input',  filter);
    status.addEventListener('change', filter);
})();

// Reopen the issue modal when it has errors
if (window.PAGE_CONFIG && window.PAGE_CONFIG.hasValidationErrors && window.PAGE_CONFIG.isIssueError) {
    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('issueModal').style.display = 'flex';
    });
}