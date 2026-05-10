/* ============================================================
   Supply Office — PPMP Dashboard Scripts
   public/js/ppmp/dashboard.js
   ============================================================ */

const PPMPForm = (() => {

    const form       = document.getElementById('ppmpForm');
    const formCard   = document.getElementById('ppmpFormCard');
    const formTitle  = document.getElementById('formTitle');
    const formMethod = document.getElementById('formMethod');
    const cancelBtn  = document.getElementById('cancelEdit');
    const submitBtn  = document.getElementById('submitBtn');
    const submitLbl  = document.getElementById('submitLabel');

    const fields = {
        desc     : document.getElementById('fieldDesc'),
        category : document.getElementById('fieldCategory'),
        unit     : document.getElementById('fieldUnit'),
        qty      : document.getElementById('fieldQty'),
        cost     : document.getElementById('fieldCost'),
        quarter  : document.getElementById('fieldQuarter'),
        year     : document.getElementById('fieldYear'),
        remarks  : document.getElementById('fieldRemarks'),
    };

    function openEdit(p) {
        formTitle.textContent   = 'Edit PPMP Item';
        formMethod.value        = 'PUT';
        fields.desc.value       = p.item_description;
        fields.category.value   = p.category;
        fields.unit.value       = p.unit;
        fields.qty.value        = p.quantity;
        fields.cost.value       = p.estimated_cost;
        fields.quarter.value    = p.quarter;
        fields.year.value       = p.fiscal_year;
        fields.remarks.value    = p.remarks ?? '';
        submitLbl.textContent   = 'Update Item';
        submitBtn.className     = 'btn-add btn-update';
        cancelBtn.style.display = 'flex';
        form.action             = '/admin/ppmp/' + p.id;
        formCard.scrollIntoView({ behavior: 'smooth' });
    }

    function reset() {
        formTitle.textContent   = 'Add PPMP Item';
        formMethod.value        = 'POST';
        form.reset();
        form.action             = STORE_URL;
        fields.year.value       = FISCAL_YEAR;
        submitLbl.textContent   = 'Add Item';
        submitBtn.className     = 'btn-add';
        cancelBtn.style.display = 'none';
    }

    return { openEdit, reset };
})();


/* ── Filters ───────────────────────────────────────────── */
(function () {
    const search  = document.getElementById('searchInput');
    const quarter = document.getElementById('quarterFilter');
    const status  = document.getElementById('statusFilter');
    const rows    = document.querySelectorAll('#ppmpTable tbody tr');

    function filter() {
        const q    = search.value.toLowerCase();
        const qtr  = quarter.value;
        const stat = status.value;
        rows.forEach(row => {
            const matchQ    = row.textContent.toLowerCase().includes(q);
            const matchQtr  = !qtr  || row.dataset.quarter === qtr;
            const matchStat = !stat || row.dataset.status  === stat;
            row.style.display = matchQ && matchQtr && matchStat ? '' : 'none';
        });
    }

    search.addEventListener('input',    filter);
    quarter.addEventListener('change',  filter);
    status.addEventListener('change',   filter);
})();