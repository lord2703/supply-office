// CCIS profile page.

// Switches the profile form between view and edit.
function toggleEdit() {
    const fields  = ['profileName', 'profileEmail'];
    const saveRow = document.getElementById('saveRow');
    const editing = saveRow.style.display === 'flex';
    fields.forEach(id => {
        const el = document.getElementById(id);
        el.readOnly = editing;
        el.classList.toggle('ccis-readonly', editing);
    });
    saveRow.style.display = editing ? 'none' : 'flex';
}
// Opens the change password modal.
function openPasswordModal()  { document.getElementById('passwordModal').style.display = 'flex'; }
// Closes the change password modal.
function closePasswordModal() { document.getElementById('passwordModal').style.display = 'none'; }
// Shows or hides a password.
function togglePw(id, btn) {
    const input = document.getElementById(id);
    const icon  = btn.querySelector('i');
    input.type     = input.type === 'password' ? 'text' : 'password';
    icon.className = input.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
}
document.querySelectorAll('.ccis-modal').forEach(el => {
    el.addEventListener('click', e => { if (e.target === el) el.style.display = 'none'; });
});
