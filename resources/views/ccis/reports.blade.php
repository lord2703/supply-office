@extends('layouts.ccis')
@section('title', 'My Reports')
@section('page-title', 'Reports')

@section('content')

{{-- Summary Cards --}}
<div class="ccis-stat-grid" style="margin-bottom:20px">
    <div class="ccis-stat-card blue">
        <div class="ccis-stat-icon"><i class="fas fa-inbox"></i></div>
        <div><div class="ccis-stat-label">Total Requests</div><div class="ccis-stat-value">{{ $summary['total'] }}</div></div>
    </div>
    <div class="ccis-stat-card green">
        <div class="ccis-stat-icon"><i class="fas fa-circle-check"></i></div>
        <div><div class="ccis-stat-label">Approved</div><div class="ccis-stat-value">{{ $summary['approved'] }}</div></div>
    </div>
    <div class="ccis-stat-card amber">
        <div class="ccis-stat-icon"><i class="fas fa-clock"></i></div>
        <div><div class="ccis-stat-label">Pending</div><div class="ccis-stat-value">{{ $summary['pending'] }}</div></div>
    </div>
    <div class="ccis-stat-card red">
        <div class="ccis-stat-icon"><i class="fas fa-circle-xmark"></i></div>
        <div><div class="ccis-stat-label">Disapproved</div><div class="ccis-stat-value">{{ $summary['disapproved'] }}</div></div>
    </div>
</div>

{{-- Filter --}}
<div class="ccis-card" style="margin-bottom:20px">
    <div class="ccis-card-title" style="margin-bottom:14px">
        <i class="fas fa-filter"></i> Filter Report
    </div>
    <form method="GET" action="{{ route('ccis.reports.index') }}">
        <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
            <div class="ccis-form-group" style="margin:0;min-width:160px">
                <label>Status</label>
                <select name="status" class="filter-select">
                    <option value="">All Status</option>
                    <option value="approved"    {{ $status === 'approved'    ? 'selected' : '' }}>Approved</option>
                    <option value="pending"     {{ $status === 'pending'     ? 'selected' : '' }}>Pending</option>
                    <option value="disapproved" {{ $status === 'disapproved' ? 'selected' : '' }}>Disapproved</option>
                    <option value="cancelled"   {{ $status === 'cancelled'   ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            <div class="ccis-form-group" style="margin:0">
                <label>Date From</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}"
                       style="padding:8px 12px;border:1.5px solid var(--ccis-border);border-radius:9px;font-family:'Inter',sans-serif;font-size:13px">
            </div>
            <div class="ccis-form-group" style="margin:0">
                <label>Date To</label>
                <input type="date" name="date_to" value="{{ $dateTo }}"
                       style="padding:8px 12px;border:1.5px solid var(--ccis-border);border-radius:9px;font-family:'Inter',sans-serif;font-size:13px">
            </div>
            <button type="submit" class="ccis-btn ccis-btn-primary">
                <i class="fas fa-filter"></i> Apply
            </button>
            <a href="{{ route('ccis.reports.index') }}" class="ccis-btn ccis-btn-ghost">
                <i class="fas fa-rotate-left"></i> Reset
            </a>
        </div>
    </form>
</div>

{{-- Report Table --}}
<div class="ccis-card">
    <div class="ccis-card-header">
        <div class="ccis-card-title">
            <i class="fas fa-chart-bar"></i> Request History Report
        </div>
        <div style="display:flex;gap:10px;align-items:center">
            <div class="ccis-search">
                <i class="fas fa-magnifying-glass"></i>
                <input type="text" id="rptSearch" placeholder="Search...">
            </div>
            {{-- ✅ Print Button --}}
            <button type="button"
                    onclick="printReport()"
                    style="display:inline-flex;align-items:center;gap:6px;padding:9px 16px;background:#F8F9FC;border:1.5px solid var(--ccis-border,#E5E7EB);border-radius:10px;font-size:13px;font-weight:600;color:#374151;cursor:pointer;white-space:nowrap;font-family:'Inter',sans-serif">
                <i class="fas fa-print"></i> Print
            </button>
        </div>
    </div>

    <div style="display:flex;gap:16px;margin-bottom:16px;flex-wrap:wrap">
        <div style="padding:12px 18px;background:var(--ccis-light);border:1px solid #BBF7D0;border-radius:10px;font-size:13px">
            <i class="fas fa-boxes-stacked" style="color:var(--ccis-primary)"></i>
            <strong style="margin-left:6px">Total Items Approved:</strong> {{ $summary['total_qty'] }} units
        </div>
        <div style="padding:12px 18px;background:#FFF7ED;border:1px solid #FED7AA;border-radius:10px;font-size:13px">
            <i class="fas fa-calendar" style="color:#C2410C"></i>
            <strong style="margin-left:6px">Report Period:</strong>
            {{ $dateFrom ? \Carbon\Carbon::parse($dateFrom)->format('M d, Y') : 'All time' }}
            {{ $dateTo ? '— ' . \Carbon\Carbon::parse($dateTo)->format('M d, Y') : '' }}
        </div>
    </div>

    <div class="ccis-table-wrapper">
        <table class="ccis-table" id="rptTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Item</th>
                    <th>Category</th>
                    <th>Qty Requested</th>
                    <th>Qty Approved</th>
                    <th>Unit</th>
                    <th>Purpose</th>
                    <th>Date Submitted</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $i => $req)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td style="font-weight:600">{{ $req->item_description }}</td>
                    <td>{{ $req->category }}</td>
                    <td>{{ $req->quantity_requested }}</td>
                    <td>
                        @if($req->quantity_approved)
                            <strong style="color:var(--ccis-primary)">{{ $req->quantity_approved }}</strong>
                        @else —
                        @endif
                    </td>
                    <td>{{ $req->unit }}</td>
                    <td style="max-width:140px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"
                        title="{{ $req->purpose }}">{{ $req->purpose }}</td>
                    <td>{{ $req->created_at->format('M d, Y') }}</td>
                    <td><span class="ccis-status {{ $req->status }}">{{ $req->status_label }}</span></td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="ccis-empty-row">
                        <i class="fas fa-chart-bar" style="font-size:24px;opacity:0.3;display:block;margin-bottom:8px"></i>
                        No records found.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@push('scripts')
<script>
document.getElementById('rptSearch')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#rptTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});

function printReport() {
    const rows = Array.from(document.querySelectorAll('#rptTable tbody tr'))
                      .filter(r => r.style.display !== 'none');
    const period = `{{ $dateFrom ? \Carbon\Carbon::parse($dateFrom)->format('M d, Y') : 'All time' }}`
                 + `{{ $dateTo ? ' — ' . \Carbon\Carbon::parse($dateTo)->format('M d, Y') : '' }}`;

    let body = `<html><head><title>CCIS Request Report</title><style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:Arial,sans-serif;font-size:11px;padding:24px 32px;color:#111}
        h1{font-size:13px;font-weight:800;text-transform:uppercase;text-align:center;letter-spacing:0.5px}
        h2{font-size:12px;font-weight:700;text-transform:uppercase;text-align:center;margin:4px 0 2px}
        .sub{text-align:center;font-size:11px;color:#555;margin-bottom:12px}
        .meta{display:flex;justify-content:space-between;margin-bottom:10px;font-size:11px;background:#f8f9fc;border:1px solid #e5e7eb;border-radius:4px;padding:8px 12px}
        table{width:100%;border-collapse:collapse;margin-top:8px}
        th{background:#1e293b;color:#fff;padding:6px 8px;font-size:10px;text-transform:uppercase;text-align:left}
        td{padding:6px 8px;border-bottom:1px solid #e5e7eb;font-size:11px}
        tr:nth-child(even) td{background:#f8f9fc}
        .ft{text-align:center;margin-top:14px;font-size:10px;color:#94a3b8;border-top:1px solid #e5e7eb;padding-top:8px}
    </style></head><body>`;

    body += `<h1>University of Antique — Tario-Lim Memorial Campus</h1>`;
    body += `<h2>CCIS Department — Supply Request Report</h2>`;
    body += `<div class="sub">Generated: ${new Date().toLocaleString()}</div>`;
    body += `<div class="meta"><span><strong>Requested By:</strong> {{ Auth::user()->name }}</span><span><strong>Period:</strong> ${period}</span><span><strong>Total Records:</strong> ${rows.length}</span></div>`;
    body += `<table><thead><tr><th>#</th><th>Item</th><th>Category</th><th>Qty Req.</th><th>Qty Approved</th><th>Unit</th><th>Purpose</th><th>Date</th><th>Status</th></tr></thead><tbody>`;

    rows.forEach((r, i) => {
        const c = r.querySelectorAll('td');
        body += `<tr>${Array.from(c).map((td, idx) => `<td>${idx === 0 ? i + 1 : td.innerText}</td>`).join('')}</tr>`;
    });

    body += `</tbody></table><div class="ft">Supply Office · University of Antique – TLMC · Printed: ${new Date().toLocaleString()}</div></body></html>`;

    const w = window.open('', '_blank');
    w.document.write(body);
    w.document.close();
    w.onload = () => w.print();
}
</script>
@endpush

@endsection