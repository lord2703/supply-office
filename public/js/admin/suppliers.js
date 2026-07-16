/* public/js/admin/suppliers.js — extracted from suppliers.blade.php inline script */

// ── Search ────────────────────────────────────────────
document.getElementById('supplierSearch')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#supplierTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});

// ── Edit ──────────────────────────────────────────────
function openEdit(supplier) {
    document.getElementById('formTitle').textContent   = 'Edit Supplier';
    document.getElementById('formMethod').value        = 'PUT';
    document.getElementById('supplierForm').action     = '/admin/suppliers/' + supplier.id;
    document.getElementById('fieldName').value         = supplier.name;
    document.getElementById('fieldContact').value      = supplier.contact_person ?? '';
    document.getElementById('fieldEmail').value        = supplier.email ?? '';
    document.getElementById('fieldPhone').value        = supplier.phone ?? '';
    document.getElementById('fieldAddress').value      = supplier.address ?? '';
    document.getElementById('fieldStatus').value       = supplier.status;
    document.getElementById('submitLabel').textContent = 'Update Supplier';
    document.getElementById('submitBtn').className     = 'btn-add btn-update';
    document.getElementById('cancelEdit').style.display = 'flex';
    document.getElementById('supplierFormCard').scrollIntoView({ behavior: 'smooth' });
}

function resetForm() {
    document.getElementById('formTitle').textContent   = 'Add Supplier';
    document.getElementById('formMethod').value        = 'POST';
    document.getElementById('supplierForm').action     = window.PAGE_CONFIG.storeUrl;
    document.getElementById('supplierForm').reset();
    document.getElementById('submitLabel').textContent = 'Add Supplier';
    document.getElementById('submitBtn').className     = 'btn-add';
    document.getElementById('cancelEdit').style.display = 'none';
}
