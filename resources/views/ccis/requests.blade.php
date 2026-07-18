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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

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
                        'approved'                         => 'approved',
                        'partial_offered', 'partial_agreed'=> 'partial',
                        'disapproved', 'cancelled'         => 'disapproved',
                        default                            => 'pending',
                    };
                @endphp
                <tr>
                    <td style="color:#94a3b8;font-size:12px">{{ $loop->iteration }}</td>
                    <td style="font-weight:600">{{ $req->item_description }}
                        @if($req->is_custom_item)
                        <span title="Not yet in the item catalog" style="color:#94a3b8;font-weight:400;font-size:11px">(new)</span>
                        @endif
                    </td>
                    <td>
                        @if($req->activity)
                            <span class="ccis-status" style="background:#F3E8FF;color:#7E22CE">{{ $req->activity->name }}</span>
                        @else
                            <span style="color:#94a3b8">—</span>
                        @endif
                    </td>
                    <td>{{ $req->quantity_requested }} {{ $req->unit }}</td>
                    <td>
                        @if($req->quantity_approved)
                            <strong style="color:var(--ccis-primary)">{{ $req->quantity_approved }} {{ $req->unit }}</strong>
                        @else
                            <span style="color:#94a3b8">—</span>
                        @endif
                    </td>
                    <td>{{ $req->needed_date ? $req->needed_date->format('M d, Y') : '—' }}</td>
                    <td>
                        {{-- FIX: friendly label only, no internal statuses exposed --}}
                        <span class="ccis-status {{ $statusClass }}" data-req-status="{{ $req->id }}">
                            {{ $statusLabel }}
                        </span>
                    </td>
                    <td>
                        <div style="display:flex;gap:6px;align-items:center">
                            {{-- Chat button — messages with the Supply Office --}}
                            <button class="ccis-btn ccis-btn-ghost ccis-btn-sm"
                                    onclick="openThread({{ $req->id }})" title="Messages">
                                <i class="fas fa-message"></i>
                                @php
                                    // Count all messages in the thread
                                    $visibleMsgCount = $req->messages->whereIn('sender_role', ['ccis', 'admin'])->count();
                                @endphp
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

                <label style="font-size:12.5px;font-weight:600;color:var(--ccis-muted);display:block;margin-bottom:8px">
                    Items <span class="ccis-req">*</span>
                </label>

                <div id="itemLines"></div>

                <button type="button" class="ccis-btn ccis-btn-outline ccis-btn-sm" onclick="addItemLine()" style="margin-bottom:16px">
                    <i class="fas fa-plus"></i> Add Another Item
                </button>

                {{-- Blueprint for each item line — cloned by JS, with __INDEX__ swapped
                     for the real line number. Kept out of the tab order / form
                     submission via <template> (browsers never render or submit
                     the contents of a <template> tag). --}}
                <template id="itemLineTemplate">
                    <div class="ccis-item-line" style="border:1px solid var(--ccis-border);border-radius:10px;padding:14px;margin-bottom:12px;position:relative">
                        <button type="button" class="line-remove-btn" onclick="removeItemLine(this)"
                                style="position:absolute;top:10px;right:10px;background:#FEE2E2;color:#DC2626;border:none;
                                       width:26px;height:26px;border-radius:7px;cursor:pointer;display:none">
                            <i class="fas fa-trash" style="font-size:11px"></i>
                        </button>

                        <div class="ccis-form-group">
                            <label>Item <span class="ccis-req">*</span></label>
                            <select name="items[__INDEX__][inventory_item_id]" class="line-item-select" onchange="fillItemInfo(this)">
                                <option value="">Select an item...</option>
                                @foreach($items as $item)
                                <option value="{{ $item->id }}" data-category="{{ $item->category }}" data-unit="{{ $item->unit }}">
                                    {{ $item->name }}
                                </option>
                                @endforeach
                                <option value="__custom__">+ Item not in the list...</option>
                            </select>
                        </div>

                        <div class="line-item-info" style="display:none;margin-bottom:10px">
                            <div style="background:#F0FDF4;border:1px solid #BBF7D0;border-radius:8px;padding:8px 12px;font-size:12.5px;color:#15803D">
                                <i class="fas fa-tag"></i>
                                Category: <strong class="line-item-category"></strong>
                                &nbsp;|&nbsp; Unit: <strong class="line-item-unit"></strong>
                            </div>
                        </div>

                        <div class="line-custom-fields" style="display:none">
                            <div class="ccis-form-group">
                                <label>New Item Name <span class="ccis-req">*</span></label>
                                <input type="text" name="items[__INDEX__][custom_item_name]" autocomplete="off"
                                       placeholder="e.g. Tarpaulin (6x8 ft)">
                            </div>
                            <div class="ccis-form-row">
                                <div class="ccis-form-group">
                                    <label>Unit <span class="ccis-req">*</span></label>
                                    <input type="text" name="items[__INDEX__][custom_item_unit]" autocomplete="off"
                                           placeholder="e.g. piece, pack, serve">
                                </div>
                                <div class="ccis-form-group">
                                    <label>Category</label>
                                    <input type="text" name="items[__INDEX__][custom_item_category]" autocomplete="off"
                                           placeholder="Optional">
                                </div>
                            </div>
                        </div>

                        <div class="ccis-form-group" style="margin-bottom:0">
                            <label>Quantity Needed <span class="ccis-req">*</span></label>
                            <input type="number" name="items[__INDEX__][quantity_requested]" autocomplete="off"
                                   placeholder="0" min="1">
                        </div>
                    </div>
                </template>

                <div class="ccis-form-group">
                    <label for="reqPurpose">Purpose / Justification <span class="ccis-req">*</span></label>
                    <textarea name="purpose" id="reqPurpose" rows="2" required autocomplete="off"
                              placeholder="Why do you need this item?">{{ old('purpose') }}</textarea>
                </div>

                <div class="ccis-form-row">
                    <div class="ccis-form-group">
                        <label for="reqNeededDate">Needed By (Date)</label>
                        <input type="date" name="needed_date" id="reqNeededDate" autocomplete="off"
                               value="{{ old('needed_date') }}"
                               min="{{ date('Y-m-d', strtotime('+1 day')) }}">
                    </div>
                    <div class="ccis-form-group">
                        <label for="reqRemarks">Remarks</label>
                        <input type="text" name="remarks" id="reqRemarks" autocomplete="off"
                               placeholder="Optional" value="{{ old('remarks') }}">
                    </div>
                </div>

            </div>
            <div class="ccis-modal-footer">
                <button type="button" class="ccis-btn ccis-btn-ghost"
                        onclick="document.getElementById('newRequestModal').style.display='none'">
                    Cancel
                </button>
                <button type="submit" class="ccis-btn ccis-btn-primary">
                    <i class="fas fa-paper-plane"></i> Submit Request
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ DISAGREE MODAL ═══════════════════════════════════ --}}
<div class="ccis-modal" id="disagreeModal" style="display:none">
    <div class="ccis-modal-card" style="max-width:440px">
        <div class="ccis-modal-header">
            <span><i class="fas fa-circle-xmark"></i> Decline Partial Offer</span>
            <button class="ccis-modal-close"
                    onclick="document.getElementById('disagreeModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="disagreeForm">
            @csrf
            <div class="ccis-modal-body">
                <div id="disagreeInfo"
                     style="background:#FFF7ED;border:1px solid #FED7AA;border-radius:9px;padding:12px 14px;margin-bottom:14px;font-size:13px;color:#C2410C">
                </div>
                <div class="ccis-form-group">
                    <label for="disagreeReason">Reason for declining <span class="ccis-req">*</span></label>
                    <textarea name="reason" id="disagreeReason" rows="3" required autocomplete="off"
                              placeholder="Please explain why you cannot accept the partial offer..."></textarea>
                </div>
            </div>
            <div class="ccis-modal-footer">
                <button type="button" class="ccis-btn ccis-btn-ghost"
                        onclick="document.getElementById('disagreeModal').style.display='none'">Cancel</button>
                <button type="submit" class="ccis-btn ccis-btn-danger">
                    <i class="fas fa-circle-xmark"></i> Decline Offer
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ THREAD MODAL — CCIS ↔ Supply Office ════════ --}}
<div class="ccis-modal" id="threadModal" style="display:none">
    <div class="ccis-modal-card" style="max-width:500px">
        <div class="ccis-modal-header">
            <span><i class="fas fa-message"></i> Request Thread</span>
            <button class="ccis-modal-close"
                    onclick="document.getElementById('threadModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <div class="ccis-modal-body">
            <div id="msgThread"
                 style="max-height:280px;overflow-y:auto;display:flex;flex-direction:column;gap:10px">
            </div>
        </div>
        <div style="padding:14px;border-top:1px solid var(--ccis-border);display:flex;gap:8px">
            <input type="text" id="msgInput" autocomplete="off" placeholder="Type a message..."
                   style="flex:1;min-width:0;padding:9px 14px;border:1.5px solid var(--ccis-border);border-radius:9px;font-size:13px;font-family:'Inter',sans-serif;outline:none;background:#fff">
            <button type="button" onclick="sendMessage()"
                    style="padding:9px 16px;background:var(--ccis-primary);color:#fff;border:none;border-radius:9px;font-weight:700;cursor:pointer;font-family:'Inter',sans-serif;display:inline-flex;align-items:center;gap:6px">
                <i class="fas fa-paper-plane"></i> Send
            </button>
        </div>
    </div>
</div>

        </div>
    </main>
</div>

<script>
window.PAGE_CONFIG = {
    liveUrl: '{{ route("ccis.requests.live") }}',
    hasValidationErrors: @json($errors->any())
};
</script>
<script src="{{ asset('js/ccis/requests.js') }}"></script>
</body>
</html>