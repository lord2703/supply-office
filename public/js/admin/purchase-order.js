/* public/js/admin/purchase-order.js — Admin PO tab: approve/reject a
   CCIS-submitted Purchase Order, then Process/Deliver/Cancel as before.
   Creation (the old Create-PO form) moved to CCIS — see
   public/js/ccis/procurement.js. */

function openDeliverModal(id, poNo) {
    document.getElementById('deliverPoNo').value  = poNo;
    document.getElementById('deliverPoId').value  = id;
    document.getElementById('deliverForm').action = '/admin/po/' + id + '/deliver';
    document.getElementById('deliverModal').style.display = 'flex';
}

/* ── Approve modal — Admin enters the unit cost ── */
function openPoApproveModal(id, itemDescription, quantity) {
    document.getElementById('poApproveForm').action = '/admin/po/' + id + '/approve';
    document.getElementById('poApproveInfo').textContent =
        `Approving "${itemDescription}" — ${quantity} unit(s). Enter the unit cost:`;
    document.getElementById('poApproveUnitCost').value = '';
    document.getElementById('poApproveModal').style.display = 'flex';
}

/* ── Reject modal — remarks required ── */
function openPoRejectModal(id, itemDescription) {
    document.getElementById('poRejectForm').action = '/admin/po/' + id + '/reject';
    document.getElementById('poRejectInfo').textContent = `Rejecting "${itemDescription}":`;
    document.getElementById('poRejectRemarks').value = '';
    document.getElementById('poRejectModal').style.display = 'flex';
}

document.getElementById('statusFilter')?.addEventListener('change', function () {
    const val = this.value;
    document.querySelectorAll('#poTable tbody tr').forEach(row => {
        row.style.display = !val || row.dataset.status === val ? '' : 'none';
    });
});

document.getElementById('searchInput')?.addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#poTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});

document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', e => { if (e.target === el) el.style.display = 'none'; });
});

// ── Reopen the modal that actually failed validation ──
if (window.PAGE_CONFIG && window.PAGE_CONFIG.hasValidationErrors) {
    const modalId = window.PAGE_CONFIG.isDeliverError ? 'deliverModal' : null;
    if (modalId) {
        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById(modalId).style.display = 'flex';
        });
    }
}