<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IUR Print — Supply Office</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/prints/print-common.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/prints/report-iur-print.css') }}">
</head>
<body>

    @include('admin.prints.report-head', ['title' => 'Issue Utilization Report (IUR)', 'period' => \App\Support\ReportPeriod::label($dateFrom, $dateTo)])

    {{-- Report details --}}
    <div class="meta-grid">
        <div><span>Generated:</span> {{ now()->format('F d, Y h:i A') }}</div>
        <div><span>Category:</span> {{ $filters['category'] ?? 'All Categories' }}</div>
        <div><span>Recipient:</span> {{ $filters['recipient'] ?? 'All Recipients' }}</div>
        @if($filters['search'] !== null)
        <div><span>Search:</span> {{ $filters['search'] }}</div>
        @endif
        <div><span>Total Records:</span> {{ $transactions->count() }}</div>
        <div><span>Total Qty Issued:</span> {{ $transactions->sum('quantity') }}</div>
        <div><span>Prepared By:</span> {{ Auth::user()->name }}</div>
    </div>

    {{-- Transactions table --}}
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>TXN ID</th>
                <th>Date</th>
                <th>Item</th>
                <th>Category</th>
                <th>Qty</th>
                <th>Unit</th>
                <th>Recipient</th>
                <th>Processed By</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $i => $txn)
            <tr>
                <td style="color:#64748b">{{ $i + 1 }}</td>
                <td><span class="txn-id">{{ $txn->txn_no }}</span></td>
                <td>{{ $txn->created_at->format('m/d/Y') }}</td>
                <td style="font-weight:600">{{ $txn->inventoryItem->name ?? '—' }}</td>
                <td>{{ $txn->inventoryItem->category ?? '—' }}</td>
                <td style="font-weight:700">{{ $txn->quantity }}</td>
                <td style="color:#64748b">{{ $txn->inventoryItem->unit ?? '—' }}</td>
                <td>{{ $txn->recipient ?? '—' }}</td>
                <td>{{ $txn->processor->name ?? '—' }}</td>
                <td style="color:#64748b">{{ $txn->remarks ?? '—' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="10" class="empty-row">No transactions found for the selected filters.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Summary cards --}}
    @if($transactions->count())
    <div class="summary-section">
        <div class="summary-card">
            <div class="s-label">Total Transactions</div>
            <div class="s-value">{{ $transactions->count() }}</div>
        </div>
        <div class="summary-card">
            <div class="s-label">Total Qty Issued</div>
            <div class="s-value">{{ $transactions->sum('quantity') }}</div>
        </div>
    </div>
    @endif

    {{-- Signatories --}}
    <div class="signatories">
        <div class="sig-box">
            <div class="sig-line"></div>
            <p>{{ Auth::user()->name }}</p>
            <small>Prepared By / Supply Officer</small>
        </div>
        <div class="sig-box">
            <div class="sig-line"></div>
            <p>___________________________</p>
            <small>Reviewed By</small>
        </div>
        <div class="sig-box">
            <div class="sig-line"></div>
            <p>___________________________</p>
            <small>Approved By</small>
        </div>
    </div>

    <div class="print-footer">
        {{ $appSettings['system_name'] }} · {{ $appSettings['institution'] }} &nbsp;|&nbsp; Printed: {{ now()->format('F d, Y h:i A') }}
    </div>

    <script>
        window.onload = () => window.print();
    </script>
</body>
</html>