/* public/js/admin/iar.js
   Previously an empty file — IARForm was undefined, so clicking
   "Accept" on any IAR threw a ReferenceError and did nothing.
   The status filter and search box had no event listeners at all. */

const IARForm = (() => {
    const modal          = document.getElementById('acceptModal');
    const form           = document.getElementById('acceptForm');
    const modalIarId     = document.getElementById('modalIarId');
    const modalItem      = document.getElementById('modalItem');
    const modalDelivered = document.getElementById('modalDelivered');
    const modalAccepted  = document.getElementById('modalAccepted');

    function openAccept(iar) {
        modalIarId.value     = iar.id;
        modalItem.value      = iar.item_description;
        modalDelivered.value = iar.quantity_delivered;
        modalAccepted.value  = iar.quantity_delivered;
        modalAccepted.max    = iar.quantity_delivered;
        form.action          = '/admin/iar/' + iar.id + '/accept';
        modal.style.display  = 'flex';
    }

    function closeModal() {
        modal.style.display = 'none';
    }

    return { openAccept, closeModal };
})();

// ── Filters ────────────────────────────────────────────
function applyFilters() {
    const status = document.getElementById('statusFilter').value;
    const q      = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('#iarTable tbody tr').forEach(row => {
        const matchStatus = !status || row.dataset.status === status;
        const matchSearch = !q      || row.textContent.toLowerCase().includes(q);
        row.style.display = matchStatus && matchSearch ? '' : 'none';
    });
}

document.getElementById('statusFilter')?.addEventListener('change', applyFilters);
document.getElementById('searchInput')?.addEventListener('input', applyFilters);

// ── Close modal on backdrop click ───────────────────────
document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', e => { if (e.target === el) el.style.display = 'none'; });
});

// ── Reopen the Accept modal if validation failed ────────
if (window.PAGE_CONFIG && window.PAGE_CONFIG.hasValidationErrors) {
    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('acceptModal').style.display = 'flex';
    });
}