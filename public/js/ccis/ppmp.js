// PPMP tab of the CCIS Procurement page.

// Fills the fields of a form; fields without a value are emptied.
function fillPpmpForm(form, values) {
    [...form.elements].forEach(field => {
        if (!field.name || ['_token', '_method'].includes(field.name) || field.type === 'checkbox') return;
        if (field.tagName === 'SELECT' && values[field.name] == null) field.selectedIndex = 0;
        else field.value = values[field.name] ?? '';
    });
}

// Points a form at the record being edited, or at a new one.
function aimPpmpForm(form, url, editing) {
    form.action = url;
    form.elements._method.disabled = !editing;
}

// Opens a window and moves to its first field.
function showPpmpModal(id, firstField) {
    document.getElementById(id).style.display = 'flex';
    setTimeout(() => document.getElementById(firstField).focus(), 50);
}

// Closes a window.
function closePpmpModal(id) {
    document.getElementById(id).style.display = 'none';
}

// Opens the New PPMP window, or the details of the open PPMP when its button is given.
function openPpmpHead(btn) {
    const form = document.getElementById('ppmpHeadForm');
    const editing = !!btn;
    aimPpmpForm(form, editing ? btn.dataset.url : form.dataset.store, editing);
    fillPpmpForm(form, JSON.parse(editing ? btn.dataset.head : form.dataset.new));

    // The year and unit decide the number, so they stay as they are.
    ['fiscal_year', 'end_user'].forEach(name => { form.elements[name].disabled = editing; });
    document.getElementById('ppmpCopy').style.display = editing ? 'none' : 'flex';
    document.getElementById('ppmpHeadTitle').textContent = editing ? 'PPMP Details' : 'New PPMP';
    showPpmpModal('ppmpHeadModal', editing ? 'ppmpType' : 'ppmpYear');
}

// Opens the item window. A new item starts with the schedule and funds of the last one.
function openPpmpItem(btn) {
    const form = document.getElementById('ppmpItemForm');
    const editing = !!btn.dataset.item;
    aimPpmpForm(form, btn.dataset.url, editing);
    fillPpmpForm(form, JSON.parse(btn.dataset.item || btn.dataset.last || 'null') || {});
    document.getElementById('ppmpItemTitle').textContent = editing ? 'Edit Item' : 'Add Item';
    sumPpmpItem();
    showPpmpModal('ppmpItemModal', 'ppmpItemName');
}

// Shows the quantity times unit cost.
function sumPpmpItem() {
    const total = Number(document.getElementById('ppmpQty').value) * Number(document.getElementById('ppmpCost').value);
    document.getElementById('ppmpSum').textContent = total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// Fills the unit, cost and description of an item chosen from the list.
function fillFromCatalog(name) {
    const option = [...document.querySelectorAll('#ppmpCatalog option')].find(o => o.value === name);
    if (!option) return;
    document.getElementById('ppmpItemUnit').value = option.dataset.unit || '';
    if (Number(option.dataset.cost) > 0) document.getElementById('ppmpCost').value = option.dataset.cost;
    const description = document.getElementById('ppmpDescription');
    if (!description.value || description.dataset.filled === description.value) {
        description.value = name;
        description.dataset.filled = name;
    }
    sumPpmpItem();
}

document.addEventListener('input', e => {
    if (e.target.id === 'ppmpItemName') fillFromCatalog(e.target.value);
    if (['ppmpQty', 'ppmpCost'].includes(e.target.id)) sumPpmpItem();

    // Adds the slash of MM/YYYY while typing
    if (e.target.classList.contains('ppmp-month') && e.inputType !== 'deleteContentBackward' && /^\d{2,6}$/.test(e.target.value)) {
        e.target.value = e.target.value.slice(0, 2) + '/' + e.target.value.slice(2);
    }
});

// Close windows on backdrop click
document.addEventListener('click', e => {
    if (e.target.matches('.ccis-modal')) e.target.style.display = 'none';
});
