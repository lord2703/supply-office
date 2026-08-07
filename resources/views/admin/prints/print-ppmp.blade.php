<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPMP — {{ $activity->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin/prints/print-ppmp.css') }}">
</head>
<body>

    <div class="ppmp-letterhead">
        <img src="{{ asset('images/ua-logo.png') }}" alt="UA Seal" class="ppmp-seal">
        <h1>UNIVERSITY OF ANTIQUE</h1>
        <h2>PROJECT PROCUREMENT MANAGEMENT PLAN (PPMP)</h2>
        <p>Tario-Lim Memorial Campus &nbsp;·&nbsp; Supply Management Office</p>
    </div>

    <div class="ppmp-status-row">
        <div class="ppmp-status-box {{ $activity->isApproved() ? 'checked' : '' }}">
            {{ $activity->isApproved() ? '✓' : '' }} INDICATIVE
        </div>
        <div class="ppmp-status-box">
            FINAL
        </div>
        <div class="ppmp-status-badge status-{{ $activity->status }}">
            {{ $activity->status_label }}
        </div>
    </div>

    <div class="ppmp-meta-grid">
        <div><span>Fiscal Year:</span> {{ $activity->activity_date?->format('Y') ?? now()->year }}</div>
        <div><span>End-User / Implementing Unit:</span> {{ $activity->department->name ?? '—' }}</div>
        <div><span>Activity Name:</span> {{ $activity->name }}</div>
        <div><span>Type of Project:</span> {{ $activity->activity_type ?? '—' }}</div>
        <div><span>Activity Date:</span> {{ $activity->activity_date?->format('F d, Y') ?? '—' }}</div>
        <div><span>Proposed By:</span> {{ $activity->creator->name ?? '—' }}</div>
        <div><span>Object of Expenditure:</span> {{ $activity->object_of_expenditure ?? '—' }}</div>
        <div><span>General Description:</span> {{ $activity->description ?: '—' }}</div>
    </div>

    <table class="ppmp-table">
        <thead>
            <tr>
                <th colspan="4">Procurement Project Details</th>
                <th colspan="3">Projected Timeline</th>
                <th colspan="2">Funding Details</th>
            </tr>
            <tr>
                <th>Item Name</th>
                <th>Qty</th>
                <th>Unit</th>
                <th>Unit Cost (₱)</th>
                <th>Mode of Procurement</th>
                <th>Pre-Proc. Conference</th>
                <th>Start / End of Procurement</th>
                <th>Source of Funds</th>
                <th>Total Amount (₱)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($activity->itemRequests as $i => $item)
            <tr>
                <td style="font-weight:600">{{ $item->item_description }}</td>
                <td>{{ $item->quantity_requested }}</td>
                <td>{{ $item->unit }}</td>
                <td>{{ number_format($item->unit_cost ?? 0, 2) }}</td>
                @if($i === 0)
                <td rowspan="{{ $activity->itemRequests->count() }}">{{ $activity->mode_of_procurement ?? '—' }}</td>
                <td rowspan="{{ $activity->itemRequests->count() }}">{{ $activity->pre_procurement_conference ?? '—' }}</td>
                <td rowspan="{{ $activity->itemRequests->count() }}">
                    {{ $activity->procurement_start?->format('m/Y') ?? '—' }} – {{ $activity->procurement_end?->format('m/Y') ?? '—' }}
                    @if($activity->expected_delivery)
                    <br><small>Delivery: {{ $activity->expected_delivery->format('m/Y') }}</small>
                    @endif
                </td>
                <td rowspan="{{ $activity->itemRequests->count() }}">
                    {{ $activity->source_of_funds ?? '—' }}
                    @if($activity->budget_code)
                    <br><small>Code: {{ $activity->budget_code }}</small>
                    @endif
                </td>
                @endif
                <td style="font-weight:700">{{ number_format($item->total_amount, 2) }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="9" class="ppmp-empty">No items attached to this activity yet.</td>
            </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="8" style="text-align:right;font-weight:800">Total Budget:</td>
                <td style="font-weight:800">₱{{ number_format($activity->estimated_budget, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    @if($activity->isRejected() && $activity->review_remarks)
    <div class="ppmp-remarks">
        <strong>Rejection Remarks:</strong> {{ $activity->review_remarks }}
    </div>
    @endif

    <div class="ppmp-signatories">
        <div class="sig-box">
            <div class="sig-line"></div>
            <p>{{ $activity->creator->name ?? '___________________' }}</p>
            <small>Prepared By / Proposing Unit</small>
        </div>
        <div class="sig-box">
            <div class="sig-line"></div>
            <p>{{ $activity->reviewer->name ?? '___________________' }}</p>
            <small>Reviewed / Approved By — Supply Office</small>
        </div>
        <div class="sig-box">
            <div class="sig-line"></div>
            <p>___________________________</p>
            <small>Budget Reviewed</small>
        </div>
    </div>

    <div class="ppmp-footer">
        Supply Office · University of Antique – TLMC &nbsp;|&nbsp; Printed: {{ now()->format('F d, Y h:i A') }}
    </div>

    <script>window.onload = () => window.print();</script>
</body>
</html>
