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
        const groups = {};
        document.querySelectorAll('#adTable tbody tr[data-activity]').forEach(tr => {
            const gid = tr.dataset.activity;
            (groups[gid] ||= []).push(tr);
        });
        Object.values(groups).forEach(rows => {
            const matches = rows.some(tr => tr.textContent.toLowerCase().includes(q));
            rows.forEach(tr => { tr.style.display = matches ? '' : 'none'; });
        });
    });
});

// ── PPMP Details modal ─────────────────────────────────
function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[c]));
}

function openPpmpModal(activity) {
    document.getElementById('ppmpActivityName').textContent = activity.name;
    document.getElementById('ppmpForm').action = '/admin/activity-designs/' + activity.id + '/ppmp';

    document.getElementById('ppmpObjectOfExpenditure').value = activity.object_of_expenditure || '';
    document.getElementById('ppmpMode').value                = activity.mode_of_procurement || '';
    document.getElementById('ppmpPreProc').value              = activity.pre_procurement_conference || '';
    document.getElementById('ppmpSource').value                = activity.source_of_funds || '';
    document.getElementById('ppmpStart').value                = (activity.procurement_start || '').slice(0, 10);
    document.getElementById('ppmpEnd').value                  = (activity.procurement_end || '').slice(0, 10);
    document.getElementById('ppmpDelivery').value             = (activity.expected_delivery || '').slice(0, 10);
    document.getElementById('ppmpCode').value                 = activity.budget_code || '';

    const body = document.getElementById('ppmpItemsBody');
    body.innerHTML = '';
    (activity.item_requests || []).forEach(item => {
        const unitCost = parseFloat(item.unit_cost) || 0;
        const qty      = parseFloat(item.quantity_requested) || 0;

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${escapeHtml(item.item_description)}</td>
            <td>${item.quantity_requested}</td>
            <td>${escapeHtml(item.unit)}</td>
            <td><input type="number" step="0.01" min="0" class="ad-input ppmp-unit-cost"
                       name="item_costs[${item.id}]" value="${unitCost.toFixed(2)}"
                       oninput="recalcPpmpTotal()" data-qty="${qty}"></td>
            <td class="ppmp-row-total">₱${(unitCost * qty).toFixed(2)}</td>
        `;
        body.appendChild(tr);
    });

    recalcPpmpTotal();
    document.getElementById('ppmpModal').style.display = 'flex';
}

function closePpmpModal() {
    document.getElementById('ppmpModal').style.display = 'none';
}

function recalcPpmpTotal() {
    let grand = 0;
    document.querySelectorAll('#ppmpItemsBody tr').forEach(tr => {
        const input = tr.querySelector('.ppmp-unit-cost');
        if (!input) return;
        const qty   = parseFloat(input.dataset.qty) || 0;
        const cost  = parseFloat(input.value) || 0;
        const total = qty * cost;
        tr.querySelector('.ppmp-row-total').textContent = '₱' + total.toFixed(2);
        grand += total;
    });
    document.getElementById('ppmpGrandTotal').textContent = grand.toFixed(2);
}

document.getElementById('ppmpModal')?.addEventListener('click', e => {
    if (e.target.id === 'ppmpModal') closePpmpModal();
});