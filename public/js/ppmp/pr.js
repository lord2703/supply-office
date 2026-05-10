/* ============================================================
   Supply Office — PR Page Scripts
   public/js/ppmp/pr.js
   ============================================================ */

/* ── Filters ───────────────────────────────────────────── */
(function () {
    const search  = document.getElementById('searchInput');
    const status  = document.getElementById('statusFilter');
    const quarter = document.getElementById('quarterFilter');
    const rows    = document.querySelectorAll('#prTable tbody tr');

    function filter() {
        const q    = search.value.toLowerCase();
        const stat = status.value;
        const qtr  = quarter.value;
        rows.forEach(row => {
            const matchQ    = row.textContent.toLowerCase().includes(q);
            const matchStat = !stat || row.dataset.status  === stat;
            const matchQtr  = !qtr  || row.dataset.quarter === qtr;
            row.style.display = matchQ && matchStat && matchQtr ? '' : 'none';
        });
    }

    search.addEventListener('input',   filter);
    status.addEventListener('change',  filter);
    quarter.addEventListener('change', filter);
})();