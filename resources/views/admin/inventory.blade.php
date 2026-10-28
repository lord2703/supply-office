<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ versioned_asset('js/theme.js') }}"></script>
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Inventory — UA-TLMC</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/inventory.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha384-/o6I2CkkWC//PSjvWC/eYN7l3xM3tJm8ZzVkCOfp//W05QcE3mlGskpoHB6XqI+B" crossorigin="anonymous" referrerpolicy="no-referrer">
</head>
<body>

<div class="layout">
    @include('admin.partials.sidebar')
    <main class="main">
        @include('admin.partials.topbar', ['pageTitle' => 'Inventory'])
        <div class="page-body" data-live-refresh>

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
                <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
                    <div style="font-size:12.5px;color:var(--muted);white-space:nowrap">
                        Total value: <strong style="color:var(--text);font-size:14px">₱{{ number_format($totalValue, 2) }}</strong>
                    </div>
                    <div class="search-box">
                        <i class="fas fa-magnifying-glass"></i>
                        <input type="text" id="searchInput" autocomplete="off" placeholder="Search items...">
                    </div>
                </div>
            </div>

            <div class="table-wrapper">
                <table class="data-table" id="inventoryTable">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th>Stock Value</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                        <tr>
                            <td class="item-name-cell">
                                {{ $item->name }}
                                <span class="inv-sub">{{ $item->category }}</span>
                            </td>
                            {{-- Quantity --}}
                            <td style="white-space:nowrap">
                                <span class="qty-val" data-item-qty="{{ $item->id }}">{{ $item->quantity }}</span>
                                <span class="inv-unit">{{ $item->unit }}</span>
                            </td>
                            <td style="white-space:nowrap">
                                @if($item->unit_price > 0)
                                    ₱{{ number_format($item->unit_price, 2) }}
                                @else
                                    <span style="color:#64748b">Not set</span>
                                @endif
                                @if($lp = $lastPurchase[$item->id] ?? null)
                                <span class="inv-sub" title="Actual cost on {{ $lp['po'] }}, accepted {{ $lp['date']?->format('M d, Y') }}">
                                    Last bought ₱{{ number_format($lp['cost'], 2) }}
                                    @if($item->unit_price > 0 && abs($lp['cost'] - $item->unit_price) > 0.001)
                                    <i class="fas fa-circle-exclamation" style="color:#D97706" role="img" aria-label="Differs from the unit price"></i>
                                    @endif
                                </span>
                                @endif
                            </td>
                            <td style="white-space:nowrap">₱{{ number_format($item->unit_price * $item->quantity, 2) }}</td>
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
                                    <a class="btn-stock-card" href="{{ route('admin.inventory.stock-card', $item) }}"
                                       target="_blank" rel="noopener" title="Stock card">
                                        <i class="fas fa-clipboard-list"></i>
                                    </a>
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

            @if($items->total())
                <div class="pagination-wrap">{{ $items->links() }}</div>
            @endif
        </div>
    </div>

    {{-- Right: Add / Edit Form --}}
    <div class="inv-side">
        <div class="section-card" id="itemFormCard">
            <div class="section-title-row" style="margin-bottom:20px">
                <i class="fas fa-circle-plus"></i>
                <h3 id="formTitle">{{ $editing ? 'Edit Item' : 'Add New Item' }}</h3>
            </div>

            <form method="POST" id="itemForm"
                  action="{{ $editing ? route('admin.inventory.update', $editing) : route('admin.inventory.store') }}"
                  @if($editing) data-original-qty="{{ $editing->quantity }}" @endif>
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="{{ $editing ? 'PUT' : 'POST' }}">
                <input type="hidden" name="editing_id" id="editingId" value="{{ $editing?->id }}">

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
                    <label for="fieldQty"><span id="fieldQtyLabel">{{ $editing ? 'Quantity on Hand' : 'Initial Quantity' }}</span> <span class="req">*</span></label>
                    <input type="number" name="quantity" id="fieldQty" autocomplete="off"
                           placeholder="0" min="0" required
                           value="{{ old('quantity', 0) }}">
                </div>

                <div class="form-group adjust-box" id="adjustBox" @unless($showAdjust) hidden @endunless>
                    <label for="fieldAdjustReason">Reason for the quantity change <span class="req">*</span></label>
                    <select name="adjustment_reason" id="fieldAdjustReason" @if($showAdjust) required @endif>
                        <option value="">Choose a reason</option>
                        @foreach(\App\Models\Transaction::ADJUSTMENT_REASONS as $reason)
                        <option value="{{ $reason }}" @selected(old('adjustment_reason') === $reason)>{{ $reason }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="adjustment_note" id="fieldAdjustNote" autocomplete="off" maxlength="255"
                           placeholder="Details (needed for Other)" value="{{ old('adjustment_note') }}"
                           @if($showAdjust && old('adjustment_reason') === 'Other') required @endif>
                    <small>The change is recorded on the item's stock card.</small>
                </div>

                <div class="form-group">
                    <label for="fieldPrice">Unit Price (₱)</label>
                    <input type="number" name="unit_price" id="fieldPrice" autocomplete="off"
                           placeholder="0.00" min="0" step="0.01"
                           value="{{ old('unit_price') }}">
                    <small style="display:block;margin-top:4px;font-size:11.5px;color:var(--muted)">
                        Standard price per unit. Used as the starting estimate on CCIS Purchase Requests.
                    </small>
                </div>

                <div class="form-group">
                    <label for="fieldReorder">Reorder Level <span class="req">*</span></label>
                    <input type="number" name="reorder_level" id="fieldReorder" autocomplete="off"
                           placeholder="10" min="1" required
                           value="{{ old('reorder_level', $appSettings['low_stock_threshold']) }}">
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-cancel" id="cancelEdit"
                            onclick="resetForm()" @unless($editing) style="display:none" @endunless>
                        <i class="fas fa-xmark"></i> Cancel
                    </button>
                    <button type="submit" class="{{ $editing ? 'btn-add btn-update' : 'btn-add' }}" id="submitBtn">
                        <i class="fas fa-plus"></i>
                        <span id="submitLabel">{{ $editing ? 'Update Item' : 'Add Item' }}</span>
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
<script src="{{ versioned_asset('js/admin/inventory.js') }}"></script>
</body>
</html>