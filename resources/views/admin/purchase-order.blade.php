<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Purchase Orders — UA-TLMC</title>
    <link rel="stylesheet" href="{{ asset('css/admin/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/purchase-order.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="layout">
    @include('admin.partials.sidebar')
    <main class="main">
        @include('admin.partials.topbar', ['pageTitle' => 'Purchase Orders'])
        <div class="page-body">

{{-- ══ STAT CARDS ══════════════════════════════════════ --}}
<div class="stat-grid" style="margin-bottom:20px">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-file-contract"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total PO</span>
            <span class="stat-value">{{ $totalPo }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-file-contract"></i></div>
    </div>
    <div class="stat-card stat-amber">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <span class="stat-label">Pending</span>
            <span class="stat-value">{{ $pending }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-gear"></i></div>
        <div class="stat-info">
            <span class="stat-label">Processing</span>
            <span class="stat-value">{{ $processing }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-gear"></i></div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-truck"></i></div>
        <div class="stat-info">
            <span class="stat-label">Delivered</span>
            <span class="stat-value">{{ $delivered }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-truck"></i></div>
    </div>
</div>

{{-- ══ PO TABLE ═════════════════════════════════════════ --}}
<div class="section-card">
    <div class="section-header">
        <div class="section-title-row">
            <i class="fas fa-file-contract"></i>
            <h3>Purchase Orders</h3>
        </div>
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            <select id="statusFilter" class="filter-select">
                <option value="">All Status</option>
                <option value="pending">Pending</option>
                <option value="processing">Processing</option>
                <option value="delivered">Delivered</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <div class="search-box">
                <i class="fas fa-magnifying-glass"></i>
                <input type="text" id="searchInput" autocomplete="off" placeholder="Search PO...">
            </div>
            <button class="btn-new" style="padding:9px 18px;white-space:nowrap"
                    onclick="document.getElementById('createPoModal').style.display='flex'">
                <i class="fas fa-plus"></i> Create PO
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert-success-msg"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert-error-msg"><i class="fas fa-circle-exclamation"></i> {{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert-error-msg"><i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}</div>
    @endif

    <div class="table-wrapper">
        <table class="data-table" id="poTable">
            <thead>
                <tr>
                    <th>PO No.</th>
                    <th>Item / Description</th>
                    <th>Category</th>
                    <th>Supplier</th>
                    <th>Qty</th>
                    <th>Total Cost</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pos as $po)
                <tr data-status="{{ $po->status }}">
                    <td><span class="pr-id">PO-{{ str_pad($po->id, 4, '0', STR_PAD_LEFT) }}</span></td>
                    <td class="item-name-cell">{{ $po->item_description }}</td>
                    <td>{{ $po->category }}</td>
                    <td>
                        @if($po->supplier)
                            {{ $po->supplier->name }}
                        @else
                            <span style="color:var(--muted);font-size:12px">No supplier</span>
                        @endif
                    </td>
                    <td>{{ $po->quantity }} {{ $po->unit }}</td>
                    <td>₱{{ number_format($po->total_cost, 2) }}</td>
                    <td>{{ $po->created_at->format('M d, Y') }}</td>
                    <td><span class="proc-status {{ $po->status }}">{{ ucfirst($po->status) }}</span></td>
                    <td>
                        <div class="action-btns">

                            {{-- Pending → Process or Cancel --}}
                            @if($po->status === 'pending')
                            <form method="POST" action="{{ route('admin.po.process', $po->id) }}">
                                @csrf
                                <button type="submit" class="btn-pr" title="Mark as Processing">
                                    <i class="fas fa-gear"></i>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.po.cancel', $po->id) }}"
                                  onsubmit="return confirm('Cancel this PO?')">
                                @csrf
                                <button type="submit" class="btn-delete" title="Cancel">
                                    <i class="fas fa-ban"></i>
                                </button>
                            </form>
                            @endif

                            {{-- Processing → Deliver --}}
                            @if($po->status === 'processing')
                            <button class="btn-approve" title="Mark as Delivered"
                                    onclick="openDeliverModal({{ $po->id }}, 'PO-{{ str_pad($po->id, 4, '0', STR_PAD_LEFT) }}')">
                                <i class="fas fa-truck"></i>
                            </button>
                            <form method="POST" action="{{ route('admin.po.cancel', $po->id) }}"
                                  onsubmit="return confirm('Cancel this PO?')">
                                @csrf
                                <button type="submit" class="btn-delete" title="Cancel">
                                    <i class="fas fa-ban"></i>
                                </button>
                            </form>
                            @endif

                            {{-- Delivered → Generate IAR --}}
                            @if($po->status === 'delivered' && !$po->iar_generated)
                            <form method="POST" action="{{ route('admin.po.generate-iar', $po->id) }}">
                                @csrf
                                <button type="submit" class="btn-pr" title="Generate IAR">
                                    <i class="fas fa-clipboard-check"></i>
                                </button>
                            </form>
                            @endif

                            {{-- Print — always available --}}
                            <a href="{{ route('admin.po.print', $po->id) }}"
                               target="_blank" class="btn-edit" title="Print PO">
                                <i class="fas fa-print"></i>
                            </a>

                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="empty-row">
                        <i class="fas fa-file-contract"></i> No purchase orders yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($pos->hasPages())
        <div class="pagination-wrap">{{ $pos->links() }}</div>
    @endif
</div>

{{-- ══ CREATE PO MODAL ══════════════════════════════════ --}}
<div class="modal-overlay" id="createPoModal" style="display:none">
    <div class="modal-card" style="max-width:520px;width:95%">
        <div class="modal-header">
            <h3><i class="fas fa-file-contract"></i> Create Purchase Order</h3>
            <button type="button" class="modal-close"
                    onclick="document.getElementById('createPoModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('admin.po.store') }}">
            @csrf
            <div class="modal-body">

                <div class="form-group">
                    <label for="fieldItemDesc">Item / Description <span class="req">*</span></label>
                    <input type="text" name="item_description" id="fieldItemDesc" autocomplete="off"
                           placeholder="e.g., Printer, Bond Paper A4" required
                           value="{{ old('item_description') }}">
                </div>

                <div class="form-group">
                    <label for="fieldCategory">Category <span class="req">*</span></label>
                    <select name="category" id="fieldCategory" required>
                        <option value="">Select category...</option>
                        <option value="Stationery"  {{ old('category') === 'Stationery'  ? 'selected' : '' }}>Stationery</option>
                        <option value="Furniture"   {{ old('category') === 'Furniture'   ? 'selected' : '' }}>Furniture</option>
                        <option value="Cleaning"    {{ old('category') === 'Cleaning'    ? 'selected' : '' }}>Cleaning</option>
                        <option value="Electronics" {{ old('category') === 'Electronics' ? 'selected' : '' }}>Electronics</option>
                        <option value="Others"      {{ old('category') === 'Others'      ? 'selected' : '' }}>Others</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="fieldUnit">Unit <span class="req">*</span></label>
                        <select name="unit" id="fieldUnit" required>
                            <option value="">Select unit...</option>
                            <option value="pcs"     {{ old('unit') === 'pcs'     ? 'selected' : '' }}>pcs</option>
                            <option value="reams"   {{ old('unit') === 'reams'   ? 'selected' : '' }}>reams</option>
                            <option value="boxes"   {{ old('unit') === 'boxes'   ? 'selected' : '' }}>boxes</option>
                            <option value="sets"    {{ old('unit') === 'sets'    ? 'selected' : '' }}>sets</option>
                            <option value="units"   {{ old('unit') === 'units'   ? 'selected' : '' }}>units</option>
                            <option value="liters"  {{ old('unit') === 'liters'  ? 'selected' : '' }}>liters</option>
                            <option value="bottles" {{ old('unit') === 'bottles' ? 'selected' : '' }}>bottles</option>
                            <option value="packs"   {{ old('unit') === 'packs'   ? 'selected' : '' }}>packs</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="poQty">Quantity <span class="req">*</span></label>
                        <input type="number" name="quantity" id="poQty" autocomplete="off"
                               placeholder="0" min="1" required value="{{ old('quantity') }}">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="poUnitCost">Unit Cost (₱) <span class="req">*</span></label>
                        <input type="number" name="unit_cost" id="poUnitCost" autocomplete="off"
                               placeholder="0.00" min="0" step="0.01" required value="{{ old('unit_cost') }}">
                    </div>
                    <div class="form-group">
                        <label for="poTotal">Total Cost (₱)</label>
                        <input type="number" name="total_cost" id="poTotal" autocomplete="off"
                               placeholder="Auto-computed" readonly class="input-readonly">
                    </div>
                </div>

                <div class="form-group">
                    <label for="fieldSupplier">Supplier</label>
                    <select name="supplier_id" id="fieldSupplier">
                        <option value="">Select supplier (optional)...</option>
                        @foreach($suppliers as $sup)
                        <option value="{{ $sup->id }}" {{ old('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="fieldDeliveryTerms">Delivery Terms</label>
                    <select name="delivery_terms" id="fieldDeliveryTerms">
                        <option value="">Select delivery terms...</option>
                        <option value="Within 30 days" {{ old('delivery_terms') === 'Within 30 days' ? 'selected' : '' }}>Within 30 days</option>
                        <option value="Within 60 days" {{ old('delivery_terms') === 'Within 60 days' ? 'selected' : '' }}>Within 60 days</option>
                        <option value="Upon Order"      {{ old('delivery_terms') === 'Upon Order'     ? 'selected' : '' }}>Upon Order</option>
                        <option value="As Scheduled"    {{ old('delivery_terms') === 'As Scheduled'   ? 'selected' : '' }}>As Scheduled</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="fieldPoRemarks">Remarks</label>
                    <textarea name="remarks" id="fieldPoRemarks" rows="2" autocomplete="off"
                              placeholder="Optional notes...">{{ old('remarks') }}</textarea>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit"
                        onclick="document.getElementById('createPoModal').style.display='none'">
                    Cancel
                </button>
                <button type="submit" class="btn-save-profile">
                    <i class="fas fa-file-contract"></i> Create PO
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ DELIVER MODAL ════════════════════════════════════ --}}
<div class="modal-overlay" id="deliverModal" style="display:none">
    <div class="modal-card">
        <div class="modal-header">
            <h3><i class="fas fa-truck"></i> Mark as Delivered</h3>
            <button type="button" class="modal-close"
                    onclick="document.getElementById('deliverModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="deliverForm" action="{{ old('po_id') ? route('admin.po.deliver', old('po_id')) : '' }}">
            @csrf
            <input type="hidden" name="po_id" id="deliverPoId" value="{{ old('po_id') }}">
            <div class="modal-body">
                <div class="form-group">
                    <label for="deliverPoNo">PO Number</label>
                    <input type="text" id="deliverPoNo" autocomplete="off" readonly class="input-readonly">
                </div>
                <div class="form-group">
                    <label for="fieldSignatory">Received By (Signatory) <span class="req">*</span></label>
                    <input type="text" name="signatory" id="fieldSignatory" autocomplete="off"
                           placeholder="Full name of person who received the items" required
                           value="{{ old('signatory') }}">
                    <small style="color:var(--muted);font-size:11.5px;margin-top:3px;display:block">
                        <i class="fas fa-info-circle"></i> This name will appear on the printed PO.
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit"
                        onclick="document.getElementById('deliverModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-save-profile">
                    <i class="fas fa-truck"></i> Confirm Delivery
                </button>
            </div>
        </form>
    </div>
</div>

        </div>
    </main>
</div>

<script>
window.PAGE_CONFIG = {
    hasValidationErrors: @json($errors->any()),
    isDeliverError: @json($errors->has('signatory'))
};
</script>
<script src="{{ asset('js/admin/purchase-order.js') }}"></script>
</body>
</html>