/* public/js/admin/iar.js
   CCIS inspects deliveries; the Supply Office redelivers rejected ones. */

// ── Redeliver a delivery CCIS rejected ──────────────────
function openRedeliver(btn) {
    const d = btn.dataset;
    document.getElementById('redeliverForm').action       = d.url;
    document.getElementById('redeliverNo').textContent    = d.no;
    document.getElementById('redeliverItem').textContent  = d.item;
    document.getElementById('redeliverReason').textContent = d.reason ? 'CCIS said: ' + d.reason : '';
    document.getElementById('redeliverNote').value        = '';
    document.getElementById('redeliverModal').style.display = 'flex';
}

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
