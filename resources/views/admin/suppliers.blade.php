@extends('layouts.admin')
@section('title', 'Suppliers')
@section('page-title', 'Suppliers')

@section('content')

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
        <div class="stat-icon"><i class="fas fa-handshake"></i></div>
        <div class="stat-info">
            <span class="stat-label">With Orders</span>
            <span class="stat-value">{{ \App\Models\Supplier::has('purchaseOrders')->count() }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-handshake"></i></div>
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
                    <input type="text" id="supplierSearch" placeholder="Search suppliers...">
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
                    <label>Supplier Name <span class="req">*</span></label>
                    <input type="text" name="name" id="fieldName"
                           placeholder="e.g., ABC Supplies Inc." required
                           value="{{ old('name') }}">
                </div>

                <div class="form-group">
                    <label>Contact Person</label>
                    <input type="text" name="contact_person" id="fieldContact"
                           placeholder="Full name"
                           value="{{ old('contact_person') }}">
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" id="fieldEmail"
                           placeholder="email@example.com"
                           value="{{ old('email') }}">
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" id="fieldPhone"
                           placeholder="e.g., 09XX-XXX-XXXX"
                           value="{{ old('phone') }}">
                </div>

                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" id="fieldAddress" rows="2"
                              placeholder="Complete address">{{ old('address') }}</textarea>
                </div>

                <div class="form-group">
                    <label>Status <span class="req">*</span></label>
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

@push('scripts')
<script>
// ── Search ────────────────────────────────────────────
document.getElementById('supplierSearch')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#supplierTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});

// ── Edit ──────────────────────────────────────────────
function openEdit(supplier) {
    document.getElementById('formTitle').textContent   = 'Edit Supplier';
    document.getElementById('formMethod').value        = 'PUT';
    document.getElementById('supplierForm').action     = '/admin/suppliers/' + supplier.id;
    document.getElementById('fieldName').value         = supplier.name;
    document.getElementById('fieldContact').value      = supplier.contact_person ?? '';
    document.getElementById('fieldEmail').value        = supplier.email ?? '';
    document.getElementById('fieldPhone').value        = supplier.phone ?? '';
    document.getElementById('fieldAddress').value      = supplier.address ?? '';
    document.getElementById('fieldStatus').value       = supplier.status;
    document.getElementById('submitLabel').textContent = 'Update Supplier';
    document.getElementById('submitBtn').className     = 'btn-add btn-update';
    document.getElementById('cancelEdit').style.display = 'flex';
    document.getElementById('supplierFormCard').scrollIntoView({ behavior: 'smooth' });
}

function resetForm() {
    document.getElementById('formTitle').textContent   = 'Add Supplier';
    document.getElementById('formMethod').value        = 'POST';
    document.getElementById('supplierForm').action     = '{{ route("admin.suppliers.store") }}';
    document.getElementById('supplierForm').reset();
    document.getElementById('submitLabel').textContent = 'Add Supplier';
    document.getElementById('submitBtn').className     = 'btn-add';
    document.getElementById('cancelEdit').style.display = 'none';
}
</script>
@endpush

@endsection