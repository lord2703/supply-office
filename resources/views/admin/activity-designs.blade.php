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
        <table class="excel-table ppmp-live-table" id="adTable">
            <thead>
                <tr>
                    <th rowspan="2" style="width:30px">#</th>
                    <th rowspan="2" style="min-width:170px">General Description and Objective<br>of the Project to be Procured</th>
                    <th rowspan="2">Object of Expenditure</th>
                    <th rowspan="2">Type of the Project<br>to be Procured</th>
                    <th colspan="4" style="text-align:center">Quantity and Size of the Project to be Procured</th>
                    <th rowspan="2">Recommended Mode<br>of Procurement</th>
                    <th rowspan="2">Pre-Procurement<br>Conference, if applicable</th>
                    <th colspan="3" style="text-align:center">Projected Timeline (MM/YYYY)</th>
                    <th colspan="2" style="text-align:center">Funding Details</th>
                    <th rowspan="2">Attached Supporting<br>Documents</th>
                    <th rowspan="2">Remarks</th>
                    <th rowspan="2">Proposed By</th>
                    <th rowspan="2">Status</th>
                    <th rowspan="2">Reviewed By</th>
                    <th rowspan="2" style="width:170px">Actions</th>
                </tr>
                <tr>
                    <th>Item Name</th>
                    <th>Qty</th>
                    <th>Unit</th>
                    <th>Unit Cost (₱)</th>
                    <th>Start of Procurement<br>Activity</th>
                    <th>End of Procurement<br>Activity</th>
                    <th>Expected Delivery /<br>Implementation Period</th>
                    <th>Source of Funds</th>
                    <th>Estimated Budget (₱)</th>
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
                    $items    = $act->itemRequests;
                    $rowCount = max($items->count(), 1);
                    $rowNum   = $loop->iteration + ($activities->currentPage() - 1) * $activities->perPage();
                @endphp

                @forelse($items as $idx => $item)
                <tr data-status="{{ $act->status }}" data-activity="{{ $act->id }}">
                    @if($idx === 0)
                    <td rowspan="{{ $rowCount }}" style="color:#94a3b8;font-size:12px">{{ $rowNum }}</td>
                    <td rowspan="{{ $rowCount }}" style="font-weight:600;max-width:200px">
                        {{ $act->name }}
                        @if($act->description)
                        <div style="font-weight:400;font-size:11.5px;color:#64748B;margin-top:2px">{{ $act->description }}</div>
                        @endif
                        @if($act->isRejected() && $act->review_remarks)
                        <div class="ad-remarks"><strong>Rejection remarks:</strong> {{ $act->review_remarks }}</div>
                        @endif
                    </td>
                    <td rowspan="{{ $rowCount }}">{{ $act->object_of_expenditure ?? '—' }}</td>
                    <td rowspan="{{ $rowCount }}">{{ $act->activity_type ?? '—' }}</td>
                    @endif
                    <td style="font-weight:600">{{ $item->item_description }}</td>
                    <td>{{ $item->quantity_requested }}</td>
                    <td>{{ $item->unit }}</td>
                    <td>{{ $item->unit_cost ? number_format($item->unit_cost, 2) : '—' }}</td>
                    @if($idx === 0)
                    <td rowspan="{{ $rowCount }}">{{ $act->mode_of_procurement ?? '—' }}</td>
                    <td rowspan="{{ $rowCount }}">{{ $act->pre_procurement_conference ?? '—' }}</td>
                    <td rowspan="{{ $rowCount }}">{{ $act->procurement_start?->format('m/Y') ?? '—' }}</td>
                    <td rowspan="{{ $rowCount }}">{{ $act->procurement_end?->format('m/Y') ?? '—' }}</td>
                    <td rowspan="{{ $rowCount }}">{{ $act->expected_delivery?->format('m/Y') ?? '—' }}</td>
                    <td rowspan="{{ $rowCount }}">{{ $act->source_of_funds ?? '—' }}</td>
                    <td rowspan="{{ $rowCount }}" style="font-weight:700">₱{{ number_format($act->estimated_budget, 2) }}</td>
                    <td rowspan="{{ $rowCount }}" style="color:#94a3b8;font-size:12px;text-align:center">—</td>
                    @endif
                    <td style="font-size:12px;max-width:160px">{{ $item->remarks ?: '—' }}</td>
                    @if($idx === 0)
                    <td rowspan="{{ $rowCount }}">{{ $act->creator->name ?? '—' }}</td>
                    <td rowspan="{{ $rowCount }}">
                        <span class="ad-badge" style="background:{{ $badge['bg'] }};color:{{ $badge['color'] }}">
                            <span class="dot" style="background:{{ $badge['dot'] }}"></span>{{ $act->status_label }}
                        </span>
                    </td>
                    <td rowspan="{{ $rowCount }}" style="font-size:12px;color:#64748B">
                        {{ $act->reviewer->name ?? '—' }}
                        @if($act->reviewed_at)<br><span style="font-size:11px">{{ $act->reviewed_at->format('M d, g:i A') }}</span>@endif
                    </td>
                    <td rowspan="{{ $rowCount }}">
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
                            <button type="button" class="ad-btn" style="background:#F59E0B;color:#fff"
                                    onclick='openPpmpModal(@json($act))'>
                                <i class="fas fa-file-invoice-dollar"></i> PPMP
                            </button>
                            <a href="{{ route('admin.activity-designs.print', $act) }}" target="_blank"
                               class="ad-btn" style="background:#475569;color:#fff">
                                <i class="fas fa-print"></i> Print
                            </a>
                        </div>
                    </td>
                    @endif
                </tr>
                @empty
                {{-- Activity proposed, no items attached yet --}}
                <tr data-status="{{ $act->status }}" data-activity="{{ $act->id }}">
                    <td style="color:#94a3b8;font-size:12px">{{ $rowNum }}</td>
                    <td style="font-weight:600;max-width:200px">
                        {{ $act->name }}
                        @if($act->description)
                        <div style="font-weight:400;font-size:11.5px;color:#64748B;margin-top:2px">{{ $act->description }}</div>
                        @endif
                    </td>
                    <td>{{ $act->object_of_expenditure ?? '—' }}</td>
                    <td>{{ $act->activity_type ?? '—' }}</td>
                    <td colspan="4" style="text-align:center;color:#94a3b8;font-style:italic">No items yet</td>
                    <td>{{ $act->mode_of_procurement ?? '—' }}</td>
                    <td>{{ $act->pre_procurement_conference ?? '—' }}</td>
                    <td>{{ $act->procurement_start?->format('m/Y') ?? '—' }}</td>
                    <td>{{ $act->procurement_end?->format('m/Y') ?? '—' }}</td>
                    <td>{{ $act->expected_delivery?->format('m/Y') ?? '—' }}</td>
                    <td>{{ $act->source_of_funds ?? '—' }}</td>
                    <td style="font-weight:700">₱0.00</td>
                    <td style="color:#94a3b8;font-size:12px;text-align:center">—</td>
                    <td style="font-size:12px">—</td>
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
                            <button type="button" class="ad-btn" style="background:#F59E0B;color:#fff"
                                    onclick='openPpmpModal(@json($act))'>
                                <i class="fas fa-file-invoice-dollar"></i> PPMP
                            </button>
                            <a href="{{ route('admin.activity-designs.print', $act) }}" target="_blank"
                               class="ad-btn" style="background:#475569;color:#fff">
                                <i class="fas fa-print"></i> Print
                            </a>
                        </div>
                    </td>
                </tr>
                @endforelse
                @empty
                <tr>
                    <td colspan="21" style="text-align:center;padding:36px;color:#94a3b8">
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

{{-- ══ PPMP DETAILS MODAL — procurement fields + per-item costing ══ --}}
<div class="ad-modal" id="ppmpModal">
    <div class="ad-modal-card" style="max-width:760px">
        <div class="ad-modal-head">
            <span><i class="fas fa-file-invoice-dollar"></i> PPMP Details — <span id="ppmpActivityName"></span></span>
            <button class="ad-btn ad-btn-ghost" onclick="closePpmpModal()"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" id="ppmpForm">
            @csrf
            <div class="ad-modal-body" style="max-height:68vh;overflow-y:auto">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px">
                    <div>
                        <label class="ad-label" for="ppmpObjectOfExpenditure">Object of Expenditure</label>
                        <input type="text" name="object_of_expenditure" id="ppmpObjectOfExpenditure" class="ad-input"
                               placeholder="e.g. Food Expense">
                    </div>
                    <div>
                        <label class="ad-label" for="ppmpMode">Recommended Mode of Procurement</label>
                        <input type="text" name="mode_of_procurement" id="ppmpMode" class="ad-input"
                               placeholder="e.g. Small Value Procurement (SVP)">
                    </div>
                    <div>
                        <label class="ad-label" for="ppmpPreProc">Pre-Procurement Conference</label>
                        <select name="pre_procurement_conference" id="ppmpPreProc" class="ad-input">
                            <option value="">—</option>
                            <option value="Yes">Yes</option>
                            <option value="No">No</option>
                        </select>
                    </div>
                    <div>
                        <label class="ad-label" for="ppmpSource">Source of Funds</label>
                        <input type="text" name="source_of_funds" id="ppmpSource" class="ad-input" placeholder="e.g. TFCF">
                    </div>
                    <div>
                        <label class="ad-label" for="ppmpStart">Start of Procurement Activity</label>
                        <input type="date" name="procurement_start" id="ppmpStart" class="ad-input">
                    </div>
                    <div>
                        <label class="ad-label" for="ppmpEnd">End of Procurement Activity</label>
                        <input type="date" name="procurement_end" id="ppmpEnd" class="ad-input">
                    </div>
                    <div>
                        <label class="ad-label" for="ppmpDelivery">Expected Delivery / Implementation</label>
                        <input type="date" name="expected_delivery" id="ppmpDelivery" class="ad-input">
                    </div>
                    <div>
                        <label class="ad-label" for="ppmpCode">Budget Code</label>
                        <input type="text" name="budget_code" id="ppmpCode" class="ad-input" placeholder="e.g. 05">
                    </div>
                </div>

                <div style="border-top:1px solid #E2E8F0;margin:4px 0 14px"></div>

                <label class="ad-label" style="margin-bottom:8px">Item Costing</label>
                <table class="excel-table" style="width:100%;margin-bottom:10px">
                    <thead>
                        <tr><th>Item Name</th><th style="width:60px">Qty</th><th style="width:80px">Unit</th>
                            <th style="width:120px">Unit Cost (₱)</th><th style="width:100px">Total (₱)</th></tr>
                    </thead>
                    <tbody id="ppmpItemsBody"></tbody>
                </table>
                <div style="text-align:right;font-weight:800;font-size:15px;padding:6px 4px">
                    Estimated Budget: ₱<span id="ppmpGrandTotal">0.00</span>
                </div>
            </div>
            <div class="ad-modal-foot">
                <button type="button" class="ad-btn ad-btn-ghost" onclick="closePpmpModal()">Cancel</button>
                <button type="submit" class="ad-btn" style="background:#2563EB;color:#fff">
                    <i class="fas fa-save"></i> Save PPMP Details
                </button>
            </div>
        </form>
    </div>
</div>

<script src="{{ asset('js/admin/sidebar.js') }}"></script>
<script src="{{ asset('js/admin/topbar.js') }}"></script>
<script src="{{ asset('js/admin/activity-designs.js') }}"></script>
</body>
</html>