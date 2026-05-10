@extends('layouts.admin')
@section('title', 'Transaction Management')
@section('page-title', 'Transactions')

@section('content')

{{-- New Transaction Form --}}
<div class="section-card" style="margin-bottom:24px">
    <div class="section-title-row" style="margin-bottom:20px">
        <i class="fas fa-plus"></i>
        <h3>New Transaction</h3>
    </div>

    @if(session('success'))
        <div class="alert-success-msg"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert-error-msg"><i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('admin.transactions.store') }}" id="txnForm">
        @csrf
        <div class="txn-form-grid">

            <div class="form-group">
                <label>Select Item <span class="req">*</span></label>
                <select name="inventory_item_id" required>
                    <option value="">Choose an Item...</option>
                    @foreach($items as $item)
                        <option value="{{ $item->id }}" data-stock="{{ $item->quantity }}"
                            {{ old('inventory_item_id') == $item->id ? 'selected' : '' }}>
                            {{ $item->name }} ({{ $item->quantity }} {{ $item->unit }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label>Quantity <span class="req">*</span></label>
                <input type="number" name="quantity" placeholder="e.g., 10" min="1" required
                       value="{{ old('quantity') }}">
            </div>

            <div class="form-group">
                <label>Department <span class="req">*</span></label>
                <select name="department_id" required>
                    <option value="">Select Department...</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}"
                            {{ old('department_id') == $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label>Recipient Name <span class="req">*</span></label>
                <input type="text" name="recipient" placeholder="Full name of recipient" required
                       value="{{ old('recipient') }}">
            </div>

            {{-- PPMP Link --}}
            <div class="form-group" style="grid-column: 1 / -1">
                <label>
                    <i class="fas fa-shield-halved" style="color:var(--blue);margin-right:4px"></i>
                    Approved PPMP <span class="req">*</span>
                    <small style="font-weight:400;color:var(--muted);margin-left:6px">
                        (required — links this transaction to an approved PPMP)
                    </small>
                </label>
                <select name="ppmp_id" required>
                    <option value="">Select Approved PPMP...</option>
                    @foreach($approvedPpmps as $ppmp)
                        <option value="{{ $ppmp->id }}"
                            {{ old('ppmp_id') == $ppmp->id ? 'selected' : '' }}>
                            {{ $ppmp->item_description }} — {{ $ppmp->quarter }} {{ $ppmp->fiscal_year }}
                            ({{ $ppmp->category }})
                        </option>
                    @endforeach
                </select>
                @if($approvedPpmps->isEmpty())
                    <small style="color:var(--red);margin-top:4px;display:block">
                        <i class="fas fa-triangle-exclamation"></i>
                        No approved PPMPs found. Please approve a PPMP first before recording a transaction.
                    </small>
                @endif
            </div>

            <div class="form-group">
                <label>Purpose / Remarks</label>
                <input type="text" name="remarks" placeholder="Optional purpose or note"
                       value="{{ old('remarks') }}">
            </div>

            <div class="form-group" style="align-self:flex-end">
                <div class="txn-actions">
                    <button type="reset" class="btn-clear">
                        <i class="fas fa-rotate-left"></i> Clear
                    </button>
                    <button type="submit" class="btn-submit-txn">
                        <i class="fas fa-paper-plane"></i> Submit Transaction
                    </button>
                </div>
            </div>

        </div>
    </form>
</div>

{{-- Transaction History --}}
<div class="section-card">
    <div class="table-header" style="margin-bottom:16px">
        <div class="section-title-row">
            <i class="fas fa-clock-rotate-left"></i>
            <h3>Transaction History</h3>
        </div>
        <div style="display:flex;gap:10px;align-items:center">
            <div class="search-box">
                <i class="fas fa-magnifying-glass"></i>
                <input type="text" id="txnSearch" placeholder="Search transactions...">
            </div>
            <a href="{{ route('admin.transactions.print') }}" target="_blank" class="btn-print">
                <i class="fas fa-print"></i> Print
            </a>
            <a href="{{ route('admin.transactions.export') }}" class="btn-excel">
                <i class="fas fa-file-excel"></i> Export to Excel
            </a>
        </div>
    </div>

    <div class="table-wrapper">
        <table class="data-table" id="txnTable">
            <thead>
                <tr>
                    <th>Transaction ID</th>
                    <th>Date</th>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Department</th>
                    <th>Recipient</th>
                    <th>PPMP</th>
                    <th>Remarks</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $txn)
                <tr>
                    <td><span class="txn-id">TXN-{{ str_pad($txn->id, 3, '0', STR_PAD_LEFT) }}</span></td>
                    <td>{{ $txn->created_at->format('m/d/Y') }}</td>
                    <td>{{ $txn->inventoryItem->name ?? '—' }}</td>
                    <td>{{ $txn->quantity }} {{ $txn->inventoryItem->unit ?? '' }}</td>
                    <td>{{ $txn->department->name ?? '—' }}</td>
                    <td>{{ $txn->recipient }}</td>
                    <td>
                        @if($txn->ppmp)
                            <span class="badge badge-in" style="font-size:11px">
                                {{ $txn->ppmp->item_description }}
                            </span>
                        @else
                            <span style="color:var(--muted);font-size:12px">—</span>
                        @endif
                    </td>
                    <td>{{ $txn->remarks ?? '—' }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.transactions.destroy', $txn->id) }}"
                              onsubmit="return confirm('Delete this transaction?')">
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

@push('scripts')
<script>
// Search filter
const search = document.getElementById('txnSearch');
if (search) {
    search.addEventListener('input', function () {
        const q = this.value.toLowerCase();
        document.querySelectorAll('#txnTable tbody tr').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
}
</script>
@endpush

@endsection