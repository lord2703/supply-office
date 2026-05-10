@extends('layouts.admin')
@section('title', 'Inventory Management')
@section('page-title', 'Inventory')

@section('content')

<div class="inv-layout">

    {{-- ── Left: Inventory Table ── --}}
    <div class="inv-main">
        <div class="section-card">
            <div class="section-header">
                <div class="section-title-row">
                    <i class="fas fa-list"></i>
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
                            <td>
                                <div class="qty-control">
                                    <form method="POST" action="{{ route('admin.inventory.decrement', $item->id) }}" style="display:inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="qty-btn qty-minus" title="Decrease">
                                            <i class="fas fa-minus"></i>
                                        </button>
                                    </form>
                                    <span class="qty-val">{{ $item->quantity }}</span>
                                    <form method="POST" action="{{ route('admin.inventory.increment', $item->id) }}" style="display:inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="qty-btn qty-plus" title="Increase">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                            <td>
                                @if($item->quantity == 0)
                                    <span class="status-badge out">Out of Stock</span>
                                @elseif($item->quantity <= $item->reorder_level)
                                    <span class="status-badge low">Low Stock</span>
                                @else
                                    <span class="status-badge in">In Stock</span>
                                @endif
                            </td>
                            <td>
                                <div class="action-btns">
                                    <button class="btn-edit" onclick="openEdit({{ $item }})" title="Edit">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <form method="POST" action="{{ route('admin.inventory.destroy', $item->id) }}" onsubmit="return confirm('Delete this item?')">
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

            {{-- Pagination --}}
            @if($items->hasPages())
            <div class="pagination-wrap">
                {{ $items->links() }}
            </div>
            @endif
        </div>
    </div>

    {{-- ── Right: Add Item Form ── --}}
    <div class="inv-side">
        <div class="section-card" id="itemFormCard">
            <div class="section-title-row" style="margin-bottom:20px">
                <i class="fas fa-circle-plus"></i>
                <h3 id="formTitle">Add New Item</h3>
            </div>

            @if(session('success'))
                <div class="alert-success-msg">
                    <i class="fas fa-circle-check"></i> {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="alert-error-msg">
                    <i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.inventory.store') }}" id="itemForm">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">
                <input type="hidden" name="item_id" id="editItemId">

                <div class="form-group">
                    <label>Item Name <span class="req">*</span></label>
                    <input type="text" name="name" id="fieldName"
                           placeholder="e.g., A4 Paper" required
                           value="{{ old('name') }}">
                </div>

                <div class="form-group">
                    <label>Category <span class="req">*</span></label>
                    <select name="category" id="fieldCategory" required>
                        <option value="">Select Category</option>
                        <option value="Stationery">Stationery</option>
                        <option value="Furniture">Furniture</option>
                        <option value="Cleaning">Cleaning</option>
                        <option value="Electronics">Electronics</option>
                        <option value="Others">Others</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Unit <span class="req">*</span></label>
                    <select name="unit" id="fieldUnit" required>
                        <option value="">Select Unit</option>
                        <option value="pcs">Pieces (pcs)</option>
                        <option value="reams">Reams</option>
                        <option value="boxes">Boxes</option>
                        <option value="sets">Sets</option>
                        <option value="units">Units</option>
                        <option value="liters">Liters</option>
                        <option value="packs">Packs</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Initial Quantity <span class="req">*</span></label>
                        <input type="number" name="quantity" id="fieldQty"
                               placeholder="e.g., 100" min="0" required
                               value="{{ old('quantity') }}">
                    </div>
                    <div class="form-group">
                        <label>Min. Stock Level <span class="req">*</span></label>
                        <input type="number" name="reorder_level" id="fieldReorder"
                               placeholder="e.g., 10" min="0" required
                               value="{{ old('reorder_level') }}">
                    </div>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="fieldDesc"
                              placeholder="Optional description..." rows="2"></textarea>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-cancel" id="cancelEdit" onclick="resetForm()" style="display:none">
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

{{-- Edit Modal Data (JS) --}}
<script>
function openEdit(item) {
    document.getElementById('formTitle').textContent   = 'Edit Item';
    document.getElementById('formMethod').value        = 'PUT';
    document.getElementById('editItemId').value        = item.id;
    document.getElementById('fieldName').value         = item.name;
    document.getElementById('fieldCategory').value     = item.category;
    document.getElementById('fieldUnit').value         = item.unit;
    document.getElementById('fieldQty').value          = item.quantity;
    document.getElementById('fieldReorder').value      = item.reorder_level;
    document.getElementById('fieldDesc').value         = item.description ?? '';
    document.getElementById('submitLabel').textContent = 'Update Item';
    document.getElementById('submitBtn').className     = 'btn-add btn-update';
    document.getElementById('cancelEdit').style.display = 'flex';
    document.getElementById('itemForm').action         = '/admin/inventory/' + item.id;
    document.getElementById('itemFormCard').scrollIntoView({ behavior: 'smooth' });
}

function resetForm() {
    document.getElementById('formTitle').textContent   = 'Add New Item';
    document.getElementById('formMethod').value        = 'POST';
    document.getElementById('itemForm').reset();
    document.getElementById('itemForm').action         = '{{ route("admin.inventory.store") }}';
    document.getElementById('submitLabel').textContent = 'Add Item';
    document.getElementById('submitBtn').className     = 'btn-add';
    document.getElementById('cancelEdit').style.display = 'none';
}

// Live search
document.getElementById('searchInput').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#inventoryTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>

@endsection