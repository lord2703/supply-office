<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IUR Print — Supply Office</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Arial', sans-serif;
            font-size: 12px;
            color: #111;
            background: #fff;
            padding: 28px 36px;
        }

        /* ── Header ── */
        .print-header {
            text-align: center;
            margin-bottom: 18px;
            border-bottom: 2px solid #111;
            padding-bottom: 14px;
        }
        .print-header h1 {
            font-size: 15px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .print-header h2 {
            font-size: 13px;
            font-weight: 700;
            margin-top: 2px;
            text-transform: uppercase;
        }
        .print-header p {
            font-size: 11px;
            color: #555;
            margin-top: 4px;
        }

        /* ── Meta row ── */
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 6px 20px;
            margin-bottom: 16px;
            font-size: 11.5px;
        }
        .meta-grid div span {
            font-weight: 700;
            margin-right: 4px;
        }

        /* ── Table ── */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5px;
        }
        thead tr {
            background: #1e293b;
            color: #fff;
        }
        th {
            padding: 7px 8px;
            text-align: left;
            font-weight: 700;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        td {
            padding: 6px 8px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }
        tbody tr:nth-child(even) { background: #f8fafc; }
        tbody tr:last-child td   { border-bottom: 2px solid #1e293b; }

        .txn-id {
            font-weight: 700;
            font-family: 'Courier New', monospace;
            font-size: 11px;
        }
        .empty-row {
            text-align: center;
            color: #94a3b8;
            padding: 24px;
        }

        /* ── Summary ── */
        .summary-section {
            margin-top: 18px;
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        .summary-card {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 16px;
            min-width: 160px;
        }
        .summary-card .s-label { font-size: 10px; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .summary-card .s-value { font-size: 20px; font-weight: 800; color: #0f172a; margin-top: 2px; }

        /* ── Signatories ── */
        .signatories {
            display: flex;
            justify-content: space-between;
            margin-top: 36px;
            gap: 20px;
        }
        .sig-box { text-align: center; flex: 1; }
        .sig-line {
            border-bottom: 1.5px solid #111;
            margin-bottom: 5px;
            margin-top: 28px;
        }
        .sig-box p  { font-size: 12px; font-weight: 700; }
        .sig-box small { font-size: 10.5px; color: #64748b; }

        /* ── Footer ── */
        .print-footer {
            text-align: center;
            margin-top: 24px;
            font-size: 10px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
        }

        @media print {
            body { padding: 16px 20px; }
            @page { margin: 12mm; size: A4 landscape; }
        }
    </style>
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