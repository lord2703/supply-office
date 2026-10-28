<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ versioned_asset('js/theme.js') }}"></script>
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>My Reports — UA-TLMC</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/reports.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha384-/o6I2CkkWC//PSjvWC/eYN7l3xM3tJm8ZzVkCOfp//W05QcE3mlGskpoHB6XqI+B" crossorigin="anonymous" referrerpolicy="no-referrer">
</head>
<body>

<script src="{{ versioned_asset('js/browser-check.js') }}"></script>

<div class="ccis-layout">
    @include('ccis.partials.sidebar')
    <main class="ccis-main">
        @include('ccis.partials.topbar', ['pageTitle' => 'Reports'])
        <div class="ccis-page-body">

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
                <label for="rptStatus">Status</label>
                <select name="status" id="rptStatus" class="filter-select">
                    <option value="">All Status</option>
                    <option value="approved"    {{ $status === 'approved'    ? 'selected' : '' }}>Approved</option>
                    <option value="pending"     {{ $status === 'pending'     ? 'selected' : '' }}>Pending</option>
                    <option value="disapproved" {{ $status === 'disapproved' ? 'selected' : '' }}>Disapproved</option>
                    <option value="cancelled"   {{ $status === 'cancelled'   ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            {{-- Activity filter --}}
            <div class="ccis-form-group" style="margin:0;min-width:180px">
                <label for="rptActivity">Activity</label>
                <select name="activity_id" id="rptActivity" class="filter-select">
                    <option value="">All Activities</option>
                    @foreach($activities as $activity)
                    <option value="{{ $activity->id }}" {{ (string)$activityId === (string)$activity->id ? 'selected' : '' }}>
                        {{ $activity->name }}
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="ccis-form-group" style="margin:0">
                <label for="rptDateFrom">Date From</label>
                <input type="date" name="date_from" id="rptDateFrom" autocomplete="off" value="{{ $dateFrom }}"
                       style="padding:8px 12px;border:1.5px solid var(--ccis-border);border-radius:9px;font-family:'Inter',sans-serif;font-size:13px">
            </div>
            <div class="ccis-form-group" style="margin:0">
                <label for="rptDateTo">Date To</label>
                <input type="date" name="date_to" id="rptDateTo" autocomplete="off" value="{{ $dateTo }}"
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
                <input type="text" id="rptSearch" autocomplete="off" placeholder="Search...">
            </div>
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
                    <th>Activity</th>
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
                    <td>{{ $req->activity->name ?? '—' }}</td>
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
                    <td colspan="10" class="ccis-empty-row">
                        <i class="fas fa-chart-bar" style="font-size:24px;opacity:0.3;display:block;margin-bottom:8px"></i>
                        No records found.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

        </div>
    </main>
</div>

<script>
window.PAGE_CONFIG = {
    userName: '{{ Auth::user()->name }}',
    period: '{{ $dateFrom ? \Carbon\Carbon::parse($dateFrom)->format('M d, Y') : 'All time' }}{{ $dateTo ? " \u2014 " . \Carbon\Carbon::parse($dateTo)->format('M d, Y') : '' }}'
};
</script>
<script src="{{ versioned_asset('js/ccis/reports.js') }}"></script>
</body>
</html>