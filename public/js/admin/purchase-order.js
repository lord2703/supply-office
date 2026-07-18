/* public/js/admin/purchase-order.js — extracted from purchase-order.blade.php inline script */

function openDeliverModal(id, poNo) {
    document.getElementById('deliverPoNo').value  = poNo;
    document.getElementById('deliverPoId').value  = id;
    document.getElementById('deliverForm').action = '/admin/po/' + id + '/deliver';
    document.getElementById('deliverModal').style.display = 'flex';
}

const poQty  = document.getElementById('poQty');
const poUnit = document.getElementById('poUnitCost');
const poTot  = document.getElementById('poTotal');
function computeTotal() {
    const q = parseFloat(poQty?.value)  || 0;
    const c = parseFloat(poUnit?.value) || 0;
    if (poTot) poTot.value = (q * c).toFixed(2);
}
poQty?.addEventListener('input',  computeTotal);
poUnit?.addEventListener('input', computeTotal);

document.getElementById('statusFilter')?.addEventListener('change', function () {
    const val = this.value;
    document.querySelectorAll('#poTable tbody tr').forEach(row => {
        row.style.display = !val || row.dataset.status === val ? '' : 'none';
    });
});

document.getElementById('searchInput')?.addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#poTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});

document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', e => { if (e.target === el) el.style.display = 'none'; });
});

// ── Reopen the modal that actually failed validation ──
if (window.PAGE_CONFIG && window.PAGE_CONFIG.hasValidationErrors) {
    const modalId = window.PAGE_CONFIG.isDeliverError ? 'deliverModal' : 'createPoModal';
    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById(modalId).style.display = 'flex';
    });
}