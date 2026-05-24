<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPMP — Procurement Plan · UA-TLMC</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #111;
            background: #fff;
            padding: 28px 36px;
        }

        /* ── Header ── */
        .print-header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #111;
            padding-bottom: 14px;
        }
        .print-header h1 {
            font-size: 13px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .print-header h2 {
            font-size: 15px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin: 6px 0 4px;
        }
        .print-header h3 {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        .print-header p {
            font-size: 11px;
            color: #555;
        }

        /* ── Meta info ── */
        .meta-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 16px;
            font-size: 11.5px;
            background: #F8F9FC;
            border: 1px solid #E5E7EB;
            border-radius: 6px;
            padding: 10px 16px;
        }
        .meta-row span { font-weight: 700; }

        /* ── Quarter label ── */
        .quarter-section {
            margin-bottom: 20px;
        }
        .quarter-title {
            background: #1e293b;
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 6px 12px;
            border-radius: 4px 4px 0 0;
        }

        /* ── Table ── */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5px;
            margin-bottom: 4px;
        }
        thead tr { background: #334155; color: #fff; }
        th {
            padding: 7px 9px;
            text-align: left;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        td {
            padding: 7px 9px;
            border-bottom: 1px solid #E5E7EB;
            vertical-align: top;
        }
        tbody tr:nth-child(even) td { background: #F8F9FC; }
        tbody tr:last-child td { border-bottom: 2px solid #334155; }

        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            text-transform: capitalize;
        }
        .status-pending    { background: #FEF3C7; color: #B45309; }
        .status-approved   { background: #DCFCE7; color: #15803D; }
        .status-rejected   { background: #FEE2E2; color: #DC2626; }
        .status-processing { background: #DBEAFE; color: #1D4ED8; }

        /* ── Summary row ── */
        .summary-row {
            display: flex;
            justify-content: flex-end;
            margin-top: 4px;
            margin-bottom: 20px;
            font-size: 11.5px;
        }
        .summary-row span { font-weight: 700; margin-left: 8px; }

        /* ── Grand total ── */
        .grand-total {
            text-align: right;
            font-size: 13px;
            font-weight: 800;
            padding: 10px 12px;
            background: #F1F5F9;
            border: 1px solid #E2E8F0;
            border-radius: 6px;
            margin-bottom: 28px;
        }

        /* ── Signatories ── */
        .signatories {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            gap: 20px;
        }
        .sig-box { text-align: center; flex: 1; }
        .sig-line {
            border-bottom: 1.5px solid #111;
            margin-bottom: 6px;
            margin-top: 34px;
        }
        .sig-box p { font-size: 12px; font-weight: 700; }
        .sig-box small { font-size: 10.5px; color: #555; }

        /* ── Footer ── */
        .print-footer {
            text-align: center;
            margin-top: 24px;
            font-size: 10px;
            color: #94a3b8;
            border-top: 1px solid #E5E7EB;
            padding-top: 8px;
        }

        @media print {
            body { padding: 10px 14px; }
            @page { margin: 10mm; size: A4 portrait; }
        }
    </style>
</head>
<body>

    <div class="print-header">
        <h1>University of Antique — Tario-Lim Memorial Campus</h1>
        <h2>Project Procurement Management Plan</h2>
        <h3>Supply Management Office</h3>
        <p>Fiscal Year: {{ $fiscalYear }} &nbsp;·&nbsp; Generated: {{ now()->format('F d, Y h:i A') }}</p>
    </div>

    <div class="meta-row">
        <div><span>Prepared By:</span> {{ Auth::user()->name }}</div>
        <div><span>Total Items:</span> {{ $ppmps->count() }}</div>
        <div><span>Total Est. Cost:</span> ₱{{ number_format($ppmps->sum('estimated_cost'), 2) }}</div>
        <div><span>Date Printed:</span> {{ now()->format('M d, Y') }}</div>
    </div>

    @php
        $quarters = ['Q1' => '1st Quarter', 'Q2' => '2nd Quarter', 'Q3' => '3rd Quarter', 'Q4' => '4th Quarter'];
        $grandTotal = 0;
        $counter = 1;
    @endphp

    @foreach($quarters as $qKey => $qLabel)
        @php $qItems = $ppmps->where('quarter', $qKey); @endphp
        @if($qItems->count() > 0)
        <div class="quarter-section">
            <div class="quarter-title">{{ $qKey }} — {{ $qLabel }}</div>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Item / Description</th>
                        <th>Category</th>
                        <th>Unit</th>
                        <th>Qty</th>
                        <th>Est. Cost (₱)</th>
                        <th>Total Cost (₱)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($qItems as $item)
                    @php
                        $total = $item->quantity * $item->estimated_cost;
                        $grandTotal += $total;
                    @endphp
                    <tr>
                        <td>{{ $counter++ }}</td>
                        <td style="font-weight:600">{{ $item->item_description }}</td>
                        <td>{{ $item->category }}</td>
                        <td>{{ $item->unit }}</td>
                        <td style="font-weight:700">{{ $item->quantity }}</td>
                        <td>₱{{ number_format($item->estimated_cost, 2) }}</td>
                        <td style="font-weight:700">₱{{ number_format($total, 2) }}</td>
                        <td>
                            <span class="status-badge status-{{ $item->status }}">
                                {{ ucfirst($item->status) }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="summary-row">
                {{ $qKey }} Subtotal:
                <span>₱{{ number_format($qItems->sum(fn($i) => $i->quantity * $i->estimated_cost), 2) }}</span>
                &nbsp;|&nbsp; Items: <span>{{ $qItems->count() }}</span>
            </div>
        </div>
        @endif
    @endforeach

    <div class="grand-total">
        Grand Total Estimated Cost: ₱{{ number_format($grandTotal, 2) }}
    </div>

    <div class="signatories">
        <div class="sig-box">
            <div class="sig-line"></div>
            <p>{{ Auth::user()->name }}</p>
            <small>Prepared By / PPMP Officer</small>
        </div>
        <div class="sig-box">
            <div class="sig-line"></div>
            <p>___________________________</p>
            <small>Reviewed By / Supply Officer</small>
        </div>
        <div class="sig-box">
            <div class="sig-line"></div>
            <p>___________________________</p>
            <small>Approved By / Campus Director</small>
        </div>
    </div>

    <div class="print-footer">
        Supply Office · University of Antique – TLMC &nbsp;|&nbsp;
        Printed: {{ now()->format('F d, Y h:i A') }} by {{ Auth::user()->name }}
    </div>

    <script>window.onload = () => window.print();</script>
</body>
</html>