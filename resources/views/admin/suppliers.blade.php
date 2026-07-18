<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Suppliers — UA-TLMC</title>
    <link rel="stylesheet" href="{{ asset('css/admin/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/suppliers.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="layout">
    @include('admin.partials.sidebar')
    <main class="main">
        @include('admin.partials.topbar', ['pageTitle' => 'Suppliers'])
        <div class="page-body">

{{-- Stats --}}
<div class="stat-grid" style="margin-bottom:20px">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-truck"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total Suppliers</span>
            <span class="stat-value">{{ $suppliers->total() }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-truck"></i></div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-circle-check"></i></div>
        <div class="stat-info">
            <span class="stat-label">Active</span>
            <span class="stat-value">{{ \App\Models\Supplier::where('status','active')->count() }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-circle-check"></i></div>
    </div>
    <div class="stat-card stat-red">
        <div class="stat-icon"><i class="fas fa-circle-xmark"></i></div>
        <div class="stat-info">
            <span class="stat-label">Inactive</span>
            <span class="stat-value">{{ \App\Models\Supplier::where('status','inactive')->count() }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-circle-xmark"></i></div>
    </div>
    <div class="stat-card stat-amber">
        <div class="stat-icon"><i class="fas fa-file-circle-check"></i></div>
        <div class="stat-info">
            <span class="stat-label">With Orders</span>
            <span class="stat-value">{{ \App\Models\Supplier::has('purchaseOrders')->count() }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-file-circle-check"></i></div>
    </div>
</div>

<div class="inv-layout">

    {{-- Left: Suppliers Table --}}
    <div class="inv-main">
        <div class="section-card">
            <div class="section-header">
                <div class="section-title-row">
                    <i class="fas fa-truck"></i>
                    <h3>Supplier Records</h3>
                </div>
                <div class="search-box">
                    <i class="fas fa-magnifying-glass"></i>
                    <input type="text" id="supplierSearch" autocomplete="off" placeholder="Search suppliers...">
                </div>
            </div>

            @if(session('success'))
                <div class="alert-success-msg"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert-error-msg"><i class="fas fa-circle-exclamation"></i> {{ session('error') }}</div>
            @endif

            <div class="table-wrapper">
                <table class="data-table" id="supplierTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Supplier Name</th>
                            <th>Contact Person</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($suppliers as $i => $supplier)
                        <tr>
                            <td>{{ $suppliers->firstItem() + $i }}</td>
                            <td class="item-name-cell">{{ $supplier->name }}</td>
                            <td>{{ $supplier->contact_person ?? '—' }}</td>
                            <td>{{ $supplier->email ?? '—' }}</td>
                            <td>{{ $supplier->phone ?? '—' }}</td>
                            <td>{{ $supplier->address ?? '—' }}</td>
                            <td>
                                <span class="status-badge {{ $supplier->status === 'active' ? 'in' : 'out' }}">
                                    <i class="fas {{ $supplier->status === 'active' ? 'fa-circle-check' : 'fa-circle-xmark' }}"></i>
                                    {{ ucfirst($supplier->status) }}
                                </span>
                            </td>
                            <td>
                                <div class="action-btns">
                                    <button class="btn-edit" title="Edit"
                                            onclick="openEdit({{ $supplier }})">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <form method="POST" action="{{ route('admin.suppliers.destroy', $supplier->id) }}"
                                          onsubmit="return confirm('Delete this supplier?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-delete" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="empty-row">
                                <i class="fas fa-truck"></i> No suppliers yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($suppliers->hasPages())
                <div class="pagination-wrap">{{ $suppliers->links() }}</div>
            @endif
        </div>
    </div>

    {{-- Right: Add / Edit Form --}}
    <div class="inv-side">
        <div class="section-card" id="supplierFormCard">
            <div class="section-title-row" style="margin-bottom:20px">
                <i class="fas fa-circle-plus"></i>
                <h3 id="formTitle">Add Supplier</h3>
            </div>

            @if($errors->any())
                <div class="alert-error-msg">
                    <i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" id="supplierForm" action="{{ route('admin.suppliers.store') }}">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div class="form-group">
                    <label for="fieldName">Supplier Name <span class="req">*</span></label>
                    <input type="text" name="name" id="fieldName" autocomplete="off"
                           placeholder="e.g., ABC Supplies Inc." required
                           value="{{ old('name') }}">
                </div>

                <div class="form-group">
                    <label for="fieldContact">Contact Person</label>
                    <input type="text" name="contact_person" id="fieldContact" autocomplete="off"
                           placeholder="Full name"
                           value="{{ old('contact_person') }}">
                </div>

                <div class="form-group">
                    <label for="fieldEmail">Email Address</label>
                    <input type="email" name="email" id="fieldEmail" autocomplete="off"
                           placeholder="email@example.com"
                           value="{{ old('email') }}">
                </div>

                <div class="form-group">
                    <label for="fieldPhone">Phone Number</label>
                    <input type="text" name="phone" id="fieldPhone" autocomplete="off"
                           placeholder="e.g., 09XX-XXX-XXXX"
                           value="{{ old('phone') }}">
                </div>

                <div class="form-group">
                    <label for="fieldAddress">Address</label>
                    <textarea name="address" id="fieldAddress" rows="2" autocomplete="off"
                              placeholder="Complete address">{{ old('address') }}</textarea>
                </div>

                <div class="form-group">
                    <label for="fieldStatus">Status <span class="req">*</span></label>
                    <select name="status" id="fieldStatus" required>
                        <option value="active"   {{ old('status','active') === 'active'   ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-cancel" id="cancelEdit"
                            onclick="resetForm()" style="display:none">
                        <i class="fas fa-xmark"></i> Cancel
                    </button>
                    <button type="submit" class="btn-add" id="submitBtn">
                        <i class="fas fa-plus"></i>
                        <span id="submitLabel">Add Supplier</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

        </div>
    </main>
</div>

<script>
window.PAGE_CONFIG = { storeUrl: '{{ route("admin.suppliers.store") }}' };
</script>
<script src="{{ asset('js/admin/suppliers.js') }}"></script>
</body>
</html>