<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $printPo->po_no }} — Purchase Order</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/prints/print-common.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/prints/print-po.css') }}">
</head>
<body>

    <div class="print-header">
        <img src="{{ asset('images/ua-logo.png') }}" alt="University of Antique logo" class="print-logo">
        <h1>University of Antique — Tario-Lim Memorial Campus</h1>
        <h2>Purchase Order</h2>
        <p>Supply Management Office &nbsp;·&nbsp; Generated: {{ now()->format('F d, Y h:i A') }}</p>
    </div>

    <div class="meta-grid">
        <div><span>PO No.:</span> {{ $printPo->po_no }}</div>
        <div><span>Date:</span> {{ $printPo->created_at->format('F d, Y') }}</div>
        <div><span>Status:</span>
            <span class="status-badge status-{{ $printPo->status }}">{{ ucfirst($printPo->status) }}</span>
        </div>
        <div><span>Supplier:</span> {{ $printPo->supplier->name ?? '—' }}</div>
        <div><span>Delivery Terms:</span> {{ $printPo->delivery_terms ?? '—' }}</div>
        <div><span>Prepared By:</span> {{ $printPo->creator->name ?? '—' }}</div>
        @if($printPo->approver)
        <div><span>Approved By:</span> {{ $printPo->approver->name }}</div>
        @endif
        @if($printPo->delivered_at)
        <div><span>Delivered:</span> {{ \Carbon\Carbon::parse($printPo->delivered_at)->format('M d, Y') }}</div>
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
                <th>Unit Cost (₱)</th>
                <th>Total Cost (₱)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td style="font-weight:600">{{ $printPo->item_description }}</td>
                <td>{{ $printPo->category }}</td>
                <td>{{ $printPo->unit }}</td>
                <td style="font-weight:700">{{ $printPo->quantity }}</td>
                <td style="font-weight:700">₱{{ number_format($printPo->unit_cost, 2) }}</td>
                <td style="font-weight:700">₱{{ number_format($printPo->total_cost, 2) }}</td>
            </tr>
        </tbody>
    </table>

    @if($printPo->remarks)
    <div style="background:#FFFBEB;border:1px solid #FDE68A;border-radius:8px;padding:10px 14px;font-size:12px;margin-bottom:16px">
        <strong>Remarks:</strong> {{ $printPo->remarks }}
    </div>
    @endif

    <div class="signatories">
        <div class="sig-box">
            <div class="sig-line"></div>
            <p>{{ $printPo->creator->name ?? '___________________' }}</p>
            <small>Prepared By / Supply Officer</small>
        </div>
        <div class="sig-box">
            <div class="sig-line"></div>
            <p>{{ $printPo->approver->name ?? '___________________' }}</p>
            <small>Reviewed / Approved By</small>
        </div>
        <div class="sig-box">
            <div class="sig-line"></div>
            <p>{{ $printPo->signatory ?? '___________________' }}</p>
            <small>Received By (Supplier)</small>
        </div>
    </div>

    <div class="print-footer">
        {{ $appSettings['system_name'] }} · {{ $appSettings['institution'] }} &nbsp;|&nbsp; Printed: {{ now()->format('F d, Y h:i A') }}
    </div>

    <script>window.onload = () => window.print();</script>
</body>
</html>
