<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Activity Designs — UA-TLMC</title>
    <link rel="stylesheet" href="{{ asset('css/admin/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/ccis-requests.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/activity-designs.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="layout">
    @include('admin.partials.sidebar')
    <main class="main">
        @include('admin.partials.topbar', ['pageTitle' => 'Activity Designs'])
        <div class="page-body">

{{-- Stat Cards --}}
<div class="stat-grid" style="margin-bottom:20px">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-clipboard-list"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total Proposals</span>
            <span class="stat-value">{{ $total }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-clipboard-list"></i></div>
    </div>
    <div class="stat-card stat-amber">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <span class="stat-label">Pending Review</span>
            <span class="stat-value">{{ $pending }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-circle-check"></i></div>
        <div class="stat-info">
            <span class="stat-label">Approved</span>
            <span class="stat-value">{{ $approved }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-circle-check"></i></div>
    </div>
    <div class="stat-card stat-red">
        <div class="stat-icon"><i class="fas fa-circle-xmark"></i></div>
        <div class="stat-info">
            <span class="stat-label">Rejected</span>
            <span class="stat-value">{{ $rejected }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-circle-xmark"></i></div>
    </div>
</div>

<div class="section-card">
    <div class="section-header">
        <div class="section-title-row">
            <i class="fas fa-clipboard-list"></i>
            <h3>Activity Design Proposals</h3>
        </div>
        <div class="search-box">
            <i class="fas fa-magnifying-glass"></i>
            <input type="text" id="searchInput" autocomplete="off" placeholder="Search activities...">
        </div>
    </div>

    @if(session('success'))
        <div class="alert-success-msg"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert-error-msg"><i class="fas fa-circle-exclamation"></i> {{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert-error-msg"><i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}</div>
    @endif

    <div class="table-wrapper" style="overflow-x:auto">
        <table class="excel-table" id="adTable">
            <thead>
                <tr>
                    <th style="width:30px">#</th>
                    <th>Activity Name</th>
                    <th>Date</th>
                    <th>Attachment</th>
                    <th>Proposed By</th>
                    <th>Status</th>
                    <th>Reviewed By</th>
                    <th style="width:170px">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($activities as $act)
                @php
                    $badge = match($act->status) {
                        'pending'  => ['bg'=>'#FEF3C7','color'=>'#B45309','dot'=>'#F59E0B'],
                        'approved' => ['bg'=>'#DCFCE7','color'=>'#15803D','dot'=>'#22C55E'],
                        'rejected' => ['bg'=>'#FEE2E2','color'=>'#991B1B','dot'=>'#EF4444'],
                        default    => ['bg'=>'#F3F4F6','color'=>'#6B7280','dot'=>'#9CA3AF'],
                    };
                    $rowNum = $loop->iteration + ($activities->currentPage() - 1) * $activities->perPage();
                @endphp
                <tr data-status="{{ $act->status }}">
                    <td style="color:#94a3b8;font-size:12px">{{ $rowNum }}</td>
                    <td style="font-weight:600;max-width:220px">
                        {{ $act->name }}
                        @if($act->isRejected() && $act->review_remarks)
                        <div class="ad-remarks"><strong>Rejection remarks:</strong> {{ $act->review_remarks }}</div>
                        @endif
                    </td>
                    <td>{{ $act->activity_date?->format('M d, Y') ?? '—' }}</td>
                    <td>
                        @if($act->attachment_path)
                        <a href="{{ $act->attachment_url }}" target="_blank" style="color:#2563EB;font-size:12.5px">
                            <i class="fas fa-file-pdf"></i> {{ \Illuminate\Support\Str::limit($act->attachment_original_name ?? 'View PDF', 24) }}
                        </a>
                        @else
                        <span style="color:#94a3b8;font-size:12px">Not attached</span>
                        @endif
                    </td>
                    <td>{{ $act->creator->name ?? '—' }}</td>
                    <td>
                        <span class="ad-badge" style="background:{{ $badge['bg'] }};color:{{ $badge['color'] }}">
                            <span class="dot" style="background:{{ $badge['dot'] }}"></span>{{ $act->status_label }}
                        </span>
                    </td>
                    <td style="font-size:12px;color:#64748B">
                        {{ $act->reviewer->name ?? '—' }}
                        @if($act->reviewed_at)<br><span style="font-size:11px">{{ $act->reviewed_at->format('M d, g:i A') }}</span>@endif
                    </td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap">
                            @if($act->isPending())
                            <form method="POST" action="{{ route('admin.activity-designs.approve', $act) }}"
                                  onsubmit="return confirm('Approve activity design \'{{ addslashes($act->name) }}\'?')">
                                @csrf
                                <button type="submit" class="ad-btn" style="background:#16A34A;color:#fff">
                                    <i class="fas fa-check"></i> Approve
                                </button>
                            </form>
                            <button class="ad-btn ad-btn-danger"
                                    onclick="openRejectModal({{ $act->id }}, '{{ addslashes($act->name) }}')">
                                <i class="fas fa-xmark"></i> Reject
                            </button>
                            @endif
                            @if($act->attachment_path)
                            <a href="{{ route('admin.activity-designs.print', $act) }}" target="_blank"
                               class="ad-btn" style="background:#475569;color:#fff">
                                <i class="fas fa-file-pdf"></i> View PDF
                            </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align:center;padding:36px;color:#94a3b8">
                        <i class="fas fa-clipboard-list" style="font-size:24px;opacity:.3;display:block;margin-bottom:8px"></i>
                        No activity design proposals yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($activities->hasPages())
    <div style="padding:14px 4px">{{ $activities->links() }}</div>
    @endif
</div>

        </div>
    </main>
</div>

{{-- ══ REJECT MODAL — remarks required ═══════════════════ --}}
<div class="ad-modal" id="rejectModal">
    <div class="ad-modal-card">
        <div class="ad-modal-head">
            <span><i class="fas fa-circle-xmark" style="color:#DC2626"></i> Reject Activity Design</span>
            <button class="ad-btn ad-btn-ghost" onclick="closeRejectModal()"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" id="rejectForm" onsubmit="return validateReject()">
            @csrf
            <div class="ad-modal-body">
                <p id="rejectInfo" style="font-size:13px;color:#475569;margin-bottom:12px"></p>
                <label style="font-size:12px;font-weight:700;color:#0F172A;display:block;margin-bottom:6px">
                    Reason for rejection <span style="color:#DC2626">*</span>
                </label>
                <textarea name="remarks" id="rejectRemarks" class="ad-textarea" maxlength="1000"
                          placeholder="Explain why this activity design is being rejected — the department will see this."></textarea>
                <span id="rejectError" style="display:none;color:#DC2626;font-size:12px;margin-top:4px"></span>
            </div>
            <div class="ad-modal-foot">
                <button type="button" class="ad-btn ad-btn-ghost" onclick="closeRejectModal()">Cancel</button>
                <button type="submit" class="ad-btn ad-btn-danger"><i class="fas fa-xmark"></i> Reject with Remarks</button>
            </div>
        </form>
    </div>
</div>

<script src="{{ asset('js/admin/sidebar.js') }}"></script>
<script src="{{ asset('js/admin/topbar.js') }}"></script>
<script src="{{ asset('js/admin/activity-designs.js') }}"></script>
</body>
</html>