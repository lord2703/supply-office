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
     ACTIVITY DESIGNS — proposal table + propose button
════════════════════════════════════════════════════════ --}}
<div class="ccis-card" style="margin-bottom:20px">
    <div class="ccis-card-header">
        <div class="ccis-card-title">
            <i class="fas fa-clipboard-list"></i> Activity Designs
        </div>
        <button class="ccis-btn ccis-btn-primary" style="background:#F97316" onclick="openProposeActivityModal()">
            <i class="fas fa-plus"></i> Propose Activity Design
        </button>
    </div>

    <div class="ccis-table-wrapper">
        <table class="ccis-table" id="activityTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Activity Name</th>
                    <th>Type</th>
                    <th>Date</th>
                    <th>Purpose / Description</th>
                    <th style="text-align:center">Linked Requests</th>
                    <th>Status</th>
                    <th>Supply Office Remarks</th>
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
                @endphp
                <tr>
                    <td style="color:#94a3b8;font-size:12px">{{ $loop->iteration }}</td>
                    <td style="font-weight:600">{{ $act->name }}</td>
                    <td>{{ $act->activity_type ?? '—' }}</td>
                    <td>{{ $act->activity_date?->format('M d, Y') ?? '—' }}</td>
                    <td style="max-width:280px">{{ $act->description ?: '—' }}</td>
                    <td style="text-align:center">{{ $act->item_requests_count }}</td>
                    <td>
                        <span class="ad-badge" style="background:{{ $adBadge['bg'] }};color:{{ $adBadge['color'] }}">
                            <span class="dot" style="background:{{ $adBadge['dot'] }}"></span>{{ $act->status_label }}
                        </span>
                    </td>
                    <td style="max-width:260px">
                        @if($act->isRejected() && $act->review_remarks)
                            <div class="ad-remarks">{{ $act->review_remarks }}</div>
                        @elseif($act->isApproved())
                            <span style="color:#15803D;font-size:12px"><i class="fas fa-check"></i> Approved{{ $act->reviewer ? ' by '.$act->reviewer->name : '' }}</span>
                        @else
                            <span style="color:#94a3b8;font-size:12px">Awaiting review</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="ccis-empty-row">
                        <i class="fas fa-clipboard-list" style="font-size:24px;opacity:0.3;display:block;margin-bottom:8px"></i>
                        No activity designs yet — propose your first one.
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
            <i class="fas fa-inbox"></i> Item Requests
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <div class="ccis-search">
                <i class="fas fa-magnifying-glass"></i>
                <input type="text" id="reqSearch" autocomplete="off" placeholder="Search requests...">
            </div>
            <button class="ccis-btn ccis-btn-primary"
                    onclick="openNewRequestModal()">
                <i class="fas fa-plus"></i> New Request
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
                    // Map internal statuses to CCIS-friendly labels
                    // CCIS must never see admin-internal steps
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

                            {{-- Agree / Decline only when partial is offered --}}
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
                            {{-- Hidden — shown by JS when status changes to partial_offered --}}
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
                                onclick="openNewRequestModal()">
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

{{-- ══ PROPOSE ACTIVITY DESIGN MODAL ═══════════════════ --}}
<div class="ccis-modal" id="proposeActivityModal" style="display:none">
    <div class="ccis-modal-card">
        <div class="ccis-modal-header">
            <span><i class="fas fa-clipboard-list"></i> Propose Activity Design</span>
            <button class="ccis-modal-close" onclick="closeProposeActivityModal()">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('ccis.activities.store') }}">
            @csrf
            <div class="ccis-modal-body">
                <div class="ccis-form-group">
                    <label for="proposeActivityName">Activity Name <span class="ccis-req">*</span></label>
                    <input type="text" name="name" id="proposeActivityName" required maxlength="255"
                           autocomplete="off" placeholder="e.g. PasUpAl 2026">
                </div>
                <div class="ccis-form-row">
                    <div class="ccis-form-group">
                        <label for="proposeActivityType">Activity Type</label>
                        <input type="text" name="activity_type" id="proposeActivityType" maxlength="255"
                               autocomplete="off" placeholder="e.g. Sports & Cultural Meet">
                    </div>
                    <div class="ccis-form-group">
                        <label for="proposeActivityDate">Activity Date</label>
                        <input type="date" name="activity_date" id="proposeActivityDate" autocomplete="off">
                    </div>
                </div>
                <div class="ccis-form-group">
                    <label for="proposeActivityDescription">What is this activity for? <span class="ccis-req">*</span></label>
                    <textarea name="description" id="proposeActivityDescription" required maxlength="1000" rows="4"
                              placeholder="Describe the purpose of this activity — the Supply Office will review this before approving."></textarea>
                </div>
            </div>
            <div class="ccis-modal-footer">
                <button type="button" class="ccis-btn ccis-btn-ghost" onclick="closeProposeActivityModal()">Cancel</button>
                <button type="submit" class="ccis-btn ccis-btn-primary" style="background:#F97316">
                    <i class="fas fa-paper-plane"></i> Submit for Review
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ NEW REQUEST MODAL ═══════════════════════════════ --}}
<div class="ccis-modal" id="newRequestModal" style="display:none">
    <div class="ccis-modal-card">
        <div class="ccis-modal-header">
            <span><i class="fas fa-inbox"></i> Submit Item Request</span>
            <button class="ccis-modal-close"
                    onclick="document.getElementById('newRequestModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('ccis.requests.store') }}" id="newRequestForm"
              onsubmit="return prepNewRequestSubmit()">
            @csrf
            <div class="ccis-modal-body">

                <div class="ccis-form-group">
                    <label for="reqActivitySelect">Activity Design <span style="color:#94a3b8;font-weight:400">(optional)</span></label>
                    <select name="activity_id" id="reqActivitySelect" onchange="toggleNewActivityFields(this)">
                        <option value="">— No activity (standalone request) —</option>
                        @foreach($activities as $activity)
                        <option value="{{ $activity->id }}" {{ old('activity_id') == $activity->id ? 'selected' : '' }}>
                            {{ $activity->name }}{{ $activity->activity_type ? ' — '.$activity->activity_type : '' }}
                            @if($activity->isPending()) (pending review) @endif
                        </option>
                        @endforeach
                        <option value="__new__" {{ old('new_activity_name') ? 'selected' : '' }}>+ Create a new Activity Design...</option>
                    </select>
                </div>

                <div id="newActivityFields" style="display:none">
                    <div class="ccis-form-row">
                        <div class="ccis-form-group">
                            <label for="newActivityName">Activity Name <span class="ccis-req">*</span></label>
                            <input type="text" name="new_activity_name" id="newActivityName" autocomplete="off"
                                   placeholder="e.g. PasUpAl 2026, CCIS Day" value="{{ old('new_activity_name') }}">
                        </div>
                        <div class="ccis-form-group">
                            <label for="newActivityType">Type of Activity</label>
                            <input type="text" name="new_activity_type" id="newActivityType" autocomplete="off"
                                   placeholder="e.g. Institutional Celebration" value="{{ old('new_activity_type') }}">
                        </div>
                    </div>
                    <div class="ccis-form-group">
                        <label for="newActivityDate">Activity Date</label>
                        <input type="date" name="new_activity_date" id="newActivityDate" autocomplete="off"
                               value="{{ old('new_activity_date') }}">
                    </div>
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
                    <i class="fas fa-paper-plane"></i> Submit Request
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

<script src="{{ asset('js/ccis/partials/sidebar.js') }}"></script>
<script src="{{ asset('js/ccis/partials/topbar.js') }}"></script>
<script src="{{ asset('js/ccis/requests.js') }}"></script>
<script src="{{ asset('js/ccis/activity-designs.js') }}"></script>
</body>
</html>