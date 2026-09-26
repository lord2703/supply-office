/* public/js/admin/settings.js — extracted from settings.blade.php inline script */

// ════════════════════════════════════════════════════════
// USER FORM
// ════════════════════════════════════════════════════════
function openEditUser(u) {
    document.getElementById('userFormTitle').textContent = 'Edit User';
    document.getElementById('userFormMethod').value      = 'PUT';
    document.getElementById('uFieldName').value          = u.name;
    document.getElementById('uFieldEmail').value         = u.email;
    document.getElementById('uFieldRole').value          = u.role;
    document.getElementById('uFieldStatus').value        = u.status;
    document.getElementById('uFieldPw').value            = '';
    document.getElementById('uFieldPw').required         = false;
    document.getElementById('pwRequired').style.display  = 'none';
    document.getElementById('pwNote').style.display      = 'inline';
    document.getElementById('uSubmitLabel').textContent  = 'Update User';
    document.getElementById('uSubmitBtn').className      = 'btn-add btn-update';
    document.getElementById('uCancelBtn').style.display  = 'flex';
    document.getElementById('userForm').action           = '/admin/settings/users/' + u.id;
    document.getElementById('userFormCard').scrollIntoView({ behavior:'smooth' });
}

function resetUserForm() {
    document.getElementById('userFormTitle').textContent = 'Add New User';
    document.getElementById('userFormMethod').value      = 'POST';
    document.getElementById('userForm').reset();
    document.getElementById('userForm').action           = window.PAGE_CONFIG.storeUrl;
    document.getElementById('uFieldPw').required         = true;
    document.getElementById('pwRequired').style.display  = 'inline';
    document.getElementById('pwNote').style.display      = 'none';
    document.getElementById('uSubmitLabel').textContent  = 'Add User';
    document.getElementById('uSubmitBtn').className      = 'btn-add';
    document.getElementById('uCancelBtn').style.display  = 'none';
}
