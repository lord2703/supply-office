@extends('layouts.admin')
@section('title', 'Inventory')
@section('page-title', 'Inventory')

@section('content')

@if(session('success'))
    <div class="alert-success-msg"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert-error-msg"><i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}</div>
@endif

<div class="inv-layout">

    {{-- Left: Table --}}
    <div class="inv-main">
        <div class="section-card">
            <div class="section-header">
                <div class="section-title-row">
                    <i class="fas fa-boxes"></i>
                    <h3>Current Inventory</h3>
                </div>
                <div class="search-box">
                    <i class="fas fa-magnifying-glass"></i>
                    <input type="text" id="searchInput" placeholder="Search items...">
                </div>
            </div>

            <div class="table-wrapper">
                <table class="data-table" id="inventoryTable">
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>Unit</th>
                            <th>Quantity</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                        <tr>
                            <td class="item-name-cell">{{ $item->name }}</td>
                            <td>{{ $item->category }}</td>
                            <td>{{ $item->unit }}</td>
                            {{-- Quantity: plain value, no +/- buttons --}}
                            <td>
                                <span class="qty-val" data-item-qty="{{ $item->id }}">
                                    {{ $item->quantity }}
                                </span>
                            </td>
                            <td>
                                @if($item->quantity == 0)
                                    <span class="status-badge out" data-item-sts="{{ $item->id }}">
                                        <i class="fas fa-xmark-circle"></i> Out of Stock
                                    </span>
                                @elseif($item->quantity <= $item->reorder_level)
                                    <span class="status-badge low" data-item-sts="{{ $item->id }}">
                                        <i class="fas fa-triangle-exclamation"></i> Low Stock
                                    </span>
                                @else
                                    <span class="status-badge in" data-item-sts="{{ $item->id }}">
                                        <i class="fas fa-circle-check"></i> In Stock
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div class="action-btns">
                                    <button class="btn-edit" onclick="openEdit({{ $item }})" title="Edit">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <form method="POST"
                                          action="{{ route('admin.inventory.destroy', $item->id) }}"
                                          onsubmit="return confirm('Delete this item?')">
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
                            <td colspan="6" class="empty-row">
                                <i class="fas fa-box-open"></i> No inventory items yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($items->hasPages())
                <div class="pagination-wrap">{{ $items->links() }}</div>
            @endif
        </div>
    </div>

    {{-- Right: Add / Edit Form --}}
    <div class="inv-side">
        <div class="section-card" id="itemFormCard">
            <div class="section-title-row" style="margin-bottom:20px">
                <i class="fas fa-circle-plus"></i>
                <h3 id="formTitle">Add New Item</h3>
            </div>

            <form method="POST" id="itemForm" action="{{ route('admin.inventory.store') }}">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div class="form-group">
                    <label>Item Name <span class="req">*</span></label>
                    <input type="text" name="name" id="fieldName"
                           placeholder="e.g., Bond Paper" required
                           value="{{ old('name') }}">
                </div>

                <div class="form-group">
                    <label>Category <span class="req">*</span></label>
                    <input type="text" name="category" id="fieldCategory"
                           placeholder="e.g., Paper, Ink, Equipment" required
                           value="{{ old('category') }}">
                </div>

                <div class="form-group">
                    <label>Unit <span class="req">*</span></label>
                    <input type="text" name="unit" id="fieldUnit"
                           placeholder="e.g., ream, box, piece" required
                           value="{{ old('unit') }}">
                </div>

                <div class="form-group">
                    <label>Initial Quantity <span class="req">*</span></label>
                    <input type="number" name="quantity" id="fieldQty"
                           placeholder="0" min="0" required
                           value="{{ old('quantity', 0) }}">
                </div>

                <div class="form-group">
                    <label>Reorder Level <span class="req">*</span></label>
                    <input type="number" name="reorder_level" id="fieldReorder"
                           placeholder="10" min="1" required
                           value="{{ old('reorder_level', 10) }}">
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-cancel" id="cancelEdit"
                            onclick="resetForm()" style="display:none">
                        <i class="fas fa-xmark"></i> Cancel
                    </button>
                    <button type="submit" class="btn-add" id="submitBtn">
                        <i class="fas fa-plus"></i>
                        <span id="submitLabel">Add Item</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

@push('scripts')
<script>
function openEdit(item) {
    document.getElementById('formTitle').textContent    = 'Edit Item';
    document.getElementById('formMethod').value         = 'PUT';
    document.getElementById('fieldName').value          = item.name;
    document.getElementById('fieldCategory').value      = item.category;
    document.getElementById('fieldUnit').value          = item.unit;
    document.getElementById('fieldQty').value           = item.quantity;
    document.getElementById('fieldReorder').value       = item.reorder_level;
    document.getElementById('submitLabel').textContent  = 'Update Item';
    document.getElementById('submitBtn').className      = 'btn-add btn-update';
    document.getElementById('cancelEdit').style.display = 'flex';
    document.getElementById('itemForm').action          = '/admin/inventory/' + item.id;
    document.getElementById('itemFormCard').scrollIntoView({ behavior: 'smooth' });
}

function resetForm() {
    document.getElementById('formTitle').textContent    = 'Add New Item';
    document.getElementById('formMethod').value         = 'POST';
    document.getElementById('itemForm').reset();
    document.getElementById('itemForm').action          = '{{ route("admin.inventory.store") }}';
    document.getElementById('submitLabel').textContent  = 'Add Item';
    document.getElementById('submitBtn').className      = 'btn-add';
    document.getElementById('cancelEdit').style.display = 'none';
}

document.getElementById('searchInput').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#inventoryTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>
@endpush

@endsection