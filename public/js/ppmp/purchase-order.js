/* ============================================================
   Supply Office — Purchase Order Page Scripts
   public/js/ppmp/purchase-order.js
   ============================================================ */

/* ── Filters ───────────────────────────────────────────── */
(function () {
    const search = document.getElementById('searchInput');
    const status = document.getElementById('statusFilter');
    const rows   = document.querySelectorAll('#poTable tbody tr');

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