<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Inventory — UA-TLMC</title>
    <link rel="stylesheet" href="{{ asset('css/admin/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/inventory.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="layout">
    @include('admin.partials.sidebar')
    <main class="main">
        @include('admin.partials.topbar', ['pageTitle' => 'Inventory'])
        <div class="page-body">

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
                    <input type="text" id="searchInput" autocomplete="off" placeholder="Search items...">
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
                                          data-confirm="Delete this item from the inventory? This cannot be undone."
                                  data-confirm-title="Delete Item" data-confirm-ok="Delete" data-confirm-variant="danger">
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
                    <label for="fieldName">Item Name <span class="req">*</span></label>
                    <input type="text" name="name" id="fieldName" autocomplete="off"
                           placeholder="e.g., Bond Paper" required
                           value="{{ old('name') }}">
                </div>

                <div class="form-group">
                    <label for="fieldCategory">Category <span class="req">*</span></label>
                    <input type="text" name="category" id="fieldCategory" autocomplete="off"
                           placeholder="e.g., Paper, Ink, Equipment" required
                           value="{{ old('category') }}">
                </div>

                <div class="form-group">
                    <label for="fieldUnit">Unit <span class="req">*</span></label>
                    <input type="text" name="unit" id="fieldUnit" autocomplete="off"
                           placeholder="e.g., ream, box, piece" required
                           value="{{ old('unit') }}">
                </div>

                <div class="form-group">
                    <label for="fieldQty">Initial Quantity <span class="req">*</span></label>
                    <input type="number" name="quantity" id="fieldQty" autocomplete="off"
                           placeholder="0" min="0" required
                           value="{{ old('quantity', 0) }}">
                </div>

                <div class="form-group">
                    <label for="fieldReorder">Reorder Level <span class="req">*</span></label>
                    <input type="number" name="reorder_level" id="fieldReorder" autocomplete="off"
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

        </div>
    </main>
</div>

<script>
window.PAGE_CONFIG = { storeUrl: '{{ route("admin.inventory.store") }}' };
</script>
<script src="{{ asset('js/admin/inventory.js') }}"></script>
</body>
</html>