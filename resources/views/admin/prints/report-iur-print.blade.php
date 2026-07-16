<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IUR Print — Supply Office</title>
    <link rel="stylesheet" href="{{ asset('css/admin/prints/report-iur-print.css') }}">
</head>
<body>

    {{-- ── Print Header ── --}}
    <div class="print-header">
        <h1>University of Antique — Tario-Lim Memorial Campus</h1>
        <h2>Issue Utilization Report (IUR)</h2>
        <p>Supply Management Office &nbsp;·&nbsp; Generated: {{ now()->format('F d, Y h:i A') }}</p>
    </div>

    {{-- ── Meta Info ── --}}
    <div class="meta-grid">
        <div><span>Department:</span> {{ $deptName }}</div>
        <div><span>Date From:</span> {{ $dateFrom ? \Carbon\Carbon::parse($dateFrom)->format('M d, Y') : 'All Dates' }}</div>
        <div><span>Date To:</span>   {{ $dateTo   ? \Carbon\Carbon::parse($dateTo)->format('M d, Y')   : 'All Dates' }}</div>
        <div><span>Total Records:</span> {{ $transactions->count() }}</div>
        <div><span>Total Qty Issued:</span> {{ $transactions->sum('quantity') }}</div>
        <div><span>Prepared By:</span> {{ Auth::user()->name }}</div>
    </div>

    {{-- ── Transactions Table ── --}}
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
                <th>Department</th>
                <th>Recipient</th>
                <th>Processed By</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $i => $txn)
            <tr>
                <td style="color:#94a3b8">{{ $i + 1 }}</td>
                <td><span class="txn-id">TXN-{{ str_pad($txn->id, 3, '0', STR_PAD_LEFT) }}</span></td>
                <td>{{ $txn->created_at->format('m/d/Y') }}</td>
                <td style="font-weight:600">{{ $txn->inventoryItem->name ?? '—' }}</td>
                <td>{{ $txn->inventoryItem->category ?? '—' }}</td>
                <td style="font-weight:700">{{ $txn->quantity }}</td>
                <td style="color:#64748b">{{ $txn->inventoryItem->unit ?? '—' }}</td>
                <td>{{ $txn->department->name ?? '—' }}</td>
                <td>{{ $txn->recipient ?? '—' }}</td>
                <td>{{ $txn->processor->name ?? '—' }}</td>
                <td style="color:#64748b">{{ $txn->remarks ?? '—' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="11" class="empty-row">No transactions found for the selected filters.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    {{-- ── Summary Cards ── --}}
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
        @foreach($transactions->groupBy(fn($t) => $t->department->name ?? 'Unknown') as $dept => $txns)
        <div class="summary-card">
            <div class="s-label">{{ $dept }}</div>
            <div class="s-value">{{ $txns->sum('quantity') }}</div>
        </div>
        @endforeach
    </div>
    @endif

    {{-- ── Signatories ── --}}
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
        Supply Office · University of Antique – TLMC &nbsp;|&nbsp; Printed: {{ now()->format('F d, Y h:i A') }}
    </div>

    <script>
        window.onload = () => window.print();
    </script>
</body>
</html>