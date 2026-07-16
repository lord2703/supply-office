/* public/js/admin/reports.js — extracted from reports.blade.php inline script */

// ── Tab switch ────────────────────────────────────────
function switchTab(tab, btn) {
    document.getElementById('tab-inventory').style.display = tab === 'inventory' ? '' : 'none';
    document.getElementById('tab-iur').style.display       = tab === 'iur'       ? '' : 'none';
    document.querySelectorAll('.report-tab').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}

// ── Auto-switch to IUR if filter was applied ──────────
@if(request('tab') === 'iur' || request('dept') || request('date_from'))
document.addEventListener('DOMContentLoaded', function() {
    switchTab('iur', document.querySelectorAll('.report-tab')[1]);
});
@endif

// ── Inventory filters ─────────────────────────────────
const search   = document.getElementById('reportSearch');
const catFil   = document.getElementById('categoryFilter');
const statFil  = document.getElementById('statusFilter');

function applyInventoryFilter() {
    const q    = search?.value.toLowerCase() || '';
    const cat  = catFil?.value  || '';
    const stat = statFil?.value || '';
    document.querySelectorAll('#reportTable tbody tr').forEach(row => {
        const matchQ    = row.textContent.toLowerCase().includes(q);
        const matchCat  = !cat  || row.dataset.category === cat;
        const matchStat = !stat || row.dataset.status   === stat;
        row.style.display = matchQ && matchCat && matchStat ? '' : 'none';
    });
}

search?.addEventListener('input',  applyInventoryFilter);
catFil?.addEventListener('change', applyInventoryFilter);
statFil?.addEventListener('change',applyInventoryFilter);

// ── IUR search ────────────────────────────────────────
document.getElementById('iurSearch')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#iurTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});
