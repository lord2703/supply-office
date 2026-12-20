// Admin Users page.

// Clears a modal's form and shows the modal.
function openModal(id) {
    const modal = document.getElementById(id);
    modal.querySelector('form').reset();
    modal.querySelectorAll('.pw-field-wrapper').forEach(w => {
        w.querySelector('input').type = 'password';
        w.querySelector('i').className = 'fas fa-eye';
    });
    modal.style.display = 'flex';
}

// Closes a modal.
function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}

// Opens the Add User modal.
function openAddUser() {
    openModal('addUserModal');
    document.getElementById('addName').focus();
}

// Opens the Edit User modal with the user's details.
function openEditUser(btn) {
    const d = btn.dataset;
    openModal('editUserModal');
    document.getElementById('editUserForm').action = d.url;
    document.getElementById('editName').value      = d.name;
    document.getElementById('editEmail').value     = d.email;
    document.getElementById('editRole').value      = d.role;
    document.getElementById('editStatus').value    = d.status;
}

// Opens the Reset Password modal.
function openResetPassword(btn) {
    openModal('resetPwModal');
    document.getElementById('resetPwForm').action      = btn.dataset.url;
    document.getElementById('resetPwUser').textContent = btn.dataset.name;
    document.getElementById('resetPw').focus();
}

// Shows or hides a password.
function togglePw(id, btn) {
    const input = document.getElementById(id);
    const hide  = input.type === 'password';
    input.type  = hide ? 'text' : 'password';
    btn.querySelector('i').className = hide ? 'fas fa-eye-slash' : 'fas fa-eye';
}

// Close modals on backdrop click
document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('mousedown', e => { if (e.target === el) el.style.display = 'none'; });
});
