/* ============================================================
   Supply Office — Activity Designs (Admin)
   public/js/admin/activity-designs.js
   ============================================================ */

function openRejectModal(id, name) {
    document.getElementById('rejectInfo').innerHTML =
        'You are rejecting the activity design <strong>"' + name + '"</strong>. ' +
        'A reason is required and will be shown to the department.';
    document.getElementById('rejectForm').action = '/admin/activity-designs/' + id + '/reject';
    document.getElementById('rejectRemarks').value = '';
    document.getElementById('rejectError').style.display = 'none';
    document.getElementById('rejectModal').style.display = 'flex';
    setTimeout(() => document.getElementById('rejectRemarks').focus(), 60);
}

function closeRejectModal() {
    document.getElementById('rejectModal').style.display = 'none';
}

function validateReject() {
    const val = document.getElementById('rejectRemarks').value.trim();
    const err = document.getElementById('rejectError');
    if (val.length < 5) {
        err.textContent = 'Please provide a meaningful reason (at least 5 characters).';
        err.style.display = 'block';
        return false;
    }
    return true;
}

// ── Simple client-side search across the grid ─────────
// Rows are grouped per activity (multiple <tr> can share one activity via
// rowspan cells), so search must show/hide whole groups together — hiding
// a single row within a group would orphan its rowspan'd cells.
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('searchInput');
    if (!searchInput) return;

    searchInput.addEventListener('input', function () {
        const q = this.value.toLowerCase();
        document.querySelectorAll('#adTable tbody tr').forEach(tr => {
            tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
});

