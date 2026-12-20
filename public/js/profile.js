// Profile page of both portals.

// Clears a modal's form and shows the modal.
function openModal(id) {
    const modal = document.getElementById(id);
    modal.querySelector('form').reset();
    modal.querySelectorAll('.pw-field-wrapper').forEach(w => {
        w.querySelector('input').type = 'password';
        w.querySelector('i').className = 'fas fa-eye';
    });
    modal.style.display = 'flex';
    modal.querySelector('form input:not([type="hidden"])').focus();
}

// Closes a modal.
function closeModal(id) {
    document.getElementById(id).style.display = 'none';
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
