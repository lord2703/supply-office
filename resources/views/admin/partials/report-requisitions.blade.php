{{-- CCIS Requisitions tab of the reports page. Needs $requisitions, $risSummary, $risStatus, $dateFrom and $dateTo. --}}
@php $query = array_filter(['type' => 'ris', 'date_from' => $dateFrom, 'date_to' => $dateTo, 'ris_status' => $risStatus]); @endphp
@include('admin.partials.report-period', ['tab' => 'ris'])

<div class="stat-grid" style="margin-bottom:20px">
    @foreach([
        ['stat-blue',  'fa-dolly',         'Requisitions', $risSummary['total']],
        ['stat-amber', 'fa-clock',         'Pending',      $risSummary['pending']],
        ['stat-green', 'fa-circle-check',  'Issued',       $risSummary['issued']],
        ['stat-red',   'fa-circle-xmark',  'Denied',       $risSummary['denied']],
    ] as [$color, $icon, $label, $value])
    <div class="stat-card {{ $color }}">
        <div class="stat-icon"><i class="fas {{ $icon }}"></i></div>
        <div class="stat-info">
            <span class="stat-label">{{ $label }}</span>
            <span class="stat-value">{{ $value }}</span>
        </div>
    </div>
    @endforeach
</div>

<div class="section-card" style="margin-bottom:20px">
    <div class="section-header">
        <div class="section-title-row">
            <i class="fas fa-dolly"></i>
            <h3>Summary of CCIS Requisitions</h3>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <select name="ris_status" form="risFilterForm" aria-label="Filter by status" class="filter-select" data-period-submit>
                <option value="">All Status</option>
                @foreach(['pending', 'issued', 'denied'] as $option)
                <option value="{{ $option }}" @selected($risStatus === $option)>{{ ucfirst($option) }}</option>
                @endforeach
            </select>
            <a href="{{ route('admin.reports.print', $query) }}" target="_blank" class="btn-print"><i class="fas fa-print"></i> Print</a>
            <a href="{{ route('admin.reports.export', $query) }}" class="btn-excel"><i class="fas fa-file-excel"></i> Export</a>
        </div>
    </div>
    <div class="table-wrapper">
        <table class="data-table">
            <thead><tr><th>Item</th><th>Unit</th><th>Requisitions</th><th>Qty Requested</th><th>Qty Issued</th></tr></thead>
            <tbody>
                @forelse($risSummary['items'] as $row)
                <tr>
                    <td class="item-name-cell">{{ $row['name'] }}</td><td>{{ $row['unit'] }}</td><td>{{ $row['count'] }}</td>
                    <td>{{ number_format($row['requested']) }}</td><td>{{ number_format($row['issued']) }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="empty-row"><i class="fas fa-dolly"></i> No requisitions in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($requisitions->isNotEmpty())
<div class="section-card">
    <div class="section-title-row" style="margin-bottom:16px">
        <i class="fas fa-list"></i>
        <h3>Requisition List</h3>
    </div>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr><th>RIS No.</th><th>Date</th><th>PR No.</th><th>Item</th><th>Requested</th><th>Issued</th><th>Purpose</th><th>Requested By</th><th>Status</th></tr>
            </thead>
            <tbody>
                @foreach($requisitions as $ris)
                <tr>
                    <td><a href="{{ route('admin.ris.print', $ris) }}" target="_blank" class="ios-link" title="Open {{ $ris->ris_no }}">{{ $ris->ris_no }}</a></td>
                    <td>{{ $ris->created_at->format('m/d/Y') }}</td>
                    <td>{{ $ris->itemRequest->pr_no ?? '—' }}</td>
                    <td class="item-name-cell">{{ $ris->inventoryItem->name ?? '—' }}</td>
                    <td>{{ $ris->quantity_requested }} {{ $ris->inventoryItem?->unit }}</td>
                    <td>{{ $ris->quantity_issued ?? '—' }}</td>
                    <td>{{ $ris->purpose }}</td>
                    <td>{{ $ris->requester }}</td>
                    <td>{{ $ris->status_label }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
