@extends('layouts.admin')
@section('title', 'Transactions')
@section('page-title', 'Transactions')

@section('content')

{{-- Stats --}}
<div class="stat-grid" style="margin-bottom:20px">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-right-left"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total Transactions</span>
            {{-- data-stat="total" — updated live --}}
            <span class="stat-value" data-stat="total">{{ $totalTxn }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-right-left"></i></div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-calendar-day"></i></div>
        <div class="stat-info">
            <span class="stat-label">Today</span>
            {{-- data-stat="today" — updated live --}}
            <span class="stat-value" data-stat="today">{{ $todayTxn }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-calendar-day"></i></div>
    </div>
    <div class="stat-card stat-amber">
        <div class="stat-icon"><i class="fas fa-boxes-stacked"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total Issued</span>
            {{-- data-stat="issued" — updated live --}}
            <span class="stat-value" data-stat="issued">{{ $totalIssued }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-boxes-stacked"></i></div>
    </div>
    <div class="stat-card stat-red">
        <div class="stat-icon"><i class="fas fa-building"></i></div>
        <div class="stat-info">
            <span class="stat-label">Departments</span>
            <span class="stat-value">{{ $departments->count() }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-building"></i></div>
    </div>
</div>

{{-- Transaction History --}}
<div class="section-card">
    <div class="section-header">
        <div class="section-title-row">
            <i class="fas fa-clock-rotate-left"></i>
            <h3>Transaction History</h3>
        </div>
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            <div class="search-box">
                <i class="fas fa-magnifying-glass"></i>
                <input type="text" id="txnSearch" placeholder="Search transactions...">
            </div>
            <a href="{{ route('admin.transactions.print') }}" target="_blank" class="btn-print">
                <i class="fas fa-print"></i> Print
            </a>
            <a href="{{ route('admin.transactions.export') }}" class="btn-excel">
                <i class="fas fa-file-excel"></i> Export
            </a>
            <button class="btn-add" style="padding:9px 18px;white-space:nowrap"
                    onclick="document.getElementById('recordModal').style.display='flex'">
                <i class="fas fa-plus"></i> Record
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
        <table class="data-table" id="txnTable">
            <thead>
                <tr>
                    <th>TXN ID</th>
                    <th>Date</th>
                    <th>Item</th>
                    <th>Category</th>
                    <th>Qty</th>
                    <th>Department</th>
                    <th>Recipient</th>
                    <th>Remarks</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="txnTbody">
                @forelse($transactions as $txn)
                <tr>
                    <td><span class="txn-id">TXN-{{ str_pad($txn->id, 3, '0', STR_PAD_LEFT) }}</span></td>
                    <td>{{ $txn->created_at->format('m/d/Y') }}</td>
                    <td class="item-name-cell">{{ $txn->inventoryItem->name ?? '—' }}</td>
                    <td>{{ $txn->inventoryItem->category ?? '—' }}</td>
                    <td>{{ $txn->quantity }} {{ $txn->inventoryItem->unit ?? '' }}</td>
                    <td>{{ $txn->department->name ?? '—' }}</td>
                    <td>{{ $txn->recipient }}</td>
                    <td>{{ $txn->remarks ?? '—' }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.transactions.destroy', $txn->id) }}"
                              onsubmit="return confirm('Delete? Stock will be restored.')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn-delete" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="empty-row">
                        <i class="fas fa-inbox"></i> No transactions recorded yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($transactions->hasPages())
        <div class="pagination-wrap">{{ $transactions->links() }}</div>
    @endif
</div>

{{-- ── Record Stock-Out Modal ── --}}
<div class="modal-overlay" id="recordModal" style="display:none">
    <div class="modal-card" style="max-width:480px;width:95%">
        <div class="modal-header">
            <h3><i class="fas fa-right-left"></i> Record Stock-Out</h3>
            <button type="button" class="modal-close"
                    onclick="document.getElementById('recordModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('admin.transactions.store') }}">
            @csrf
            <div class="modal-body">
                <div class="form-group">
                    <label>Item <span class="req">*</span></label>
                    <select name="inventory_item_id" id="txnItem" required onchange="updateStock(this)">
                        <option value="">Select Item...</option>
                        @foreach($items as $item)
                        <option value="{{ $item->id }}"
                                data-qty="{{ $item->quantity }}"
                                data-unit="{{ $item->unit }}"
                                {{ old('inventory_item_id') == $item->id ? 'selected' : '' }}>
                            {{ $item->name }} ({{ $item->quantity }} {{ $item->unit }} available)
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group" id="stockInfo" style="display:none">
                    <div style="background:#F0FDF4;border:1px solid #BBF7D0;border-radius:8px;padding:10px 14px;font-size:13px;color:#15803D">
                        <i class="fas fa-boxes-stacked"></i>
                        Available: <strong id="availStock">0</strong> <span id="availUnit"></span>
                    </div>
                </div>
                <div class="form-group">
                    <label>Department <span class="req">*</span></label>
                    <select name="department_id" required>
                        <option value="">Select Department...</option>
                        @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Quantity <span class="req">*</span></label>
                    <input type="number" name="quantity" id="txnQty"
                           min="1" required placeholder="0"
                           value="{{ old('quantity') }}">
                </div>
                <div class="form-group">
                    <label>Recipient <span class="req">*</span></label>
                    <input type="text" name="recipient" required
                           placeholder="Full name of recipient"
                           value="{{ old('recipient') }}">
                </div>
                <div class="form-group">
                    <label>Remarks</label>
                    <textarea name="remarks" rows="2"
                              placeholder="Optional notes...">{{ old('remarks') }}</textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit"
                        onclick="document.getElementById('recordModal').style.display='none'">
                    Cancel
                </button>
                <button type="submit" class="btn-save-profile">
                    <i class="fas fa-circle-check"></i> Record
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
// ── Live polling ──────────────────────────────────────
window.livePollUrl = '{{ route("admin.transactions.live") }}';
window.onLiveData  = function(data) {
    document.querySelectorAll('[data-stat="total"]').forEach(el => el.textContent = data.total);
    document.querySelectorAll('[data-stat="today"]').forEach(el => el.textContent = data.today);
    document.querySelectorAll('[data-stat="issued"]').forEach(el => el.textContent = data.total_issued);
};

// ── Stock helper ──────────────────────────────────────
function updateStock(sel) {
    const opt  = sel.options[sel.selectedIndex];
    const qty  = opt.dataset.qty  || 0;
    const unit = opt.dataset.unit || '';
    const info = document.getElementById('stockInfo');
    if (sel.value) {
        document.getElementById('availStock').textContent = qty;
        document.getElementById('availUnit').textContent  = unit;
        document.getElementById('txnQty').max             = qty;
        info.style.display = '';
    } else {
        info.style.display = 'none';
    }
}

// ── Search ────────────────────────────────────────────
document.getElementById('txnSearch').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#txnTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});

// ── Open modal if validation failed ──────────────────
@if($errors->any())
    document.getElementById('recordModal').style.display = 'flex';
@endif
</script>
@endpush

@endsection