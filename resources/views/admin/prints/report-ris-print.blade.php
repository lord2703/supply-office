<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Summary of CCIS Requisitions — Supply Office</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/prints/print-common.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/prints/report-iur-print.css') }}">
</head>
<body>
    @include('admin.prints.report-head', ['title' => 'Summary of CCIS Requisitions', 'period' => \App\Support\ReportPeriod::label($dateFrom, $dateTo)])

    <div class="meta-grid">
        <div><span>Status:</span> {{ $risStatus ? ucfirst($risStatus) : 'All Status' }}</div>
        <div><span>Requisitions:</span> {{ $risSummary['total'] }}</div>
        <div><span>Generated:</span> {{ now()->format('F d, Y h:i A') }}</div>
        <div><span>Pending:</span> {{ $risSummary['pending'] }}</div>
        <div><span>Issued:</span> {{ $risSummary['issued'] }}</div>
        <div><span>Denied:</span> {{ $risSummary['denied'] }}</div>
    </div>

    <h2 class="table-title">Summary by Item</h2>
    <table>
        <thead><tr><th>Item</th><th>Unit</th><th>Requisitions</th><th>Qty Requested</th><th>Qty Issued</th></tr></thead>
        <tbody>
            @forelse($risSummary['items'] as $row)
            <tr>
                <td>{{ $row['name'] }}</td><td>{{ $row['unit'] }}</td><td>{{ $row['count'] }}</td>
                <td>{{ number_format($row['requested']) }}</td><td>{{ number_format($row['issued']) }}</td>
            </tr>
            @empty
            <tr><td colspan="5" class="empty-row">No requisitions found for the selected period.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if($requisitions->isNotEmpty())
    <h2 class="table-title">Requisition List</h2>
    <table>
        <thead>
            <tr><th>RIS No.</th><th>Date</th><th>PR No.</th><th>Item</th><th>Unit</th><th>Requested</th><th>Issued</th><th>Purpose</th><th>Status</th></tr>
        </thead>
        <tbody>
            @foreach($requisitions as $ris)
            <tr>
                <td><span class="txn-id">{{ $ris->ris_no }}</span></td>
                <td>{{ $ris->created_at->format('m/d/Y') }}</td>
                <td>{{ $ris->itemRequest->pr_no ?? '—' }}</td>
                <td>{{ $ris->inventoryItem->name ?? '—' }}</td>
                <td>{{ $ris->inventoryItem->unit ?? '—' }}</td>
                <td>{{ $ris->quantity_requested }}</td>
                <td>{{ $ris->quantity_issued ?? '—' }}</td>
                <td>{{ $ris->purpose }}</td>
                <td>{{ $ris->status_label }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <div class="signatories">
        @foreach(['Prepared By' => Auth::user()->name, 'Reviewed By' => $appSettings['supply_custodian'], 'Approved By' => $appSettings['campus_director']] as $label => $name)
        <div class="sig-box">
            <div class="sig-line"></div>
            <p>{{ $name ?: '___________________________' }}</p>
            <small>{{ $label }}</small>
        </div>
        @endforeach
    </div>

    <script>window.onload = () => window.print();</script>
</body>
</html>
