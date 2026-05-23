@extends('layouts.admin')
@section('title', 'Settings')
@section('page-title', 'Settings')

@section('content')

@if(session('success'))
    <div class="alert-success-msg" style="margin-bottom:16px">
        <i class="fas fa-circle-check"></i> {{ session('success') }}
    </div>
@endif
@if(session('price_success'))
    <div class="alert-success-msg" style="margin-bottom:16px">
        <i class="fas fa-circle-check"></i> {{ session('price_success') }}
    </div>
@endif
@if($errors->any())
    <div class="alert-error-msg" style="margin-bottom:16px">
        <i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}
    </div>
@endif

<div class="settings-layout">

    {{-- ══ SYSTEM SETTINGS ════════════════════════════ --}}
    <div class="section-card">
        <div class="section-title-row" style="margin-bottom:20px">
            <i class="fas fa-gear"></i>
            <h3>System Settings</h3>
        </div>
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf @method('PUT')
            <div class="settings-group">
                <div class="settings-row">
                    <div class="settings-label">
                        <span>System Name</span>
                        <small>Name displayed across the system</small>
                    </div>
                    <input type="text" name="system_name"
                           value="{{ $settings['system_name'] ?? 'Supply Office' }}">
                </div>
                <div class="settings-row">
                    <div class="settings-label">
                        <span>Institution</span>
                        <small>University or campus name</small>
                    </div>
                    <input type="text" name="institution"
                           value="{{ $settings['institution'] ?? 'University of Antique – TLMC' }}">
                </div>
                <div class="settings-row">
                    <div class="settings-label">
                        <span>Low Stock Threshold</span>
                        <small>Default minimum before "Low Stock" triggers</small>
                    </div>
                    <input type="number" name="low_stock_threshold" min="1" style="width:120px"
                           value="{{ $settings['low_stock_threshold'] ?? 10 }}">
                </div>
                <div class="settings-row">
                    <div class="settings-label">
                        <span>Items Per Page</span>
                        <small>Number of rows shown in tables</small>
                    </div>
                    <select name="per_page">
                        @foreach([10,15,20,25,50] as $n)
                            <option value="{{ $n }}" {{ ($settings['per_page'] ?? 15) == $n ? 'selected' : '' }}>
                                {{ $n }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="settings-save-row">
                <button type="submit" class="btn-save-settings">
                    <i class="fas fa-floppy-disk"></i> Save Settings
                </button>
            </div>
        </form>
    </div>

    {{-- ══ USER MANAGEMENT ════════════════════════════ --}}
    <div class="inv-layout" style="margin-top:24px">

        {{-- Left: Users Table --}}
        <div class="inv-main">
            <div class="section-card">
                <div class="section-title-row" style="margin-bottom:16px">
                    <i class="fas fa-users-gear"></i>
                    <h3>User Management</h3>
                </div>
                <div class="table-wrapper">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($users as $i => $user)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td class="item-name-cell">{{ $user->name }}</td>
                                <td style="color:var(--muted);font-size:13px">{{ $user->email }}</td>
                                <td>
                                    @php
                                        $roleColors = [
                                            'admin' => 'background:rgba(245,197,24,0.12);color:#92700A',
                                            'ppmp'  => 'background:rgba(59,130,246,0.12);color:#1D4ED8',
                                            'ccis'  => 'background:rgba(22,163,74,0.12);color:#15803D',
                                        ];
                                        $rc = $roleColors[$user->role] ?? 'background:#F1F5F9;color:#64748B';
                                    @endphp
                                    <span style="display:inline-block;padding:3px 10px;border-radius:20px;font-size:11.5px;font-weight:600;{{ $rc }}">
                                        {{ ucfirst($user->role) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge {{ $user->status === 'active' ? 'in' : 'out' }}">
                                        {{ ucfirst($user->status) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <button class="btn-edit" title="Edit"
                                                onclick="openEditUser({{ $user }})">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                        @if(Auth::id() !== $user->id)
                                        <form method="POST"
                                              action="{{ route('admin.settings.users.destroy', $user->id) }}"
                                              onsubmit="return confirm('Delete this user?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn-delete" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="empty-row">
                                    <i class="fas fa-users"></i> No users found.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Right: Add / Edit User Form --}}
        <div class="inv-side">
            <div class="section-card" id="userFormCard">
                <div class="section-title-row" style="margin-bottom:20px">
                    <i class="fas fa-user-plus"></i>
                    <h3 id="userFormTitle">Add New User</h3>
                </div>

                <form method="POST" action="{{ route('admin.settings.users.store') }}" id="userForm">
                    @csrf
                    <input type="hidden" name="_method" id="userFormMethod" value="POST">

                    <div class="form-group">
                        <label>Username <span class="req">*</span></label>
                        <input type="text" name="name" id="uFieldName"
                               placeholder="e.g., admin, ppmp, ccis" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address <span class="req">*</span></label>
                        <input type="email" name="email" id="uFieldEmail"
                               placeholder="user@ua-tlmc.edu.ph" required>
                    </div>
                    <div class="form-group">
                        <label>Role <span class="req">*</span></label>
                        <select name="role" id="uFieldRole" required>
                            <option value="admin">Admin (Supply Officer)</option>
                            <option value="ppmp">PPMP</option>
                            <option value="ccis">CCIS</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status <span class="req">*</span></label>
                        <select name="status" id="uFieldStatus" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Password
                            <span id="pwRequired" class="req">*</span>
                            <small id="pwNote" style="display:none;color:var(--muted)">(leave blank to keep)</small>
                        </label>
                        <input type="password" name="password" id="uFieldPw"
                               placeholder="Min. 8 characters" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="password_confirmation"
                               placeholder="Repeat password">
                    </div>

                    <div class="form-actions">
                        <button type="button" class="btn-cancel" id="uCancelBtn"
                                onclick="resetUserForm()" style="display:none">
                            <i class="fas fa-xmark"></i> Cancel
                        </button>
                        <button type="submit" class="btn-add" id="uSubmitBtn">
                            <i class="fas fa-user-plus"></i>
                            <span id="uSubmitLabel">Add User</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    {{-- ══ ITEM PRICING ════════════════════════════════ --}}
    <div class="section-card" style="margin-top:24px">
        <div class="section-header">
            <div class="section-title-row">
                <i class="fas fa-tag"></i>
                <h3>Item Unit Prices</h3>
            </div>
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                <div class="search-box">
                    <i class="fas fa-magnifying-glass"></i>
                    <input type="text" id="priceSearch" placeholder="Search items..."
                           oninput="priceFilterAndPage()">
                </div>
                <select class="filter-select" id="priceCatFilter" onchange="priceFilterAndPage()">
                    <option value="">All Categories</option>
                    <option value="Stationery">Stationery</option>
                    <option value="Furniture">Furniture</option>
                    <option value="Cleaning">Cleaning</option>
                    <option value="Electronics">Electronics</option>
                    <option value="Others">Others</option>
                </select>
            </div>
        </div>

        <p style="font-size:13px;color:var(--muted);margin-bottom:16px">
            <i class="fas fa-info-circle" style="color:var(--gold)"></i>
            Set the official unit price for each item. These prices are used as reference for procurement planning and total inventory valuation.
        </p>

        <form method="POST" action="{{ route('admin.settings.prices.update') }}">
            @csrf @method('PUT')

            <div class="table-wrapper">
                <table class="data-table" id="priceTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>Unit</th>
                            <th>In Stock</th>
                            <th style="min-width:180px">Unit Price (₱)</th>
                            <th>Total Value</th>
                        </tr>
                    </thead>
                    <tbody id="priceTableBody">
                        @forelse($items as $i => $item)
                        <tr class="price-row"
                            data-category="{{ $item->category }}"
                            data-name="{{ strtolower($item->name) }}">
                            <td style="color:var(--muted);font-size:12px">{{ $i + 1 }}</td>
                            <td class="item-name-cell">{{ $item->name }}</td>
                            <td>
                                <span style="background:#F0F9FF;color:#0369A1;padding:3px 9px;border-radius:20px;font-size:11.5px;font-weight:600">
                                    {{ $item->category }}
                                </span>
                            </td>
                            <td style="color:var(--muted);font-size:13px">{{ $item->unit }}</td>
                            <td>
                                @if($item->quantity === 0)
                                    <span style="color:#DC2626;font-weight:700">0 {{ $item->unit }}</span>
                                @elseif($item->quantity <= $item->reorder_level)
                                    <span style="color:#D97706;font-weight:700">{{ $item->quantity }} {{ $item->unit }}</span>
                                @else
                                    <span style="color:#16A34A;font-weight:700">{{ $item->quantity }} {{ $item->unit }}</span>
                                @endif
                            </td>
                            <td>
                                <div style="position:relative;max-width:160px">
                                    <span style="position:absolute;left:11px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:13px;font-weight:600;pointer-events:none">₱</span>
                                    <input type="number"
                                           name="prices[{{ $item->id }}]"
                                           value="{{ number_format($item->unit_price, 2, '.', '') }}"
                                           min="0" step="0.01"
                                           placeholder="0.00"
                                           class="price-input"
                                           data-id="{{ $item->id }}"
                                           data-qty="{{ $item->quantity }}"
                                           oninput="updateTotal(this)"
                                           style="width:100%;padding:8px 10px 8px 26px;border:1.5px solid var(--border);border-radius:9px;font-size:13.5px;font-family:'Inter',sans-serif;color:var(--text);background:#F8F9FC;outline:none;transition:border-color .2s,box-shadow .2s">
                                </div>
                            </td>
                            <td>
                                <span id="total-{{ $item->id }}" style="font-weight:700;color:var(--text)">
                                    ₱{{ number_format($item->unit_price * $item->quantity, 2) }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="empty-row">
                                <i class="fas fa-tag"></i> No inventory items found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination row --}}
            <div style="display:flex;align-items:center;justify-content:space-between;margin-top:14px;flex-wrap:wrap;gap:8px">
                <span id="pricePageInfo" style="font-size:12.5px;color:var(--muted)"></span>
                <div id="pricePageBtns" style="display:flex;gap:5px;flex-wrap:wrap"></div>
            </div>

            {{-- Grand Total + Save --}}
            @php $totalValue = $items->sum(fn($i) => $i->unit_price * $i->quantity); @endphp
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:16px;padding:16px 20px;background:linear-gradient(135deg,#FFF8DC,#FFFBEB);border:1px solid rgba(245,197,24,0.3);border-radius:12px;flex-wrap:wrap;gap:12px">
                <div>
                    <div style="font-size:11px;color:var(--muted);font-weight:700;letter-spacing:0.8px;margin-bottom:4px">TOTAL INVENTORY VALUE</div>
                    <div id="grandTotal" style="font-size:24px;font-weight:800;color:var(--text)">
                        ₱{{ number_format($totalValue, 2) }}
                    </div>
                </div>
                <button type="submit" class="btn-save-settings">
                    <i class="fas fa-floppy-disk"></i> Save All Prices
                </button>
            </div>
        </form>
    </div>

</div>

@push('scripts')
<script>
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
    document.getElementById('userForm').action           = '{{ route("admin.settings.users.store") }}';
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

    input.style.borderColor = 'var(--gold)';
    input.style.background  = '#FFFEF0';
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
                btn.style.background  = 'var(--gold, #F5C518)';
                btn.style.color       = '#000';
                btn.style.borderColor = 'var(--gold, #F5C518)';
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
</script>
@endpush

@endsection