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

/* ── Cost modal — the Supply Office sets the PO's actual unit cost when
   approving it, and can correct it while the PO is approved/processing. ── */
const peso = n => '₱' + Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
let poCostQty = 0;

function openPoCostModal(btn) {
    const d = btn.dataset;
    const approving = d.mode === 'approve';
    poCostQty = Number(d.qty) || 0;

    document.getElementById('poApproveForm').action = d.url;
    document.getElementById('poCostTitle').textContent = (approving ? 'Approve ' : 'Edit Cost — ') + d.no;
    document.getElementById('poApproveInfo').textContent = `${d.item} — ${d.qty} ${d.unit}`;
    document.getElementById('poCostEstimate').textContent = d.estimate
        ? `PR estimate: ${peso(d.estimate)} per ${d.unit}`
        : 'No estimate on the Purchase Request.';
    document.getElementById('poApproveUnitCost').value = d.cost || '';
    document.getElementById('poCostSubmit').innerHTML = approving
        ? '<i class="fas fa-check"></i> Approve'
        : '<i class="fas fa-floppy-disk"></i> Save Cost';
    updatePoCostTotal();
    document.getElementById('poApproveModal').style.display = 'flex';
    setTimeout(() => document.getElementById('poApproveUnitCost').focus(), 50);
}

function updatePoCostTotal() {
    const unit = parseFloat(document.getElementById('poApproveUnitCost').value) || 0;
    document.getElementById('poCostTotal').textContent = peso(unit * poCostQty);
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