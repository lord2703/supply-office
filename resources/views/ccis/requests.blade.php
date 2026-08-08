<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>My Requests — CCIS Portal</title>
    <link rel="stylesheet" href="{{ asset('css/ccis/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ccis/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ccis/requests.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ccis/activity-designs.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<script src="{{ asset('js/browser-check.js') }}"></script>

<div class="ccis-layout">
    @include('ccis.partials.sidebar')
    <main class="ccis-main">
        @include('ccis.partials.topbar', ['pageTitle' => 'My Requests'])
        <div class="ccis-page-body">

{{-- Stats --}}
<div class="ccis-stat-grid" style="margin-bottom:20px">
    <div class="ccis-stat-card blue">
        <div class="ccis-stat-icon"><i class="fas fa-inbox"></i></div>
        <div>
            <div class="ccis-stat-label">Total</div>
            <div class="ccis-stat-value" data-stat="total">{{ $total }}</div>
        </div>
    </div>
    <div class="ccis-stat-card amber">
        <div class="ccis-stat-icon"><i class="fas fa-clock"></i></div>
        <div>
            <div class="ccis-stat-label">Pending</div>
            <div class="ccis-stat-value" data-stat="pending">{{ $pending }}</div>
        </div>
    </div>
    <div class="ccis-stat-card green">
        <div class="ccis-stat-icon"><i class="fas fa-circle-check"></i></div>
        <div>
            <div class="ccis-stat-label">Approved</div>
            <div class="ccis-stat-value" data-stat="approved">{{ $approved }}</div>
        </div>
    </div>
    <div class="ccis-stat-card red">
        <div class="ccis-stat-icon"><i class="fas fa-circle-xmark"></i></div>
        <div>
            <div class="ccis-stat-label">Disapproved</div>
            <div class="ccis-stat-value" data-stat="disapproved">{{ $disapproved }}</div>
        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════
     ACTIVITY DESIGNS — proposing a new one is its own dedicated
     flow (New Activity Design button + modal below), separate
     from submitting Purchase Request items against an existing one.
════════════════════════════════════════════════════════ --}}
<div class="ccis-card" style="margin-bottom:20px">
    <div class="ccis-card-header">
        <div class="ccis-card-title">
            <i class="fas fa-clipboard-list"></i> Activity Designs
        </div>
        <button class="ccis-btn ccis-btn-primary" onclick="openNewActivityModal()">
            <i class="fas fa-plus"></i> New Activity Design
        </button>
    </div>

    <div class="ccis-table-wrapper" style="overflow-x:auto">
        <table class="ccis-table ppmp-live-table" id="activityTable">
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
                    <th rowspan="2">Status</th>
                    <th rowspan="2">Supply Office Remarks</th>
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
                    $adBadge = match($act->status) {
                        'pending'  => ['bg'=>'#FEF3C7','color'=>'#B45309','dot'=>'#F59E0B'],
                        'approved' => ['bg'=>'#DCFCE7','color'=>'#15803D','dot'=>'#22C55E'],
                        'rejected' => ['bg'=>'#FEE2E2','color'=>'#991B1B','dot'=>'#EF4444'],
                        default    => ['bg'=>'#F3F4F6','color'=>'#6B7280','dot'=>'#9CA3AF'],
                    };
                    $items    = $act->itemRequests;
                    $rowCount = max($items->count(), 1);
                    $rowNum   = $loop->iteration;
                @endphp

                @forelse($items as $idx => $item)
                <tr data-activity="{{ $act->id }}">
                    @if($idx === 0)
                    <td rowspan="{{ $rowCount }}" style="color:#94a3b8;font-size:12px">{{ $rowNum }}</td>
                    <td rowspan="{{ $rowCount }}" style="font-weight:600;max-width:200px">
                        {{ $act->name }}
                        @if($act->description)
                        <div style="font-weight:400;font-size:11.5px;color:#64748B;margin-top:2px">{{ $act->description }}</div>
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
                    <td rowspan="{{ $rowCount }}">
                        <span class="ad-badge" style="background:{{ $adBadge['bg'] }};color:{{ $adBadge['color'] }}">
                            <span class="dot" style="background:{{ $adBadge['dot'] }}"></span>{{ $act->status_label }}
                        </span>
                    </td>
                    <td rowspan="{{ $rowCount }}" style="max-width:220px">
                        @if($act->isRejected() && $act->review_remarks)
                            <div class="ad-remarks">{{ $act->review_remarks }}</div>
                        @elseif($act->isApproved())
                            <span style="color:#15803D;font-size:12px"><i class="fas fa-check"></i> Approved{{ $act->reviewer ? ' by '.$act->reviewer->name : '' }}</span>
                        @else
                            <span style="color:#94a3b8;font-size:12px">Awaiting review</span>
                        @endif
                    </td>
                    @endif
                </tr>
                @empty
                {{-- Activity proposed, no items attached yet --}}
                <tr data-activity="{{ $act->id }}">
                    <td style="color:#94a3b8;font-size:12px">{{ $rowNum }}</td>
                    <td style="font-weight:600;max-width:200px">
                        {{ $act->name }}
                        @if($act->description)
                        <div style="font-weight:400;font-size:11.5px;color:#64748B;margin-top:2px">{{ $act->description }}</div>
                        @endif
                    </td>
                    <td>{{ $act->object_of_expenditure ?? '—' }}</td>
                    <td>{{ $act->activity_type ?? '—' }}</td>
                    <td colspan="4" style="text-align:center">
                        <button type="button" class="ccis-btn ccis-btn-ghost ccis-btn-sm"
                                onclick="openRequestModalForActivity({{ $act->id }}, '{{ addslashes($act->name) }}')">
                            <i class="fas fa-plus"></i> Add items to this activity
                        </button>
                    </td>
                    <td>{{ $act->mode_of_procurement ?? '—' }}</td>
                    <td>{{ $act->pre_procurement_conference ?? '—' }}</td>
                    <td>{{ $act->procurement_start?->format('m/Y') ?? '—' }}</td>
                    <td>{{ $act->procurement_end?->format('m/Y') ?? '—' }}</td>
                    <td>{{ $act->expected_delivery?->format('m/Y') ?? '—' }}</td>
                    <td>{{ $act->source_of_funds ?? '—' }}</td>
                    <td style="font-weight:700">₱0.00</td>
                    <td style="color:#94a3b8;font-size:12px;text-align:center">—</td>
                    <td style="font-size:12px">—</td>
                    <td>
                        <span class="ad-badge" style="background:{{ $adBadge['bg'] }};color:{{ $adBadge['color'] }}">
                            <span class="dot" style="background:{{ $adBadge['dot'] }}"></span>{{ $act->status_label }}
                        </span>
                    </td>
                    <td style="max-width:220px">
                        @if($act->isRejected() && $act->review_remarks)
                            <div class="ad-remarks">{{ $act->review_remarks }}</div>
                        @elseif($act->isApproved())
                            <span style="color:#15803D;font-size:12px"><i class="fas fa-check"></i> Approved{{ $act->reviewer ? ' by '.$act->reviewer->name : '' }}</span>
                        @else
                            <span style="color:#94a3b8;font-size:12px">Awaiting review</span>
                        @endif
                    </td>
                </tr>
                @endforelse
                @empty
                <tr>
                    <td colspan="19" class="ccis-empty-row">
                        <i class="fas fa-clipboard-list" style="font-size:24px;opacity:0.3;display:block;margin-bottom:8px"></i>
                        No activity designs yet — click "New Activity Design" above to create one.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Requests Table --}}
<div class="ccis-card">
    <div class="ccis-card-header">
        <div class="ccis-card-title">
            <i class="fas fa-inbox"></i> Purchase Requests
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <div class="ccis-search">
                <i class="fas fa-magnifying-glass"></i>
                <input type="text" id="reqSearch" autocomplete="off" placeholder="Search requests...">
            </div>
            <button class="ccis-btn ccis-btn-primary"
                    onclick="openBlankRequestModal()">
                <i class="fas fa-plus"></i> New Purchase Request
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="ccis-alert-success"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="ccis-alert-error"><i class="fas fa-circle-exclamation"></i> {{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="ccis-alert-error"><i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}</div>
    @endif

    <div class="ccis-table-wrapper">
        <table class="ccis-table" id="reqTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Item</th>
                    <th>Activity</th>
                    <th>Qty Requested</th>
                    <th>Qty Approved</th>
                    <th>Needed By</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $req)
                @php
                    $statusLabel = match($req->status) {
                        'pending', 'reviewing',
                        'sent_to_admin',
                        'admin_approved',
                        'admin_partial',
                        'admin_disapproved' => 'Pending',
                        'partial_offered'   => 'Partial Offered',
                        'partial_agreed'    => 'Partial Agreed',
                        'approved'          => 'Approved',
                        'disapproved',
                        'cancelled'         => 'Disapproved',
                        default             => ucfirst(str_replace('_', ' ', $req->status)),
                    };
                    $statusClass = match($req->status) {
                        'approved'                          => 'approved',
                        'partial_offered', 'partial_agreed' => 'partial_offered',
                        'disapproved', 'cancelled'          => 'disapproved',
                        default                              => 'pending',
                    };
                    $visibleMsgCount = $req->messages->whereIn('sender_role', ['ccis', 'admin'])->count();
                @endphp
                <tr data-req-row="{{ $req->id }}">
                    <td style="color:#94a3b8;font-size:12px">{{ $loop->iteration }}</td>
                    <td style="font-weight:600">{{ $req->item_description }}</td>
                    <td>{{ $req->activity->name ?? '—' }}</td>
                    <td>{{ $req->quantity_requested }} {{ $req->unit }}</td>
                    <td>
                        @if($req->quantity_approved)
                            <strong style="color:#16A34A">{{ $req->quantity_approved }} {{ $req->unit }}</strong>
                        @else
                            <span style="color:#94a3b8">—</span>
                        @endif
                    </td>
                    <td>{{ $req->needed_date?->format('M d, Y') ?? '—' }}</td>
                    <td>
                        <span class="ccis-status {{ $statusClass }}" data-req-status="{{ $req->id }}">
                            {{ $statusLabel }}
                        </span>
                    </td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap">
                            <button class="ccis-btn ccis-btn-ghost ccis-btn-sm" onclick="openThread({{ $req->id }})">
                                <i class="fas fa-message"></i> Chat
                                @if($visibleMsgCount > 0)
                                <span style="background:#EF4444;color:#fff;padding:1px 5px;border-radius:10px;font-size:10px">
                                    {{ $visibleMsgCount }}
                                </span>
                                @endif
                            </button>

                            @if($req->status === 'partial_offered')
                            <form method="POST" action="{{ route('ccis.requests.agree', $req->id) }}"
                                  data-req-agree="{{ $req->id }}">
                                @csrf
                                <button type="submit" class="ccis-btn ccis-btn-primary ccis-btn-sm">
                                    <i class="fas fa-check"></i> Agree
                                </button>
                            </form>
                            <button class="ccis-btn ccis-btn-danger ccis-btn-sm"
                                    data-req-disagree="{{ $req->id }}"
                                    onclick="openDisagreeModal({{ $req->id }}, '{{ addslashes($req->item_description) }}', {{ $req->quantity_approved }}, '{{ $req->unit }}')">
                                <i class="fas fa-xmark"></i> Decline
                            </button>
                            @else
                            <form method="POST" action="{{ route('ccis.requests.agree', $req->id) }}"
                                  data-req-agree="{{ $req->id }}" style="display:none">
                                @csrf
                                <button type="submit" class="ccis-btn ccis-btn-primary ccis-btn-sm">
                                    <i class="fas fa-check"></i> Agree
                                </button>
                            </form>
                            <button class="ccis-btn ccis-btn-danger ccis-btn-sm"
                                    data-req-disagree="{{ $req->id }}" style="display:none"
                                    onclick="openDisagreeModal({{ $req->id }}, '{{ addslashes($req->item_description) }}', {{ $req->quantity_approved ?? 0 }}, '{{ $req->unit }}')">
                                <i class="fas fa-xmark"></i> Decline
                            </button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="ccis-empty-row">
                        <i class="fas fa-inbox" style="font-size:24px;opacity:0.3;display:block;margin-bottom:8px"></i>
                        No requests yet.
                        <button class="ccis-btn ccis-btn-primary ccis-btn-sm" style="margin-left:10px"
                                onclick="openBlankRequestModal()">
                            <i class="fas fa-plus"></i> Submit your first request
                        </button>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($requests->hasPages())
    <div class="ccis-pagination">{{ $requests->links() }}</div>
    @endif
</div>

        </div>
    </main>
</div>

{{-- ══ PURCHASE REQUEST MODAL — items only. Activity Designs are ═══
     proposed separately via the "New Activity Design" button/modal
     above — this form just picks from ones that already exist. ══ --}}
<div class="ccis-modal" id="newRequestModal" style="display:none">
    <div class="ccis-modal-card">
        <div class="ccis-modal-header">
            <span><i class="fas fa-inbox"></i> Submit Purchase Request</span>
            <button class="ccis-modal-close"
                    onclick="document.getElementById('newRequestModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('ccis.requests.store') }}" id="newRequestForm"
              onsubmit="return prepNewRequestSubmit()">
            @csrf
            <div class="ccis-modal-body">

                {{-- Activity Design is picked implicitly — either this is a
                     standalone request, or it was opened via "Add items to
                     this activity" on a specific Activity Designs row. --}}
                <input type="hidden" name="activity_id" id="reqActivitySelect" value="{{ old('activity_id') }}">
                <div id="reqActivityBadge" style="display:{{ old('activity_id') ? 'block' : 'none' }};background:#EAF3E4;border:1px solid #A9D18E;border-radius:8px;padding:8px 12px;margin-bottom:10px;font-size:12.5px;color:#1E3A0F">
                    <i class="fas fa-clipboard-list"></i> Requesting items for:
                    <strong id="reqActivityBadgeName">{{ old('activity_id') ? optional($activities->firstWhere('id', (int) old('activity_id')))->name : '' }}</strong>
                </div>

                <div id="activityCategoryHint" style="display:none;background:#FFF7ED;border:1px solid #FED7AA;border-radius:8px;padding:8px 12px;margin-bottom:4px;font-size:12px;color:#C2410C">
                    <i class="fas fa-circle-info"></i> Activity Design requests can only include
                    <strong>Food, Tokens, Tarpaulins, or Venue/Accommodation</strong> items.
                </div>

                <div class="ccis-divider" style="margin:14px 0"></div>

                <label for="itemSearchInput" style="font-size:12.5px;font-weight:600;color:var(--ccis-muted);display:block;margin-bottom:8px">
                    Items <span class="ccis-req">*</span>
                </label>

                <div class="ccis-form-group item-search-wrap" style="margin-bottom:10px">
                    <input type="text" id="itemSearchInput" autocomplete="off"
                           placeholder="Type an item name to search, then click it to add...">
                    <div class="item-search-dropdown" id="itemSearchResults" style="display:none"></div>
                </div>

                <div id="selectedItemsList">
                    <div class="selected-items-empty" id="selectedItemsEmpty">No items added yet — search above.</div>
                </div>

                @php
                    $ccisItemCatalog = $items->map(fn($i) => [
                        'id' => $i->id, 'name' => $i->name, 'category' => $i->category, 'unit' => $i->unit,
                    ]);
                @endphp
                <script>
                    window.CCIS_ITEM_CATALOG = @json($ccisItemCatalog);
                </script>

                <div class="ccis-form-group">
                    <label for="reqPurpose">Purpose / Justification <span class="ccis-req">*</span></label>
                    <textarea name="purpose" id="reqPurpose" rows="2" required autocomplete="off"
                              placeholder="Why do you need this item?">{{ old('purpose') }}</textarea>
                </div>

                <div class="ccis-form-row">
                    <div class="ccis-form-group">
                        <label for="reqNeededDate">Needed By</label>
                        <input type="date" name="needed_date" id="reqNeededDate" autocomplete="off" value="{{ old('needed_date') }}">
                    </div>
                    <div class="ccis-form-group">
                        <label for="reqRemarks">Remarks</label>
                        <input type="text" name="remarks" id="reqRemarks" autocomplete="off" value="{{ old('remarks') }}">
                    </div>
                </div>

            </div>
            <div class="ccis-modal-footer">
                <button type="button" class="ccis-btn ccis-btn-ghost"
                        onclick="document.getElementById('newRequestModal').style.display='none'">Cancel</button>
                <button type="submit" class="ccis-btn ccis-btn-primary">
                    <i class="fas fa-paper-plane"></i> Submit Purchase Request
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ NEW ACTIVITY DESIGN MODAL — proposes an activity on its own,
     with no items attached yet. Items get requested against it
     afterward from the Purchase Request modal above. ══ --}}
<div class="ccis-modal" id="newActivityModal" style="display:none">
    <div class="ccis-modal-card">
        <div class="ccis-modal-header">
            <span><i class="fas fa-clipboard-list"></i> New Activity Design</span>
            <button class="ccis-modal-close" onclick="closeNewActivityModal()">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('ccis.activities.store') }}" id="newActivityForm">
            @csrf
            <div class="ccis-modal-body">
                <div style="background:#EAF3E4;border:1px solid #A9D18E;border-radius:10px;padding:12px 14px;margin-bottom:14px;font-size:12px;color:#1E3A0F">
                    <i class="fas fa-circle-info"></i> This proposes the activity itself for Supply Office review.
                    Once approved (or even while pending), you can submit Purchase Request items against it from the
                    "Submit Purchase Request" form.
                </div>

                <div class="ccis-form-row">
                    <div class="ccis-form-group">
                        <label for="actName">Activity Name <span class="ccis-req">*</span></label>
                        <input type="text" name="name" id="actName" autocomplete="off" required
                               placeholder="e.g. PasUpAl 2026, CCIS Day" value="{{ old('name') }}">
                    </div>
                    <div class="ccis-form-group">
                        <label for="actType">Type of Activity</label>
                        <input type="text" name="activity_type" id="actType" autocomplete="off"
                               placeholder="e.g. Institutional Celebration" value="{{ old('activity_type') }}">
                    </div>
                </div>

                <div class="ccis-form-group">
                    <label for="actDate">Activity Date</label>
                    <input type="date" name="activity_date" id="actDate" autocomplete="off" value="{{ old('activity_date') }}">
                </div>

                <div class="ccis-form-group">
                    <label for="actDescription">What is this activity for? <span class="ccis-req">*</span></label>
                    <textarea name="description" id="actDescription" rows="3" autocomplete="off" required
                              placeholder="Describe the purpose of this activity — the Supply Office will review this before approving.">{{ old('description') }}</textarea>
                </div>

                <div class="ccis-divider" style="margin:14px 0"></div>
                <p style="font-size:11.5px;font-weight:700;color:#375623;text-transform:uppercase;letter-spacing:0.4px;margin-bottom:10px">
                    <i class="fas fa-file-invoice-dollar"></i> Procurement Details (PPMP)
                </p>

                <div class="ccis-form-row">
                    <div class="ccis-form-group">
                        <label for="actObjectOfExpenditure">Object of Expenditure</label>
                        <input type="text" name="object_of_expenditure" id="actObjectOfExpenditure" autocomplete="off"
                               placeholder="e.g. Food Expense" value="{{ old('object_of_expenditure') }}">
                    </div>
                    <div class="ccis-form-group">
                        <label for="actModeOfProcurement">Recommended Mode of Procurement</label>
                        <input type="text" name="mode_of_procurement" id="actModeOfProcurement" autocomplete="off"
                               placeholder="e.g. Small Value Procurement (SVP)" value="{{ old('mode_of_procurement') }}">
                    </div>
                </div>

                <div class="ccis-form-row">
                    <div class="ccis-form-group">
                        <label for="actPreProcConference">Pre-Procurement Conference</label>
                        <select name="pre_procurement_conference" id="actPreProcConference">
                            <option value="" {{ old('pre_procurement_conference') === null ? 'selected' : '' }}>—</option>
                            <option value="Yes" {{ old('pre_procurement_conference') === 'Yes' ? 'selected' : '' }}>Yes</option>
                            <option value="No" {{ old('pre_procurement_conference') === 'No' ? 'selected' : '' }}>No</option>
                        </select>
                    </div>
                    <div class="ccis-form-group">
                        <label for="actSourceOfFunds">Source of Funds</label>
                        <input type="text" name="source_of_funds" id="actSourceOfFunds" autocomplete="off"
                               placeholder="e.g. TFCF" value="{{ old('source_of_funds') }}">
                    </div>
                </div>

                <div class="ccis-form-row">
                    <div class="ccis-form-group">
                        <label for="actProcurementStart">Start of Procurement Activity</label>
                        <input type="date" name="procurement_start" id="actProcurementStart" autocomplete="off" value="{{ old('procurement_start') }}">
                    </div>
                    <div class="ccis-form-group">
                        <label for="actProcurementEnd">End of Procurement Activity</label>
                        <input type="date" name="procurement_end" id="actProcurementEnd" autocomplete="off" value="{{ old('procurement_end') }}">
                    </div>
                </div>

                <div class="ccis-form-row">
                    <div class="ccis-form-group">
                        <label for="actExpectedDelivery">Expected Delivery / Implementation Period</label>
                        <input type="date" name="expected_delivery" id="actExpectedDelivery" autocomplete="off" value="{{ old('expected_delivery') }}">
                    </div>
                    <div class="ccis-form-group">
                        <label for="actBudgetCode">Budget Code</label>
                        <input type="text" name="budget_code" id="actBudgetCode" autocomplete="off"
                               placeholder="e.g. 05" value="{{ old('budget_code') }}">
                    </div>
                </div>

                <p style="font-size:11px;color:#94a3b8;margin-top:2px">
                    These procurement details are optional here — the Supply Office can also fill in or adjust them during review.
                </p>
            </div>
            <div class="ccis-modal-footer">
                <button type="button" class="ccis-btn ccis-btn-ghost" onclick="closeNewActivityModal()">Cancel</button>
                <button type="submit" class="ccis-btn ccis-btn-primary">
                    <i class="fas fa-paper-plane"></i> Submit Activity Design
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ DISAGREE MODAL ══════════════════════════════════ --}}
<div class="ccis-modal" id="disagreeModal" style="display:none">
    <div class="ccis-modal-card" style="max-width:440px">
        <div class="ccis-modal-header">
            <span><i class="fas fa-circle-xmark" style="color:#DC2626"></i> Decline Partial Offer</span>
            <button class="ccis-modal-close" onclick="document.getElementById('disagreeModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="disagreeForm">
            @csrf
            <div class="ccis-modal-body">
                <p id="disagreeInfo" style="font-size:13px;color:#475569;margin-bottom:12px"></p>
                <div class="ccis-form-group">
                    <label for="disagreeReason">Reason <span class="ccis-req">*</span></label>
                    <textarea name="reason" id="disagreeReason" rows="3" required autocomplete="off"
                              placeholder="Why can't you accept this offer?"></textarea>
                </div>
            </div>
            <div class="ccis-modal-footer">
                <button type="button" class="ccis-btn ccis-btn-ghost"
                        onclick="document.getElementById('disagreeModal').style.display='none'">Cancel</button>
                <button type="submit" class="ccis-btn ccis-btn-danger">
                    <i class="fas fa-xmark"></i> Decline Request
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ MESSAGE THREAD MODAL ═══════════════════════════════ --}}
<div class="ccis-modal" id="threadModal" style="display:none">
    <div class="ccis-modal-card" style="max-width:480px">
        <div class="ccis-modal-header">
            <span><i class="fas fa-message"></i> Conversation</span>
            <button class="ccis-modal-close" onclick="document.getElementById('threadModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <div class="ccis-modal-body" id="msgThread" style="max-height:340px;overflow-y:auto"></div>
        <form onsubmit="return false" style="display:flex;gap:8px;padding:14px 18px;border-top:1px solid var(--ccis-border)">
            <input type="text" id="msgInput" placeholder="Type a message..." autocomplete="off"
                   style="flex:1;padding:9px 12px;border:1.5px solid var(--ccis-border);border-radius:9px;font-size:13px;font-family:inherit">
            <button type="button" class="ccis-btn ccis-btn-primary ccis-btn-sm" onclick="sendThreadMessage()">
                <i class="fas fa-paper-plane"></i>
            </button>
        </form>
    </div>
</div>

@php
    // Kept out of @json(...) directly — a multi-line array literal inside
    // a Blade directive's parentheses can trip up the directive parser.
    $activityFormErrorFields = [
        'name', 'description', 'activity_type', 'activity_date',
        'object_of_expenditure', 'mode_of_procurement', 'pre_procurement_conference',
        'procurement_start', 'procurement_end', 'expected_delivery',
        'source_of_funds', 'budget_code',
    ];
@endphp
<script>
window.PAGE_CONFIG = {
    liveUrl: @json(route('ccis.requests.live')),
    hasValidationErrors: @json($errors->any()),
    activityFormHasErrors: @json($errors->hasAny($activityFormErrorFields)),
    activityAllowedCategories: @json(\App\Models\Activity::ALLOWED_ITEM_CATEGORIES),
};
</script>
<script src="{{ asset('js/ccis/partials/sidebar.js') }}"></script>
<script src="{{ asset('js/ccis/partials/topbar.js') }}"></script>
<script src="{{ asset('js/ccis/requests.js') }}"></script>