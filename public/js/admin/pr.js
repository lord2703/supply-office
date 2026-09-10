/* public/js/admin/pr.js — Admin PR tab: approve/reject a CCIS-submitted
   Purchase Request. Creation (the old item-search widget) moved to
   CCIS — see public/js/ccis/procurement.js. */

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

/* ── Approve modal — Admin enters the unit cost ── */
function openPrApproveModal(id, itemDescription, quantity) {
    document.getElementById('prApproveForm').action = '/admin/pr/' + id + '/approve';
    document.getElementById('prApproveInfo').textContent =
        `Approving "${itemDescription}" — ${quantity} unit(s). Enter the unit cost:`;
    document.getElementById('prApproveUnitCost').value = '';
    document.getElementById('prApproveModal').style.display = 'flex';
}

/* ── Reject modal — remarks required ── */
function openPrRejectModal(id, itemDescription) {
    document.getElementById('prRejectForm').action = '/admin/pr/' + id + '/reject';
    document.getElementById('prRejectInfo').textContent = `Rejecting "${itemDescription}":`;
    document.getElementById('prRejectRemarks').value = '';
    document.getElementById('prRejectModal').style.display = 'flex';
}