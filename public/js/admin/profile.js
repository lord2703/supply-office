/* public/js/admin/profile.js — extracted from profile.blade.php inline script */

// Profile edit toggle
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

// Password modal
function openPasswordModal() {
    document.getElementById('passwordModal').style.display = 'flex';
}
function closePasswordModal() {
    document.getElementById('passwordModal').style.display = 'none';
    document.getElementById('passwordModal').querySelector('form').reset();
}
// Close on overlay click
document.getElementById('passwordModal').addEventListener('click', function(e) {
    if (e.target === this) closePasswordModal();
});

// Password toggle
function togglePw(id, btn) {
    const input = document.getElementById(id);
    const hide  = input.type === 'password';
    input.type  = hide ? 'text' : 'password';
    btn.innerHTML = hide
        ? '<i class="fas fa-eye-slash"></i>'
        : '<i class="fas fa-eye"></i>';
}

// Auto-open modal if password errors exist
@if($errors->has('current_password') || $errors->has('password'))
    document.addEventListener('DOMContentLoaded', () => openPasswordModal());
@endif
