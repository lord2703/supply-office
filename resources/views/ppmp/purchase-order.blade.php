@extends('layouts.admin')
@section('title', 'Purchase Order')
@section('page-title', 'Purchase Order')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/ppmp/purchase-order.css') }}">
@endpush

@section('content')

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
                <input type="text" id="searchInput" placeholder="Search PO...">
            </div>
            <button class="btn-add" style="padding:9px 18px;white-space:nowrap"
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
                    <td><span class="ppmp-status {{ $po->status }}">{{ ucfirst($po->status) }}</span></td>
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
                    <label>Item / Description <span class="req">*</span></label>
                    <input type="text" name="item_description"
                           placeholder="e.g., Printer, Bond Paper A4" required>
                </div>

                <div class="form-group">
                    <label>Category <span class="req">*</span></label>
                    <select name="category" required>
                        <option value="">Select category...</option>
                        <option value="Stationery">Stationery</option>
                        <option value="Furniture">Furniture</option>
                        <option value="Cleaning">Cleaning</option>
                        <option value="Electronics">Electronics</option>
                        <option value="Others">Others</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Unit <span class="req">*</span></label>
                        <select name="unit" required>
                            <option value="">Select unit...</option>
                            <option value="pcs">pcs</option>
                            <option value="reams">reams</option>
                            <option value="boxes">boxes</option>
                            <option value="sets">sets</option>
                            <option value="units">units</option>
                            <option value="liters">liters</option>
                            <option value="bottles">bottles</option>
                            <option value="packs">packs</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Quantity <span class="req">*</span></label>
                        <input type="number" name="quantity" id="poQty"
                               placeholder="0" min="1" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Unit Cost (₱) <span class="req">*</span></label>
                        <input type="number" name="unit_cost" id="poUnitCost"
                               placeholder="0.00" min="0" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label>Total Cost (₱)</label>
                        <input type="number" name="total_cost" id="poTotal"
                               placeholder="Auto-computed" readonly class="input-readonly">
                    </div>
                </div>

                <div class="form-group">
                    <label>Supplier</label>
                    <select name="supplier_id">
                        <option value="">Select supplier (optional)...</option>
                        @foreach($suppliers as $sup)
                        <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label>Delivery Terms</label>
                    <select name="delivery_terms">
                        <option value="">Select delivery terms...</option>
                        <option value="Within 30 days">Within 30 days</option>
                        <option value="Within 60 days">Within 60 days</option>
                        <option value="Upon Order">Upon Order</option>
                        <option value="As Scheduled">As Scheduled</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Remarks</label>
                    <textarea name="remarks" rows="2" placeholder="Optional notes..."></textarea>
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
        <form method="POST" id="deliverForm">
            @csrf
            <div class="modal-body">
                <div class="form-group">
                    <label>PO Number</label>
                    <input type="text" id="deliverPoNo" readonly class="input-readonly">
                </div>
                <div class="form-group">
                    <label>Received By (Signatory) <span class="req">*</span></label>
                    <input type="text" name="signatory"
                           placeholder="Full name of person who received the items" required>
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

@push('scripts')
<script>
function openDeliverModal(id, poNo) {
    document.getElementById('deliverPoNo').value  = poNo;
    document.getElementById('deliverForm').action = '/admin/po/' + id + '/deliver';
    document.getElementById('deliverModal').style.display = 'flex';
}

const poQty  = document.getElementById('poQty');
const poUnit = document.getElementById('poUnitCost');
const poTot  = document.getElementById('poTotal');
function computeTotal() {
    const q = parseFloat(poQty?.value)  || 0;
    const c = parseFloat(poUnit?.value) || 0;
    if (poTot) poTot.value = (q * c).toFixed(2);
}
poQty?.addEventListener('input',  computeTotal);
poUnit?.addEventListener('input', computeTotal);

document.getElementById('statusFilter')?.addEventListener('change', function () {
    const val = this.value;
    document.querySelectorAll('#poTable tbody tr').forEach(row => {
        row.style.display = !val || row.dataset.status === val ? '' : 'none';
    });
});

document.getElementById('searchInput')?.addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#poTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});

document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', e => { if (e.target === el) el.style.display = 'none'; });
});
</script>
@endpush

@endsection