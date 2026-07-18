/* public/js/admin/settings.js — extracted from settings.blade.php inline script */

// ════════════════════════════════════════════════════════
// USER FORM
// ════════════════════════════════════════════════════════
function openEditUser(u) {
    document.getElementById('userFormTitle').textContent = 'Edit User';
    document.getElementById('userFormMethod').value      = 'PUT';
    document.getElementById('uFieldName').value          = u.name;
    document.getElementById('uFieldEmail').value         = u.email;
    document.getElementById('uFieldRole').value          = u.role;
    document.getElementById('uFieldStatus').value        = u.status;
    document.getElementById('uFieldPw').value            = '';
    document.getElementById('uFieldPw').required         = false;
    document.getElementById('pwRequired').style.display  = 'none';
    document.getElementById('pwNote').style.display      = 'inline';
    document.getElementById('uSubmitLabel').textContent  = 'Update User';
    document.getElementById('uSubmitBtn').className      = 'btn-add btn-update';
    document.getElementById('uCancelBtn').style.display  = 'flex';
    document.getElementById('userForm').action           = '/admin/settings/users/' + u.id;
    document.getElementById('userFormCard').scrollIntoView({ behavior:'smooth' });
}

function resetUserForm() {
    document.getElementById('userFormTitle').textContent = 'Add New User';
    document.getElementById('userFormMethod').value      = 'POST';
    document.getElementById('userForm').reset();
    document.getElementById('userForm').action           = window.PAGE_CONFIG.storeUrl;
    document.getElementById('uFieldPw').required         = true;
    document.getElementById('pwRequired').style.display  = 'inline';
    document.getElementById('pwNote').style.display      = 'none';
    document.getElementById('uSubmitLabel').textContent  = 'Add User';
    document.getElementById('uSubmitBtn').className      = 'btn-add';
    document.getElementById('uCancelBtn').style.display  = 'none';
}

// ════════════════════════════════════════════════════════
// PRICE TABLE — live total + grand total
// ════════════════════════════════════════════════════════
function updateTotal(input) {
    const id    = input.dataset.id;
    const qty   = parseFloat(input.dataset.qty) || 0;
    const price = parseFloat(input.value)        || 0;
    const el    = document.getElementById('total-' + id);
    if (el) {
        el.textContent = '₱' + (qty * price).toLocaleString('en-PH', {
            minimumFractionDigits: 2, maximumFractionDigits: 2
        });
    }

    // Recalculate grand total from ALL inputs (not just visible)
    let grand = 0;
    document.querySelectorAll('.price-input').forEach(inp => {
        grand += (parseFloat(inp.dataset.qty) || 0) * (parseFloat(inp.value) || 0);
    });
    const gt = document.getElementById('grandTotal');
    if (gt) gt.textContent = '₱' + grand.toLocaleString('en-PH', {
        minimumFractionDigits: 2, maximumFractionDigits: 2
    });

    input.style.borderColor = 'var(--orange)';
    input.style.background  = '#FDF6F0';
}

// ════════════════════════════════════════════════════════
// PRICE TABLE — pagination (5 per page)
// ════════════════════════════════════════════════════════
(function () {
    const PER_PAGE = 5;
    let page         = 1;
    let visibleRows  = [];

    const tbody   = document.getElementById('priceTableBody');
    const info    = document.getElementById('pricePageInfo');
    const btnWrap = document.getElementById('pricePageBtns');

    if (!tbody) return;

    function allRows() {
        return Array.from(tbody.querySelectorAll('tr.price-row'));
    }

    function applyFilter() {
        const q   = (document.getElementById('priceSearch')?.value   || '').toLowerCase().trim();
        const cat = (document.getElementById('priceCatFilter')?.value || '');

        visibleRows = allRows().filter(row => {
            const matchQ   = !q   || row.dataset.name.includes(q) || row.textContent.toLowerCase().includes(q);
            const matchCat = !cat || row.dataset.category === cat;
            return matchQ && matchCat;
        });

        page = 1;
        render();
    }

    function render() {
        const total      = visibleRows.length;
        const totalPages = Math.max(1, Math.ceil(total / PER_PAGE));
        if (page > totalPages) page = totalPages;

        const start = (page - 1) * PER_PAGE;
        const end   = start + PER_PAGE;

        // Hide all, then show current page slice
        allRows().forEach(r => r.style.display = 'none');
        visibleRows.forEach((r, i) => {
            r.style.display = (i >= start && i < end) ? '' : 'none';
        });

        // Info text
        const from = total === 0 ? 0 : start + 1;
        const to   = Math.min(end, total);
        info.textContent = `Showing ${from}–${to} of ${total} item${total !== 1 ? 's' : ''}`;

        // Page buttons
        btnWrap.innerHTML = '';
        btnWrap.appendChild(makeBtn('‹', page === 1, () => { page--; render(); }));

        for (let p = 1; p <= totalPages; p++) {
            const isActive = p === page;
            const btn = makeBtn(p, false, () => { page = p; render(); });
            if (isActive) {
                btn.style.background  = 'var(--orange, #D9622B)';
                btn.style.color       = '#fff';
                btn.style.borderColor = 'var(--orange, #D9622B)';
                btn.style.fontWeight  = '700';
            }
            btnWrap.appendChild(btn);
        }

        btnWrap.appendChild(makeBtn('›', page === totalPages, () => { page++; render(); }));
    }

    function makeBtn(label, disabled, onClick) {
        const btn = document.createElement('button');
        btn.type        = 'button';
        btn.textContent = label;
        btn.disabled    = disabled;
        Object.assign(btn.style, {
            padding:     '5px 11px',
            fontSize:    '12.5px',
            fontFamily:  "'Inter', sans-serif",
            border:      '1.5px solid var(--border, #e2e8f0)',
            borderRadius:'7px',
            background:  '#F8F9FC',
            color:       'var(--text, #0f172a)',
            cursor:      disabled ? 'not-allowed' : 'pointer',
            opacity:     disabled ? '0.4' : '1',
            transition:  'all .15s',
        });
        if (!disabled) btn.addEventListener('click', onClick);
        return btn;
    }

    // Expose for inline oninput / onchange
    window.priceFilterAndPage = applyFilter;

    // Init on load
    visibleRows = allRows();
    render();
})();