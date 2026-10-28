<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ versioned_asset('js/theme.js') }}"></script>
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Transactions — UA-TLMC</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/transactions.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha384-/o6I2CkkWC//PSjvWC/eYN7l3xM3tJm8ZzVkCOfp//W05QcE3mlGskpoHB6XqI+B" crossorigin="anonymous" referrerpolicy="no-referrer">
</head>
<body>

<div class="layout">
    @include('admin.partials.sidebar')
    <main class="main">
        @include('admin.partials.topbar', ['pageTitle' => 'Transactions'])
        <div class="page-body" data-live-refresh>

{{-- Stats --}}
<div class="stat-grid" style="margin-bottom:20px">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-right-left"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total Transactions</span>
            {{-- updated by live polling --}}
            <span class="stat-value" data-stat="total">{{ $totalTxn }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-right-left"></i></div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-calendar-day"></i></div>
        <div class="stat-info">
            <span class="stat-label">Today</span>
            {{-- updated by live polling --}}
            <span class="stat-value" data-stat="today">{{ $todayTxn }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-calendar-day"></i></div>
    </div>
    <div class="stat-card stat-amber">
        <div class="stat-icon"><i class="fas fa-boxes-stacked"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total Issued</span>
            {{-- updated by live polling --}}
            <span class="stat-value" data-stat="issued">{{ $totalIssued }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-boxes-stacked"></i></div>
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
                <input type="text" id="txnSearch" autocomplete="off" placeholder="Search transactions...">
            </div>
            <a href="{{ route('admin.transactions.print') }}" target="_blank" class="btn-print">
                <i class="fas fa-print"></i> Print
            </a>
            <a href="{{ route('admin.transactions.export') }}" class="btn-excel">
                <i class="fas fa-file-excel"></i> Export
            </a>
            <button class="btn-new" style="padding:9px 18px;white-space:nowrap"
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
                    <th>Type</th>
                    <th>Item</th>
                    <th>Category</th>
                    <th>Qty</th>
                    <th>Recipient</th>
                    <th>Remarks</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="txnTbody">
                @forelse($transactions as $txn)
                <tr>
                    <td><span class="txn-id">{{ $txn->txn_no }}</span></td>
                    <td>{{ $txn->created_at->format('m/d/Y') }}</td>
                    <td>
                        <span class="txn-type {{ $txn->isStockIn() ? 'in' : 'out' }}">{{ $txn->isStockIn() ? 'Stock In' : 'Stock Out' }}</span>
                        <span class="txn-source">{{ $txn->source_label }}{{ $txn->reference ? ' · ' . $txn->reference : '' }}</span>
                    </td>
                    <td class="item-name-cell">{{ $txn->inventoryItem->name ?? '—' }}</td>
                    <td>{{ $txn->inventoryItem->category ?? '—' }}</td>
                    <td class="txn-qty {{ $txn->isStockIn() ? 'in' : 'out' }}">{{ $txn->isStockIn() ? '+' : '−' }}{{ $txn->quantity }} {{ $txn->inventoryItem->unit ?? '' }}</td>
                    <td>{{ $txn->recipient ?? '—' }}</td>
                    <td>{{ $txn->remarks ?? '—' }}</td>
                    <td>
                        <div class="txn-actions">
                            @if($doc = $txn->document())
                            <a class="btn-doc" href="{{ $doc['url'] }}" target="_blank" rel="noopener">
                                <i class="fas {{ $doc['icon'] }}"></i> {{ $doc['label'] }}
                            </a>
                            @endif
                            @unless($txn->isAutomatic())
                            <form method="POST" action="{{ route('admin.transactions.destroy', $txn->id) }}"
                                  data-confirm="Delete this transaction? The stock will be restored."
                                  data-confirm-title="Delete Transaction" data-confirm-ok="Delete" data-confirm-variant="danger">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-delete" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            @endunless
                        </div>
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

    @if($transactions->total())
        <div class="pagination-wrap">{{ $transactions->links() }}</div>
    @endif
</div>

{{-- Record stock-out modal --}}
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
                    <label for="txnItem">Item <span class="req">*</span></label>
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
                    <label for="txnQty">Quantity <span class="req">*</span></label>
                    <input type="number" name="quantity" id="txnQty" autocomplete="off"
                           min="1" required placeholder="0"
                           value="{{ old('quantity') }}">
                </div>
                <div class="form-group">
                    <label for="txnRecipient">Recipient <span class="req">*</span></label>
                    <input type="text" name="recipient" id="txnRecipient" autocomplete="off"
                           required placeholder="Full name of recipient"
                           value="{{ old('recipient') }}">
                </div>
                <div class="form-group">
                    <label for="txnRemarks">Remarks</label>
                    <textarea name="remarks" id="txnRemarks" rows="2"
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

        </div>
    </main>
</div>

<script>
window.PAGE_CONFIG = {
    liveUrl: '{{ route("admin.transactions.live") }}',
    hasValidationErrors: @json($errors->any())
};
</script>
<script src="{{ versioned_asset('js/admin/transactions.js') }}"></script>
</body>
</html>