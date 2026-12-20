<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ versioned_asset('js/theme.js') }}"></script>
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Activity Log — UA-TLMC</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/transactions.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha384-/o6I2CkkWC//PSjvWC/eYN7l3xM3tJm8ZzVkCOfp//W05QcE3mlGskpoHB6XqI+B" crossorigin="anonymous" referrerpolicy="no-referrer">
    @include('partials.app-style')
</head>
<body>

<div class="layout">
    @include('admin.partials.sidebar')
    <main class="main">
        @include('admin.partials.topbar', ['pageTitle' => 'Activity Log'])
        <div class="page-body" data-live-refresh>

<div class="section-card">
    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.activity-log.index') }}" class="proc-filters log-filters">
        <label class="sr-only" for="logUser">User</label>
        <select name="user_id" id="logUser" class="filter-select">
            <option value="">All users</option>
            @foreach($users as $u)
                <option value="{{ $u->id }}" @selected(($filters['user_id'] ?? '') == $u->id)>{{ $u->name }}</option>
            @endforeach
        </select>
        <label class="sr-only" for="logStatus">Result</label>
        <select name="status" id="logStatus" class="filter-select">
            <option value="">All results</option>
            <option value="success" @selected(($filters['status'] ?? '') === 'success')>Done</option>
            <option value="refused" @selected(($filters['status'] ?? '') === 'refused')>Refused</option>
        </select>
        <label class="log-date" for="logFrom">From
            <input type="date" name="date_from" id="logFrom" class="filter-select" value="{{ $filters['date_from'] ?? '' }}">
        </label>
        <label class="log-date" for="logTo">To
            <input type="date" name="date_to" id="logTo" class="filter-select" value="{{ $filters['date_to'] ?? '' }}">
        </label>
        <div class="search-box">
            <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
            <label class="sr-only" for="logSearch">Search</label>
            <input type="text" name="q" id="logSearch" autocomplete="off" placeholder="Search" value="{{ $filters['q'] ?? '' }}">
        </div>
        <button type="submit" class="btn-print"><i class="fas fa-filter"></i> Filter</button>
        @if(array_filter($filters))
            <a href="{{ route('admin.activity-log.index') }}" class="btn-print">Clear</a>
        @endif
        <a href="{{ route('admin.activity-log.export', request()->query()) }}" class="btn-excel">
            <i class="fas fa-file-excel"></i> Export
        </a>
    </form>

    @if($errors->any())
        <div class="alert-error-msg"><i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}</div>
    @endif

    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Action</th>
                    <th>User</th>
                    <th>Date</th>
                    <th>IP Address</th>
                    <th>Result</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    @php
                        $details = rtrim((string) $log->description, '.') === $log->action_label ? '' : (string) $log->description;
                        $record  = $log->subject && !str_contains($details, \Illuminate\Support\Str::after($log->subject, ': ')) ? $log->subject : '';
                    @endphp
                    <td>
                        <div class="log-action">{{ $log->action_label }}</div>
                        @if($details || $record)
                            <div class="log-details">{{ trim($record . ' ' . $details) }}</div>
                        @endif
                    </td>
                    <td>{{ $log->user?->name ?? $log->user_name ?? '—' }}</td>
                    <td class="log-date-cell"><span>{{ $log->created_at?->format('M j, Y') }}</span> <span>{{ $log->created_at?->format('g:i A') }}</span></td>
                    <td>{{ $log->ip_address ?? '—' }}</td>
                    <td>
                        @if($log->status === 'success')
                            <span class="log-done">Done</span>
                        @else
                            <span class="status-badge out">Refused</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="empty-row">
                        <i class="fas fa-list-check"></i> No activity recorded{{ array_filter($filters) ? ' for these filters' : ' yet' }}.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->total())
        <div class="pagination-wrap">{{ $logs->links() }}</div>
    @endif
</div>

        </div>
    </main>
</div>

</body>
</html>
