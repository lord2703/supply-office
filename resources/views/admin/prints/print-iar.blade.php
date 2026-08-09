<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IAR-{{ str_pad($printIar->id, 4, '0', STR_PAD_LEFT) }} — Inspection & Acceptance Report</title>
    <link rel="stylesheet" href="{{ asset('css/admin/prints/print-iar.css') }}">
</head>
<body>

    <div class="print-header">
        <h2>University of Antique — Tario-Lim Memorial Campus</h2>
        <h3>INSPECTION AND ACCEPTANCE REPORT</h3>
        <p>Supply Management Office</p>
    </div>
    <div class="print-meta-grid">
        <div><span>IAR No.:</span> IAR-{{ str_pad($printIar->id, 4, '0', STR_PAD_LEFT) }}</div>
        <div><span>PO No.:</span> PO-{{ str_pad($printIar->purchaseOrder->id ?? 0, 4, '0', STR_PAD_LEFT) }}</div>
        <div><span>Date:</span> {{ $printIar->created_at->format('F d, Y') }}</div>
        <div><span>Status:</span> {{ ucfirst(str_replace('_',' ',$printIar->status)) }}</div>
        <div><span>Inspected By:</span> {{ $printIar->inspector->name ?? '—' }}</div>
    </div>
    <table class="print-table">
        <thead>
            <tr>
                <th>#</th><th>Item / Description</th>
                <th>Qty Delivered</th><th>Qty Accepted</th>
                <th>Delivery Type</th><th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>{{ $printIar->item_description }}</td>
                <td>{{ $printIar->quantity_delivered }}</td>
                <td>{{ $printIar->quantity_accepted ?? '—' }}</td>
                <td>{{ ucfirst($printIar->delivery_type) }}</td>
                <td>{{ $printIar->remarks ?? '—' }}</td>
            </tr>
        </tbody>
    </table>
    <div class="print-signatories">
        <div class="signatory">
            <div class="sig-line"></div>
            <p>{{ $printIar->inspector->name ?? '___________________' }}</p>
            <small>Inspected By</small>
        </div>
        <div class="signatory">
            <div class="sig-line"></div>
            <p>___________________</p>
            <small>Supply Officer</small>
        </div>
        <div class="signatory">
            <div class="sig-line"></div>
            <p>___________________</p>
            <small>Authorized Representative</small>
        </div>
    </div>
    <div class="print-footer">
        <p>Generated: {{ now()->format('F d, Y h:i A') }} by {{ Auth::user()->name }}</p>
    </div>

    <script>window.onload = () => window.print();</script>
</body>
</html>
