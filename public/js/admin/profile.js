// Admin profile page.

// Switches the profile form between view and edit.
function toggleEdit() {
    const fields  = ['profileName', 'profileEmail'];
    const saveRow = document.getElementById('saveRow');
    const editing = saveRow.style.display !== 'none';
    fields.forEach(id => {
        document.getElementById(id).readOnly = editing;
    });
    saveRow.style.display = editing ? 'none' : 'flex';
    if (!editing) document.getElementById('profileName').focus();
}

// Opens the change password modal.
function openPasswordModal() {
    document.getElementById('passwordModal').style.display = 'flex';
}
// Closes the change password modal.
function closePasswordModal() {
    document.getElementById('passwordModal').style.display = 'none';
    document.getElementById('passwordModal').querySelector('form').reset();
}
// Close on overlay click
document.getElementById('passwordModal').addEventListener('click', function(e) {
    if (e.target === this) closePasswordModal();
});

// Shows or hides a password.
function togglePw(id, btn) {
    const input = document.getElementById(id);
    const hide  = input.type === 'password';
    input.type  = hide ? 'text' : 'password';
    btn.innerHTML = hide
        ? '<i class="fas fa-eye-slash"></i>'
        : '<i class="fas fa-eye"></i>';
}

// Reopen the modal when the password has errors
if (window.PAGE_CONFIG && window.PAGE_CONFIG.hasPasswordErrors) {
    document.addEventListener('DOMContentLoaded', () => openPasswordModal());
}