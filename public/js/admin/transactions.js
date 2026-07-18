/* public/js/admin/transactions.js — extracted from transactions.blade.php inline script */

// ── Live polling ──────────────────────────────────────
window.livePollUrl = window.PAGE_CONFIG.liveUrl;
window.onLiveData  = function(data) {
    document.querySelectorAll('[data-stat="total"]').forEach(el => el.textContent = data.total);
    document.querySelectorAll('[data-stat="today"]').forEach(el => el.textContent = data.today);
    document.querySelectorAll('[data-stat="issued"]').forEach(el => el.textContent = data.total_issued);
};

// ── Stock helper ──────────────────────────────────────
function updateStock(sel) {
    const opt  = sel.options[sel.selectedIndex];
    const qty  = opt.dataset.qty  || 0;
    const unit = opt.dataset.unit || '';
    const info = document.getElementById('stockInfo');
    if (sel.value) {
        document.getElementById('availStock').textContent = qty;
        document.getElementById('availUnit').textContent  = unit;
        document.getElementById('txnQty').max             = qty;
        info.style.display = '';
    } else {
        info.style.display = 'none';
    }
}

// ── Search ────────────────────────────────────────────
document.getElementById('txnSearch').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#txnTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});

// ── Open modal if validation failed ──────────────────
if (window.PAGE_CONFIG && window.PAGE_CONFIG.hasValidationErrors) {
    document.getElementById('recordModal').style.display = 'flex';
}