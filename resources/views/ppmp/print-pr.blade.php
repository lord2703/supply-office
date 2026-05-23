<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PR-{{ str_pad($pr->id, 4, '0', STR_PAD_LEFT) }} — Purchase Request</title>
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
        .print-header h1 { font-size: 14px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; }
        .print-header h2 { font-size: 13px; font-weight: 700; margin-top: 4px; text-transform: uppercase; letter-spacing: 1px; }
        .print-header p  { font-size: 11px; color: #555; margin-top: 4px; }

        /* ── Meta grid ── */
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 6px 20px;
            margin-bottom: 18px;
            font-size: 11.5px;
            background: #F8F9FC;
            border: 1px solid #E5E7EB;
            border-radius: 8px;
            padding: 12px 16px;
        }
        .meta-grid div { display: flex; gap: 4px; }
        .meta-grid div span { font-weight: 700; }

        /* ── Table ── */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5px;
            margin-bottom: 18px;
        }
        thead tr { background: #1e293b; color: #fff; }
        th {
            padding: 8px 10px;
            text-align: left;
            font-weight: 700;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        td {
            padding: 8px 10px;
            border-bottom: 1px solid #E5E7EB;
            vertical-align: top;
        }
        tbody tr:nth-child(even) { background: #F8F9FC; }
        tbody tr:last-child td   { border-bottom: 2px solid #1e293b; }

        /* ── Signatories ── */
        .signatories {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            gap: 20px;
        }
        .sig-box          { text-align: center; flex: 1; }
        .sig-line         { border-bottom: 1.5px solid #111; margin-bottom: 6px; margin-top: 32px; }
        .sig-box p        { font-size: 12px; font-weight: 700; }
        .sig-box small    { font-size: 10.5px; color: #64748b; }

        /* ── Footer ── */
        .print-footer {
            text-align: center;
            margin-top: 24px;
            font-size: 10px;
            color: #94a3b8;
            border-top: 1px solid #E5E7EB;
            padding-top: 8px;
        }

        /* ── Status badge ── */
        .status-badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: capitalize;
        }
        .status-pending    { background: #FEF3C7; color: #B45309; }
        .status-approved   { background: #DCFCE7; color: #15803D; }
        .status-rejected   { background: #FEE2E2; color: #DC2626; }
        .status-processing { background: #DBEAFE; color: #1D4ED8; }

        @media print {
            body { padding: 10px 14px; }
            @page { margin: 10mm; size: A4 portrait; }
        }
    </style>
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
            <small>Requested By / PPMP Officer</small>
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