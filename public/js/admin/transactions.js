// Admin transactions page.

// Shows the stock of the selected item.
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

// Search
document.getElementById('txnSearch').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#txnTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});

// Reopen the modal when it has errors
if (window.PAGE_CONFIG && window.PAGE_CONFIG.hasValidationErrors) {
    document.getElementById('recordModal').style.display = 'flex';
}