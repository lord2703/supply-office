/* public/js/admin/departments.js — extracted from departments.blade.php inline script */

const DeptForm = (() => {
    const form       = document.getElementById('deptForm');
    const formCard   = document.getElementById('deptFormCard');
    const formTitle  = document.getElementById('formTitle');
    const formMethod = document.getElementById('formMethod');
    const cancelBtn  = document.getElementById('cancelEdit');
    const submitBtn  = document.getElementById('submitBtn');
    const submitLbl  = document.getElementById('submitLabel');
    const fieldName  = document.getElementById('fieldName');
    const fieldDesc  = document.getElementById('fieldDesc');

    function openEdit(d) {
        formTitle.textContent   = 'Edit Department';
        formMethod.value        = 'PUT';
        fieldName.value         = d.name;
        fieldDesc.value         = d.description ?? '';
        submitLbl.textContent   = 'Update Department';
        submitBtn.className     = 'btn-add btn-update';
        cancelBtn.style.display = 'flex';
        form.action             = '/admin/departments/' + d.id;
        formCard.scrollIntoView({ behavior: 'smooth' });
    }

    function reset() {
        formTitle.textContent   = 'Add Department';
        formMethod.value        = 'POST';
        form.reset();
        form.action             = window.PAGE_CONFIG.storeUrl;
        submitLbl.textContent   = 'Add Department';
        submitBtn.className     = 'btn-add';
        cancelBtn.style.display = 'none';
    }

    return { openEdit, reset };
})();

document.getElementById('searchInput').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#deptTable tbody tr').forEach(r => {
        r.style.display = r.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});