<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Settings — UA-TLMC</title>
    <link rel="stylesheet" href="{{ asset('css/admin/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/settings.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="layout">
    @include('admin.partials.sidebar')
    <main class="main">
        @include('admin.partials.topbar', ['pageTitle' => 'Settings'])
        <div class="page-body">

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
                        <label for="fieldSystemName">System Name</label>
                        <small>Name displayed across the system</small>
                    </div>
                    <input type="text" name="system_name" id="fieldSystemName" autocomplete="off"
                           value="{{ $settings['system_name'] ?? 'Supply Office' }}">
                </div>
                <div class="settings-row">
                    <div class="settings-label">
                        <label for="fieldInstitution">Institution</label>
                        <small>University or campus name</small>
                    </div>
                    <input type="text" name="institution" id="fieldInstitution" autocomplete="off"
                           value="{{ $settings['institution'] ?? 'University of Antique – TLMC' }}">
                </div>
                <div class="settings-row">
                    <div class="settings-label">
                        <label for="fieldLowStock">Low Stock Threshold</label>
                        <small>Default minimum before "Low Stock" triggers</small>
                    </div>
                    <input type="number" name="low_stock_threshold" id="fieldLowStock" autocomplete="off" min="1" style="width:120px"
                           value="{{ $settings['low_stock_threshold'] ?? 10 }}">
                </div>
                <div class="settings-row">
                    <div class="settings-label">
                        <label for="fieldPerPage">Items Per Page</label>
                        <small>Number of rows shown in tables</small>
                    </div>
                    <select name="per_page" id="fieldPerPage">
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
                                            'admin' => 'background:rgba(217,98,43,0.12);color:#B84F1E',
                                            'ccis'  => 'background:rgba(46,140,93,0.12);color:#1F6B45',
                                        ];
                                        $rc = $roleColors[$user->role] ?? 'background:#F1F5F9;color:#64748B';
                                    @endphp
                                    <span style="display:inline-block;padding:3px 10px;border-radius:20px;font-size:11.5px;font-weight:600;{{ $rc }}">
                                        {{ ucfirst($user->role) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge {{ $user->status === 'active' ? 'in' : 'out' }}">
                                        <i class="fas {{ $user->status === 'active' ? 'fa-circle-check' : 'fa-circle-xmark' }}"></i>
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
                                              data-confirm="Delete this user account? They will no longer be able to sign in."
                                  data-confirm-title="Delete User" data-confirm-ok="Delete" data-confirm-variant="danger">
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
                        <label for="uFieldName">Username <span class="req">*</span></label>
                        <input type="text" name="name" id="uFieldName" autocomplete="off"
                               placeholder="e.g., admin, ccis" required>
                    </div>
                    <div class="form-group">
                        <label for="uFieldEmail">Email Address <span class="req">*</span></label>
                        <input type="email" name="email" id="uFieldEmail" autocomplete="off"
                               placeholder="user@ua-tlmc.edu.ph" required>
                    </div>
                    <div class="form-group">
                        <label for="uFieldRole">Role <span class="req">*</span></label>
                        <select name="role" id="uFieldRole" required>
                            <option value="admin">Admin (Supply Officer)</option>
                            <option value="ccis">CCIS</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="uFieldStatus">Status <span class="req">*</span></label>
                        <select name="status" id="uFieldStatus" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="uFieldPw">Password
                            <span id="pwRequired" class="req">*</span>
                            <small id="pwNote" style="display:none;color:var(--muted)">(leave blank to keep)</small>
                        </label>
                        <input type="password" name="password" id="uFieldPw" autocomplete="new-password"
                               placeholder="Min. 8 characters" required>
                    </div>
                    <div class="form-group">
                        <label for="uFieldPwConfirm">Confirm Password</label>
                        <input type="password" name="password_confirmation" id="uFieldPwConfirm" autocomplete="new-password"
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
                    <input type="text" id="priceSearch" autocomplete="off" placeholder="Search items..."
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
            <i class="fas fa-info-circle" style="color:var(--orange)"></i>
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
                                           autocomplete="off"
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
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:16px;padding:16px 20px;background:linear-gradient(135deg,#FDF1EA,#FBE8DA);border:1px solid rgba(217,98,43,0.3);border-radius:12px;flex-wrap:wrap;gap:12px">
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

        </div>
    </main>
</div>

<script>
window.PAGE_CONFIG = { storeUrl: '{{ route("admin.settings.users.store") }}' };
</script>
<script src="{{ asset('js/admin/settings.js') }}"></script>
</body>
</html>