<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>CCIS Dashboard — UA-TLMC</title>
    <link rel="stylesheet" href="{{ asset('css/ccis/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ccis/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ccis/dashboard.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<script src="{{ asset('js/browser-check.js') }}"></script>

<div class="ccis-layout">
    @include('ccis.partials.sidebar')
    <main class="ccis-main">
        @include('ccis.partials.topbar', ['pageTitle' => 'Dashboard'])
        <div class="ccis-page-body">

{{-- Welcome --}}
<div class="ccis-welcome-banner">
    <div>
        <h2>
            {{-- FIX: fa-hand shares a Unicode codepoint with the standard waving-hand
                 emoji, so some browsers render it in color instead of as a flat glyph.
                 Swapped for fa-circle-check, which stays a plain Font Awesome-only icon
                 like the rest of the icon set on this page. --}}
            Welcome back, {{ Auth::user()->name }}! <i class="fas fa-circle-check" style="color:#bbf7d0;"></i>
        </h2>
        <p>Here's your request overview for today.</p>
    </div>
    <a href="{{ route('ccis.procurement.index', 'purchase-requests') }}" class="ccis-btn" style="background:rgba(255,255,255,0.15);color:#fff;border:1px solid rgba(255,255,255,0.3)">
        <i class="fas fa-plus"></i> New Request
    </a>
</div>

{{-- Stats --}}
<div class="ccis-stat-grid">
    <div class="ccis-stat-card blue">
        <div class="ccis-stat-icon"><i class="fas fa-inbox"></i></div>
        <div>
            <div class="ccis-stat-label">Total Requests</div>
            <div class="ccis-stat-value">{{ $total }}</div>
        </div>
    </div>
    <div class="ccis-stat-card amber">
        <div class="ccis-stat-icon"><i class="fas fa-clock"></i></div>
        <div>
            <div class="ccis-stat-label">Pending / In Review</div>
            <div class="ccis-stat-value">{{ $pending }}</div>
        </div>
    </div>
    <div class="ccis-stat-card green">
        <div class="ccis-stat-icon"><i class="fas fa-circle-check"></i></div>
        <div>
            <div class="ccis-stat-label">Approved</div>
            <div class="ccis-stat-value">{{ $approved }}</div>
        </div>
    </div>
    <div class="ccis-stat-card red">
        <div class="ccis-stat-icon"><i class="fas fa-circle-xmark"></i></div>
        <div>
            <div class="ccis-stat-label">Disapproved</div>
            <div class="ccis-stat-value">{{ $disapproved }}</div>
        </div>
    </div>
</div>

<div class="ccis-dashboard-grid">

    {{-- Recent Requests --}}
    <div class="ccis-card">
        <div class="ccis-card-header">
            <div class="ccis-card-title">
                <i class="fas fa-clock-rotate-left"></i>
                Recent Requests
            </div>
            <a href="{{ route('ccis.procurement.index', 'purchase-requests') }}" class="ccis-btn ccis-btn-outline ccis-btn-sm">
                View All <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="ccis-table-wrapper">
            <table class="ccis-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Qty Requested</th>
                        <th>Qty Approved</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentRequests as $req)
                    <tr>
                        <td style="font-weight:600">{{ $req->item_description }}</td>
                        <td>{{ $req->quantity_requested }} {{ $req->unit }}</td>
                        <td>
                            @if($req->quantity_approved)
                                {{ $req->quantity_approved }} {{ $req->unit }}
                            @else
                                <span style="color:#94a3b8">—</span>
                            @endif
                        </td>
                        <td>{{ $req->created_at->format('M d, Y') }}</td>
                        <td>
                            <span class="ccis-status {{ $req->status }}">
                                {{ $req->status_label }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="ccis-empty-row">
                            <i class="fas fa-inbox"></i> No requests yet.
                            <a href="{{ route('ccis.procurement.index', 'purchase-requests') }}" style="color:var(--ccis-primary);font-weight:600;margin-left:6px">Submit your first request →</a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Notifications Panel --}}
    <div class="ccis-card">
        <div class="ccis-card-title" style="margin-bottom:16px">
            <i class="fas fa-bell"></i>
            Notifications
            @if($unreadNotifs > 0)
            <span class="ccis-badge" style="margin-left:auto">{{ $unreadNotifs }}</span>
            @endif
        </div>

        @forelse($notifications as $notif)
        <div style="display:flex;gap:10px;padding:10px 0;border-bottom:1px solid #F1F5F9;cursor:pointer"
             onclick="window.location='{{ $notif->link ?? '#' }}'">
            <div style="width:32px;height:32px;border-radius:8px;background:{{ $notif->color }}20;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <i class="{{ $notif->icon }}" style="font-size:13px;color:{{ $notif->color }}"></i>
            </div>
            <div style="flex:1;min-width:0">
                <div style="font-size:12.5px;font-weight:600;{{ $notif->is_read ? 'color:#64748b' : 'color:#0f172a' }}">
                    {{ $notif->title }}
                </div>
                <div style="font-size:11.5px;color:#94a3b8;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                    {{ $notif->message }}
                </div>
                <div style="font-size:11px;color:#cbd5e1;margin-top:3px">
                    {{ $notif->created_at->diffForHumans() }}
                </div>
            </div>
            @if(!$notif->is_read)
            <div style="width:7px;height:7px;background:var(--ccis-primary);border-radius:50%;flex-shrink:0;margin-top:4px"></div>
            @endif
        </div>
        @empty
        <div class="ccis-notif-empty">
            <i class="fas fa-bell-slash"></i>
            <p>No notifications</p>
        </div>
        @endforelse
    </div>

</div>

        </div>
    </main>
</div>

</body>
</html>