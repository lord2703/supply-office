// Purchase Order tab of the admin Procurement page.

// Opens the deliver modal.
function openDeliverModal(id, poNo) {
    document.getElementById('deliverPoNo').value  = poNo;
    document.getElementById('deliverPoId').value  = id;
    document.getElementById('deliverForm').action = appUrl('/admin/po/' + id + '/deliver');
    document.getElementById('deliverModal').style.display = 'flex';
}

// Formats an amount in pesos.
const peso = n => '₱' + Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
let poCostQty = 0;

// Shows the delivery terms and remarks CCIS wrote on the PO, if any.
function showCcisNote(boxId, d) {
    const box = document.getElementById(boxId);
    box.querySelector('.po-ccis-note-terms').textContent = d.terms ? 'Delivery terms: ' + d.terms : '';
    box.querySelector('.po-ccis-note-remarks').textContent = d.remarks ? 'Remarks: ' + d.remarks : '';
    box.hidden = !d.terms && !d.remarks;
}

// Opens the cost modal to approve a PO or change its cost.
function openPoCostModal(btn) {
    const d = btn.dataset;
    const approving = d.mode === 'approve';
    poCostQty = Number(d.qty) || 0;

    document.getElementById('poApproveForm').action = d.url;
    document.getElementById('poCostTitle').textContent = (approving ? 'Approve ' : 'Edit Cost: ') + d.no;
    document.getElementById('poApproveInfo').textContent = `${d.item} — ${d.qty} ${d.unit}`;
    showCcisNote('poApproveNote', d);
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

// Updates the total in the cost modal.
function updatePoCostTotal() {
    const unit = parseFloat(document.getElementById('poApproveUnitCost').value) || 0;
    document.getElementById('poCostTotal').textContent = peso(unit * poCostQty);
}

// Opens the reject modal.
function openPoRejectModal(id, itemDescription, btn) {
    document.getElementById('poRejectForm').action = appUrl('/admin/po/' + id + '/reject');
    document.getElementById('poRejectInfo').textContent = `Rejecting "${itemDescription}":`;
    document.getElementById('poRejectRemarks').value = '';
    showCcisNote('poRejectNote', btn ? btn.dataset : {});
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

// Reopen the modal whose form has errors
if (window.PAGE_CONFIG && window.PAGE_CONFIG.hasValidationErrors) {
    const modalId = window.PAGE_CONFIG.isDeliverError ? 'deliverModal' : null;
    if (modalId) {
        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById(modalId).style.display = 'flex';
        });
    }
}