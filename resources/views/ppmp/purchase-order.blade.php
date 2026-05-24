@extends('layouts.admin')
@section('title', 'Purchase Order')
@section('page-title', 'Purchase Order')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/ppmp/purchase-order.css') }}">
<link rel="stylesheet" href="{{ asset('css/ppmp/print.css') }}">
@endpush

@section('content')

{{-- ══ PRINT VIEW ══════════════════════════════════════ --}}
@if(request('print') && isset($printPo))
<div class="print-area">
    <div class="print-header">
        <h2>University of Antique — Tario-Lim Memorial Campus</h2>
        <h3>PURCHASE ORDER</h3>
        <p>Supply Management Office</p>
    </div>
    <div class="print-meta-grid">
        <div><span>PO No.:</span> PO-{{ str_pad($printPo->id, 4, '0', STR_PAD_LEFT) }}</div>
        <div><span>Date:</span> {{ $printPo->created_at->format('F d, Y') }}</div>
        @if(Auth::user()->isAdmin())
        <div><span>Supplier:</span> {{ $printPo->supplier->name ?? '—' }}</div>
        <div><span>Contact:</span> {{ $printPo->supplier->phone ?? '—' }}</div>
        @endif
        <div><span>Status:</span> {{ ucfirst($printPo->status) }}</div>
        <div><span>Prepared By:</span> {{ $printPo->creator->name ?? '—' }}</div>
        @if($printPo->delivery_terms)
        <div><span>Delivery Terms:</span> {{ $printPo->delivery_terms }}</div>
        @endif
        @if($printPo->signatory)
        <div><span>Received By:</span> {{ $printPo->signatory }}</div>
        @endif
    </div>
    <table class="print-table">
        <thead>
            <tr>
                <th>#</th><th>Item / Description</th><th>Category</th>
                <th>Unit</th><th>Qty</th><th>Unit Cost</th><th>Total Cost</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>{{ $printPo->item_description }}</td>
                <td>{{ $printPo->category }}</td>
                <td>{{ $printPo->unit }}</td>
                <td>{{ $printPo->quantity }}</td>
                <td>₱{{ number_format($printPo->unit_cost, 2) }}</td>
                <td>₱{{ number_format($printPo->total_cost, 2) }}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" style="text-align:right;font-weight:700">Total Amount:</td>
                <td colspan="2" style="font-weight:700">₱{{ number_format($printPo->total_cost, 2) }}</td>
            </tr>
        </tfoot>
    </table>
    @if($printPo->remarks)
    <div class="print-remarks"><strong>Remarks:</strong> {{ $printPo->remarks }}</div>
    @endif
    <div class="print-signatories">
        <div class="signatory"><div class="sig-line"></div>
            <p>{{ $printPo->creator->name ?? '___________________' }}</p><small>Prepared By</small>
        </div>
        <div class="signatory"><div class="sig-line"></div>
            <p>{{ $printPo->approver->name ?? '___________________' }}</p><small>Approved By</small>
        </div>
        <div class="signatory"><div class="sig-line"></div>
            <p>{{ $printPo->signatory ?? '___________________' }}</p><small>Received By</small>
        </div>
    </div>
    <div class="print-footer">
        <p>Generated: {{ now()->format('F d, Y h:i A') }} by {{ Auth::user()->name }}</p>
    </div>
</div>
<script>window.onload = () => window.print();</script>
@endif

{{-- ══ STAT CARDS ══════════════════════════════════════ --}}
<div class="stat-grid" style="margin-bottom:20px">
    <a href="javascript:void(0)" onclick="filterByStatus('')"
       class="stat-card stat-blue stat-card-link" style="text-decoration:none">
        <div class="stat-icon"><i class="fas fa-file-contract"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total PO</span>
            <span class="stat-value">{{ $totalPo }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-file-contract"></i></div>
    </a>
    <a href="javascript:void(0)" onclick="filterByStatus('pending')"
       class="stat-card stat-amber stat-card-link" style="text-decoration:none">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <span class="stat-label">Pending</span>
            <span class="stat-value">{{ $pending }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-clock"></i></div>
    </a>
    <a href="javascript:void(0)" onclick="filterByStatus('processing')"
       class="stat-card stat-blue stat-card-link" style="text-decoration:none">
        <div class="stat-icon"><i class="fas fa-gear"></i></div>
        <div class="stat-info">
            <span class="stat-label">Processing</span>
            <span class="stat-value">{{ $processing }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-gear"></i></div>
    </a>
    <a href="javascript:void(0)" onclick="filterByStatus('delivered')"
       class="stat-card stat-green stat-card-link" style="text-decoration:none">
        <div class="stat-icon"><i class="fas fa-truck"></i></div>
        <div class="stat-info">
            <span class="stat-label">Delivered</span>
            <span class="stat-value">{{ $delivered }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-truck"></i></div>
    </a>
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
                <option value="approved">Approved</option>
                <option value="processing">Processing</option>
                <option value="delivered">Delivered</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <div class="search-box">
                <i class="fas fa-magnifying-glass"></i>
                <input type="text" id="searchInput" placeholder="Search PO...">
            </div>
            {{-- ✅ FIX: Both PPMP and Admin can create PO --}}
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
                    {{-- Supplier column: Admin only --}}
                    @if(Auth::user()->isAdmin())
                    <th>Supplier</th>
                    @endif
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
                    {{-- Supplier cell: Admin only --}}
                    @if(Auth::user()->isAdmin())
                    <td>
                        @if($po->supplier)
                            {{ $po->supplier->name }}
                        @else
                            <span style="color:var(--muted);font-size:12px">Pending assignment</span>
                        @endif
                    </td>
                    @endif
                    <td>{{ $po->quantity }} {{ $po->unit }}</td>
                    <td>₱{{ number_format($po->total_cost, 2) }}</td>
                    <td>{{ $po->created_at->format('M d, Y') }}</td>
                    <td><span class="ppmp-status {{ $po->status }}">{{ ucfirst($po->status) }}</span></td>
                    <td>
                        <div class="action-btns">
                            @if(Auth::user()->isAdmin())
                                @if($po->status === 'pending')
                                <button class="btn-approve" title="Approve & Assign Supplier"
                                        onclick="openApproveModal({{ $po->id }}, '{{ addslashes($po->item_description) }}')">
                                    <i class="fas fa-check"></i>
                                </button>
                                <form method="POST" action="{{ route('admin.po.cancel', $po->id) }}"
                                      onsubmit="return confirm('Cancel this PO?')">
                                    @csrf
                                    <button type="submit" class="btn-delete" title="Cancel">
                                        <i class="fas fa-ban"></i>
                                    </button>
                                </form>
                                @endif

                                @if($po->status === 'approved')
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

                                @if($po->status === 'processing')
                                <button class="btn-approve" title="Mark as Delivered"
                                        onclick="openDeliverModal({{ $po->id }}, 'PO-{{ str_pad($po->id, 4, '0', STR_PAD_LEFT) }}')">
                                    <i class="fas fa-truck"></i>
                                </button>
                                @endif

                                @if($po->status === 'delivered' && !$po->iar_generated)
                                <form method="POST" action="{{ route('admin.po.generate-iar', $po->id) }}">
                                    @csrf
                                    <button type="submit" class="btn-pr" title="Generate IAR">
                                        <i class="fas fa-clipboard-check"></i>
                                    </button>
                                </form>
                                @endif
                            @endif

                            {{-- Both roles can print --}}
                            <a href="{{ route('admin.po.index', ['print' => 1, 'id' => $po->id]) }}"
                               target="_blank" class="btn-edit" title="Print PO">
                                <i class="fas fa-print"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="{{ Auth::user()->isAdmin() ? 9 : 8 }}" class="empty-row">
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

{{-- ══ CREATE PO MODAL — PPMP and Admin ════════════════ --}}
@if(Auth::user()->isPpmp() || Auth::user()->isAdmin())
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

                {{-- ✅ NEW: Delivery Terms field --}}
                <div class="form-group">
                    <label>Delivery Terms</label>
                    <select name="delivery_terms">
                        <option value="">Select delivery terms...</option>
                        <option value="FOB Destination">FOB Destination</option>
                        <option value="FOB Origin">FOB Origin</option>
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

                <div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:9px;padding:10px 14px;font-size:12.5px;color:#1D4ED8">
                    <i class="fas fa-info-circle"></i>
                    @if(Auth::user()->isPpmp())
                        The Supply Office (Admin) will review this PO and assign a supplier upon approval.
                    @else
                        This PO will be pending until a supplier is assigned during approval.
                    @endif
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit"
                        onclick="document.getElementById('createPoModal').style.display='none'">
                    Cancel
                </button>
                <button type="submit" class="btn-save-profile">
                    <i class="fas fa-file-contract"></i> Submit PO
                </button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- ══ APPROVE MODAL — Admin only (assigns supplier) ══ --}}
@if(Auth::user()->isAdmin())
<div class="modal-overlay" id="approveModal" style="display:none">
    <div class="modal-card">
        <div class="modal-header">
            <h3><i class="fas fa-circle-check"></i> Approve Purchase Order</h3>
            <button type="button" class="modal-close"
                    onclick="document.getElementById('approveModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="approveForm">
            @csrf
            <div class="modal-body">
                <div class="form-group">
                    <label>Item</label>
                    <input type="text" id="approveItem" readonly class="input-readonly">
                </div>
                <div class="form-group">
                    <label>Assign Supplier <span class="req">*</span></label>
                    <select name="supplier_id" required>
                        <option value="">Select Supplier...</option>
                        @foreach($suppliers as $sup)
                        <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Unit Cost (₱) <span class="req">*</span></label>
                    <input type="number" name="unit_cost" placeholder="0.00"
                           min="0" step="0.01" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit"
                        onclick="document.getElementById('approveModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-save-profile"
                        style="background:linear-gradient(135deg,#22C55E,#16A34A)">
                    <i class="fas fa-check"></i> Approve & Assign Supplier
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ DELIVER MODAL — Admin only ══════════════════════ --}}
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
                    <label>Signatory (Received By) <span class="req">*</span></label>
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
@endif

@push('scripts')
<script src="{{ asset('js/ppmp/purchase-order.js') }}"></script>
<script>
function filterByStatus(status) {
    const sel = document.getElementById('statusFilter');
    if (sel) { sel.value = status; sel.dispatchEvent(new Event('change')); }
    document.querySelectorAll('.stat-card-link').forEach(c => c.classList.remove('active-filter'));
    if (status && event?.currentTarget) event.currentTarget.classList.add('active-filter');
}

function openApproveModal(id, item) {
    document.getElementById('approveItem').value  = item;
    document.getElementById('approveForm').action = '/admin/po/' + id + '/approve';
    document.getElementById('approveModal').style.display = 'flex';
}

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