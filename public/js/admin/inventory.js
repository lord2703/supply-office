// Admin inventory page.

// Fills the form to edit an item.
function openEdit(item) {
    document.getElementById('formTitle').textContent    = 'Edit Item';
    document.getElementById('formMethod').value         = 'PUT';
    document.getElementById('editingId').value          = item.id;
    document.getElementById('itemForm').dataset.originalQty = item.quantity;
    document.getElementById('fieldQtyLabel').textContent = 'Quantity on Hand';
    document.getElementById('fieldAdjustReason').value  = '';
    document.getElementById('fieldAdjustNote').value    = '';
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
    updateAdjustBox();
    document.getElementById('itemFormCard').scrollIntoView({ behavior: 'smooth' });
}

// Clears the form for a new item.
function resetForm() {
    document.getElementById('formTitle').textContent    = 'Add New Item';
    document.getElementById('formMethod').value         = 'POST';
    document.getElementById('itemForm').reset();
    document.getElementById('editingId').value          = '';
    delete document.getElementById('itemForm').dataset.originalQty;
    document.getElementById('fieldQtyLabel').textContent = 'Initial Quantity';
    document.getElementById('itemForm').action          = window.PAGE_CONFIG.storeUrl;
    document.getElementById('submitLabel').textContent  = 'Add Item';
    document.getElementById('submitBtn').className      = 'btn-add';
    document.getElementById('cancelEdit').style.display = 'none';
    updateAdjustBox();
}

// Asks for a reason when an edit changes the quantity.
function updateAdjustBox() {
    const original = document.getElementById('itemForm').dataset.originalQty;
    const reason = document.getElementById('fieldAdjustReason');
    const changed = original !== undefined && original !== ''
        && Number(document.getElementById('fieldQty').value) !== Number(original);
    document.getElementById('adjustBox').hidden = !changed;
    reason.required = changed;
    document.getElementById('fieldAdjustNote').required = changed && reason.value === 'Other';
}

document.getElementById('fieldQty').addEventListener('input', updateAdjustBox);
document.getElementById('fieldAdjustReason').addEventListener('change', updateAdjustBox);

document.getElementById('searchInput').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#inventoryTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});