// Activity Design tab of the admin Procurement page.

// Opens the reject modal of an Activity Design.
function openRejectModal(id, name) {
    document.getElementById('rejectInfo').innerHTML =
        'You are rejecting the activity design <strong>"' + escapeHtml(name) + '"</strong>. ' +
        'A reason is required and will be shown to the department.';
    document.getElementById('rejectForm').action = appUrl('/admin/activity-designs/' + id + '/reject');
    document.getElementById('rejectRemarks').value = '';
    document.getElementById('rejectError').style.display = 'none';
    document.getElementById('rejectModal').style.display = 'flex';
    setTimeout(() => document.getElementById('rejectRemarks').focus(), 60);
}

// Closes the reject modal.
function closeRejectModal() {
    document.getElementById('rejectModal').style.display = 'none';
}

// Checks that a reason was entered before rejecting.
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

// Search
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

