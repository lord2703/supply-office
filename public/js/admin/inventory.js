// Admin inventory page.

// Fills the form to edit an item.
function openEdit(item) {
    document.getElementById('formTitle').textContent    = 'Edit Item';
    document.getElementById('formMethod').value         = 'PUT';
    document.getElementById('fieldName').value          = item.name;
    document.getElementById('fieldCategory').value      = item.category;
    document.getElementById('fieldUnit').value          = item.unit;
    document.getElementById('fieldQty').value           = item.quantity;
    document.getElementById('fieldReorder').value       = item.reorder_level;
    document.getElementById('fieldPrice').value         = Number(item.unit_price) > 0 ? item.unit_price : '';
    document.getElementById('submitLabel').textContent  = 'Update Item';
    document.getElementById('submitBtn').className      = 'btn-add btn-update';
    document.getElementById('cancelEdit').style.display = 'flex';
    document.getElementById('itemForm').action          = appUrl('/admin/inventory/' + item.id);
    document.getElementById('itemFormCard').scrollIntoView({ behavior: 'smooth' });
}

// Clears the form for a new item.
function resetForm() {
    document.getElementById('formTitle').textContent    = 'Add New Item';
    document.getElementById('formMethod').value         = 'POST';
    document.getElementById('itemForm').reset();
    document.getElementById('itemForm').action          = window.PAGE_CONFIG.storeUrl;
    document.getElementById('submitLabel').textContent  = 'Add Item';
    document.getElementById('submitBtn').className      = 'btn-add';
    document.getElementById('cancelEdit').style.display = 'none';
}

document.getElementById('searchInput').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#inventoryTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});