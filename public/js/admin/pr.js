/* public/js/admin/pr.js — extracted from pr.blade.php inline script */

(function () {
    function pollStats() {
        fetch(window.PAGE_CONFIG.liveUrl, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            Object.keys(data).forEach(key => {
                const el = document.querySelector(`[data-stat="${key}"]`);
                if (el) el.textContent = data[key];
            });
        }).catch(() => {});
    }
    pollStats();
    setInterval(pollStats, 20000);
})();

function applyFilters() {
    const status  = document.getElementById('statusFilter').value;
    const quarter = document.getElementById('quarterFilter').value;
    const q       = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('#prTable tbody tr').forEach(row => {
        const matchStatus  = !status  || row.dataset.status  === status;
        const matchQuarter = !quarter || row.dataset.quarter === quarter;
        const matchSearch  = !q       || row.textContent.toLowerCase().includes(q);
        row.style.display = matchStatus && matchQuarter && matchSearch ? '' : 'none';
    });
}

document.getElementById('statusFilter') ?.addEventListener('change', applyFilters);
document.getElementById('quarterFilter')?.addEventListener('change', applyFilters);
document.getElementById('searchInput')  ?.addEventListener('input',  applyFilters);

if (window.PAGE_CONFIG && window.PAGE_CONFIG.hasValidationErrors) {
    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('prModal').style.display = 'flex';
    });
}