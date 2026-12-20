// Admin reports page.

// Switches between the report tabs.
function switchTab(tab, btn) {
    ['inventory', 'iur', 'ris'].forEach(name => {
        document.getElementById(`tab-${name}`).style.display = tab === name ? '' : 'none';
    });
    document.querySelectorAll('.report-tab').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}

// Period filters: a button or a month fills in the dates and shows the report right away.
document.querySelectorAll('[data-period-form]').forEach(form => {
    const month = form.querySelector('[data-period-month]');
    const year  = form.querySelector('[data-period-year]');

    const show = (from, to) => {
        form.elements.date_from.value = from;
        form.elements.date_to.value   = to;
        form.requestSubmit();
    };

    const showMonth = () => {
        if (month.value === '') return;
        const first = Number(month.value) || 1, last = Number(month.value) || 12;
        const pad   = number => String(number).padStart(2, '0');
        // Day 0 of the next month is the last day of this one
        show(`${year.value}-${pad(first)}-01`, `${year.value}-${pad(last)}-${new Date(year.value, last, 0).getDate()}`);
    };

    form.querySelectorAll('.period-btn').forEach(btn => btn.addEventListener('click', () => show(btn.dataset.from, btn.dataset.to)));
    month.addEventListener('change', showMonth);
    year.addEventListener('change', showMonth);
    document.querySelectorAll(`[data-period-submit][form="${form.id}"]`).forEach(select => select.addEventListener('change', () => form.requestSubmit()));
});

// Search boxes and dropdowns of each report. The rows carry the dropdown values as data attributes.
const REPORTS = {
    inventory: {
        table: 'reportTable', count: 'reportCount', search: 'reportSearch',
        selects: { category: 'categoryFilter', status: 'statusFilter' },
    },
    iur: {
        table: 'iurTable', count: 'iurCount', search: 'iurSearch',
        selects: { category: 'iurCategory', recipient: 'iurRecipient' },
    },
};

// Gets the text of a row for searching, without the row number of the inventory report.
function rowText(row, type) {
    return [...row.cells].slice(type === 'inventory' ? 1 : 0)
        .map(cell => cell.textContent.trim()).join('\n').toLowerCase();
}

// Shows the rows that match the filters and makes Print and Export use the same filters.
function applyReportFilter(type) {
    const report = REPORTS[type];
    const search = document.getElementById(report.search).value.trim();
    const chosen = Object.entries(report.selects).map(([key, id]) => [key, document.getElementById(id).value]);

    let shown = 0;
    document.querySelectorAll(`#${report.table} tbody tr:not(.js-none)`).forEach(row => {
        const match = rowText(row, type).includes(search.toLowerCase())
            && chosen.every(([key, value]) => !value || row.dataset[key] === value);
        row.style.display = match ? '' : 'none';
        if (match) shown++;
    });
    document.getElementById(report.count).textContent = shown;
    document.querySelector(`#${report.table} .js-none`).style.display = shown ? 'none' : '';

    document.querySelectorAll(`[data-report-link="${type}"]`).forEach(link => {
        const url = new URL(link.href);
        [...chosen, ['search', search]].forEach(([key, value]) => {
            if (value) url.searchParams.set(key, value);
            else url.searchParams.delete(key);
        });
        link.href = url;
    });
}

Object.entries(REPORTS).forEach(([type, report]) => {
    const apply = () => applyReportFilter(type);
    document.getElementById(report.search).addEventListener('input', apply);
    Object.values(report.selects).forEach(id => document.getElementById(id).addEventListener('change', apply));
    // Browsers put back the old choices on reload or Back, so apply them once the page is shown
    window.addEventListener('pageshow', apply);
});
