<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PR-{{ str_pad($pr->id, 4, '0', STR_PAD_LEFT) }} — Purchase Request</title>
    <link rel="stylesheet" href="{{ asset('css/admin/prints/print-pr.css') }}">
</head>
<body>

    <div class="print-header">
        <h1>University of Antique — Tario-Lim Memorial Campus</h1>
        <h2>Purchase Request</h2>
        <p>Supply Management Office &nbsp;·&nbsp; Generated: {{ now()->format('F d, Y h:i A') }}</p>
    </div>

    <div class="meta-grid">
        <div><span>PR No.:</span> PR-{{ str_pad($pr->id, 4, '0', STR_PAD_LEFT) }}</div>
        <div><span>Date:</span> {{ $pr->created_at->format('F d, Y') }}</div>
        <div><span>Status:</span>
            <span class="status-badge status-{{ $pr->status }}">{{ ucfirst($pr->status) }}</span>
        </div>
        <div><span>Requested By:</span> {{ $pr->creator->name ?? '—' }}</div>
        <div><span>Quarter:</span> {{ $pr->quarter }}</div>
        <div><span>Fiscal Year:</span> {{ $pr->fiscal_year }}</div>
        @if($pr->approver)
        <div><span>Approved By:</span> {{ $pr->approver->name }}</div>
        <div><span>Approved At:</span> {{ $pr->approved_at ? \Carbon\Carbon::parse($pr->approved_at)->format('M d, Y') : '—' }}</div>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Item / Description</th>
                <th>Category</th>
                <th>Unit</th>
                <th>Quantity</th>
                <th>Est. Cost (₱)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td style="font-weight:600">{{ $pr->item_description }}</td>
                <td>{{ $pr->category }}</td>
                <td>{{ $pr->unit }}</td>
                <td style="font-weight:700">{{ $pr->quantity }}</td>
                <td style="font-weight:700">₱{{ number_format($pr->estimated_cost, 2) }}</td>
            </tr>
        </tbody>
    </table>

    @if($pr->remarks)
    <div style="background:#FFFBEB;border:1px solid #FDE68A;border-radius:8px;padding:10px 14px;font-size:12px;margin-bottom:16px">
        <strong>Remarks:</strong> {{ $pr->remarks }}
    </div>
    @endif

    <div class="signatories">
        <div class="sig-box">
            <div class="sig-line"></div>
            <p>{{ $pr->creator->name ?? '___________________' }}</p>
            <small>Requested By / Supply Officer</small>
        </div>
        <div class="sig-box">
            <div class="sig-line"></div>
            <p>{{ $pr->approver->name ?? '___________________' }}</p>
            <small>Reviewed / Approved By</small>
        </div>
        <div class="sig-box">
            <div class="sig-line"></div>
            <p>___________________________</p>
            <small>Noted By</small>
        </div>
    </div>

    <div class="print-footer">
        Supply Office · University of Antique – TLMC &nbsp;|&nbsp; Printed: {{ now()->format('F d, Y h:i A') }}
    </div>

    <script>window.onload = () => window.print();</script>
</body>
</html>