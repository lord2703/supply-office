{{-- CCIS — Purchase Request tab of the Procurement page (formerly the
     standalone "Purchase Requests" page). Includes Activity Designs, since
     requests can be filed against them. Page JS: js/ccis/requests.js. --}}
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
        <button class="ccis-btn ccis-btn-primary" onclick="openBlankActivityModal()">
            <i class="fas fa-plus"></i> New Activity Design
        </button>
    </div>

    <div class="ccis-table-wrapper" style="overflow-x:auto">
        <table class="ccis-table" id="activityTable">
            <thead>
                <tr>
                    <th style="width:30px">#</th>
                    <th>Activity Name</th>
                    <th>Date</th>
                    <th>Attachment</th>
                    <th>Status</th>
                    <th>Supply Office Remarks</th>
                    <th style="width:120px">Actions</th>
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
                    <td>
                        <button type="button" class="ccis-btn ccis-btn-ghost ccis-btn-sm"
                                onclick="openAttachPdfModal({{ $act->id }}, '{{ addslashes($act->name) }}')">
                            <i class="fas fa-paperclip"></i> {{ $act->attachment_path ? 'Replace' : 'Attach' }} PDF
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="ccis-empty-row">
                        <i class="fas fa-clipboard-list" style="font-size:24px;opacity:0.3;display:block;margin-bottom:8px"></i>
                        No activity designs yet — click "New Activity Design" above to create one.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ══ ATTACH/REPLACE PDF MODAL — for Activity Designs, at creation or later ══ --}}
<div class="ccis-modal" id="attachPdfModal" style="display:none">
    <div class="ccis-modal-card" style="max-width:440px">
        <div class="ccis-modal-header">
            <span><i class="fas fa-paperclip"></i> Attach PDF — <span id="attachPdfActivityName"></span></span>
            <button class="ccis-modal-close" onclick="closeAttachPdfModal()">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="attachPdfForm" enctype="multipart/form-data">
            @csrf
            <div class="ccis-modal-body">
                <div class="ccis-form-group">
                    <label for="attachPdfFile">Activity Design PDF <span class="ccis-req">*</span></label>
                    <input type="file" name="attachment" id="attachPdfFile" accept="application/pdf" required>
                    <p style="font-size:11px;color:#94a3b8;margin-top:5px">PDF only, up to 10MB.</p>
                </div>
            </div>
            <div class="ccis-modal-footer">
                <button type="button" class="ccis-btn ccis-btn-ghost" onclick="closeAttachPdfModal()">Cancel</button>
                <button type="submit" class="ccis-btn ccis-btn-primary">
                    <i class="fas fa-upload"></i> Upload
                </button>
            </div>
        </form>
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
        <table class="ccis-table pr-table" id="reqTable">
            <thead>
                <tr>
                    <th>PR No.</th>
                    <th>Item</th>
                    <th>Quantity</th>
                    <th>Status</th>
                    <th>Progress</th>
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
                    // Unread = Supply Office messages CCIS hasn't opened yet.
                    $unreadMsgCount = $req->messages->where('sender_role', 'admin')->where('is_read', false)->count();
                @endphp
                <tr data-req-row="{{ $req->id }}">
                    <td class="pr-no-cell">
                        <span class="pr-id">{{ $req->pr_no }}</span>
                        <span class="pr-sub">{{ $req->created_at->format('M d, Y') }}</span>
                    </td>
                    <td class="pr-item-cell">
                        {{ $req->item_description }}
                        @if($req->activity || $req->needed_date)
                        <span class="pr-sub">
                            {{ $req->activity->name ?? '' }}
                            @if($req->activity && $req->needed_date) · @endif
                            @if($req->needed_date) needed by {{ $req->needed_date->format('M d, Y') }} @endif
                        </span>
                        @endif
                        @if($req->legacy_stock_flow && ($latestPo = $req->purchaseOrders->sortByDesc('id')->first()))
                        <a href="{{ route('ccis.procurement.index', 'purchase-orders') }}"
                           style="display:block;font-size:11px;color:#1D4ED8;font-weight:600;margin-top:2px;text-decoration:none">
                            <i class="fas fa-file-contract"></i>
                            PO-{{ str_pad($latestPo->id, 4, '0', STR_PAD_LEFT) }} · {{ ucfirst($latestPo->status) }}
                        </a>
                        @endif
                    </td>
                    <td class="pr-qty-cell">
                        {{ $req->quantity_requested }} {{ $req->unit }}
                        @if($req->quantity_approved)
                        <span class="pr-sub pr-approved">{{ $req->quantity_approved }} approved</span>
                        @endif
                        @if(!is_null($req->unit_cost))
                        <span class="pr-sub">Est. ₱{{ number_format($req->unit_cost * $req->quantity_requested, 2) }}
                            <span style="opacity:.8">(₱{{ number_format($req->unit_cost, 2) }} / {{ $req->unit }})</span></span>
                        @endif
                    </td>
                    <td>
                        <span class="ccis-status {{ $statusClass }}" data-req-status="{{ $req->id }}">
                            {{ $statusLabel }}
                        </span>
                    </td>
                    <td>
                        @if(!$req->legacy_stock_flow)
                            {{-- PR → PO → Delivered → IAR → RIS → Received, with the next action --}}
                            @include('partials.pr-progress', ['req' => $req, 'side' => 'ccis', 'actions' => 'ccis.procurement._pr-actions'])
                            @if(in_array($req->status, ['disapproved', 'cancelled'], true))
                            <span style="color:#94a3b8;font-size:12px">Closed</span>
                            @endif
                        {{-- Legacy: handled under the old from-stock flow --}}
                        @elseif($req->isConfirmedReceived())
                            <span style="color:#15803D;font-size:12px"><i class="fas fa-circle-check"></i> Received {{ $req->confirmed_received_at->format('M d, Y') }}</span>
                        @elseif($req->isAwaitingConfirmation())
                            <form method="POST" action="{{ route('ccis.requests.confirm-received', $req->id) }}"
                  data-confirm="Confirm you received {{ $req->item_description }}? It will be added to My Inventory." data-confirm-title="Confirm Receipt" data-confirm-ok="Confirm Receipt" data-confirm-variant="success">
                                @csrf
                                <button type="submit" class="ccis-btn ccis-btn-primary ccis-btn-sm">
                                    <i class="fas fa-truck-ramp-box"></i> Confirm Receipt
                                </button>
                            </form>
                        @else
                            <span style="color:#94a3b8;font-size:12px">Not yet delivered</span>
                        @endif
                    </td>
                    <td>
                        <div class="pr-actions">
                            {{-- Legacy only: stock couldn't cover it → PO for the rest.
                                 New PRs get their Raise PO button in the Progress column. --}}
                            @if($req->legacy_stock_flow && !$req->po_generated && $req->procurementShortfall() > 0)
                            <a href="{{ route('ccis.procurement.index', 'purchase-orders') }}?from={{ $req->id }}"
                               class="ccis-btn ccis-btn-primary ccis-btn-sm"
                               title="Order the {{ $req->procurementShortfall() }} {{ $req->unit }} stock couldn't cover">
                                <i class="fas fa-file-contract"></i> Raise PO
                            </a>
                            @endif

                            <button class="ccis-btn ccis-btn-ghost ccis-btn-sm" onclick="openThread({{ $req->id }})">
                                <i class="fas fa-message"></i> Chat
                                @if($unreadMsgCount > 0)
                                <span data-unread-for="{{ $req->id }}" title="Unread messages"
                                      style="background:#EF4444;color:#fff;padding:1px 5px;border-radius:10px;font-size:10px">
                                    {{ $unreadMsgCount > 9 ? '9+' : $unreadMsgCount }}
                                </span>
                                @endif
                            </button>

                            @if($req->status === 'partial_offered')
                            <form method="POST" action="{{ route('ccis.requests.agree', $req->id) }}"
                                  data-confirm="Accept the partial quantity offered for {{ $req->item_description }}?" data-confirm-title="Agree to Partial Offer" data-confirm-ok="Agree" data-confirm-variant="success"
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
                                  data-confirm="Accept the partial quantity offered for {{ $req->item_description }}?" data-confirm-title="Agree to Partial Offer" data-confirm-ok="Agree" data-confirm-variant="success"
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
                    <td colspan="6" class="ccis-empty-row">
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

                <div class="ccis-form-group">
                    <label for="reqActivitySelect">Activity Design <span style="color:#94a3b8;font-weight:400">(optional)</span></label>
                    <select name="activity_id" id="reqActivitySelect" onchange="refreshActivityCategoryHint()">
                        <option value="">— No activity (standalone request) —</option>
                        @foreach($activities as $activity)
                        <option value="{{ $activity->id }}" {{ old('activity_id') == $activity->id ? 'selected' : '' }}>
                            {{ $activity->name }}
                            @if($activity->isPending()) (pending review) @endif
                        </option>
                        @endforeach
                    </select>
                    @if($activities->isEmpty())
                    <p style="font-size:11.5px;color:#94a3b8;margin-top:5px">
                        No Activity Designs yet — use the "New Activity Design" button above to upload one first.
                    </p>
                    @endif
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
                           oninput="handleItemSearchInput('req', this.value)"
                           onfocus="handleItemSearchInput('req', this.value)"
                           placeholder="Click to browse items, or type to search...">
                    <div class="item-search-dropdown" id="itemSearchResults" style="display:none"></div>
                </div>

                <div id="selectedItemsList">
                    <div class="selected-items-empty" id="selectedItemsEmpty">No items added yet — search above.</div>
                </div>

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

{{-- ══ NEW ACTIVITY DESIGN MODAL — the activity itself plus, optionally,
     its items — all in one place, one submission. ══ --}}
<div class="ccis-modal" id="newActivityModal" style="display:none">
    <div class="ccis-modal-card">
        <div class="ccis-modal-header">
            <span><i class="fas fa-clipboard-list"></i> New Activity Design</span>
            <button class="ccis-modal-close" onclick="closeNewActivityModal()">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('ccis.activities.store') }}" id="newActivityForm"
              enctype="multipart/form-data">
            @csrf
            <div class="ccis-modal-body">
                <div style="background:#EAF3E4;border:1px solid #A9D18E;border-radius:10px;padding:12px 14px;margin-bottom:14px;font-size:12px;color:#1E3A0F">
                    <i class="fas fa-circle-info"></i> If you have your department's Activity Design document (PDF), attach
                    it now — you can also add it later. Once approved, you can submit Purchase Request items against it.
                </div>

                <div class="ccis-form-group">
                    <label for="actName">Activity Name <span class="ccis-req">*</span></label>
                    <input type="text" name="name" id="actName" autocomplete="off" required
                           placeholder="e.g. PasUpAl 2026, CCIS Day" value="{{ old('name') }}">
                </div>

                <div class="ccis-form-group">
                    <label for="actDate">Activity Date</label>
                    <input type="date" name="activity_date" id="actDate" autocomplete="off" value="{{ old('activity_date') }}">
                </div>

                <div class="ccis-form-group">
                    <label for="actAttachment">Activity Design PDF <span style="color:#94a3b8;font-weight:400">(optional — add now or later)</span></label>
                    <input type="file" name="attachment" id="actAttachment" accept="application/pdf">
                    <p style="font-size:11px;color:#94a3b8;margin-top:5px">PDF only, up to 10MB.</p>
                </div>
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
            <button type="button" class="ccis-btn ccis-btn-primary ccis-btn-sm" onclick="sendMessage()">
                <i class="fas fa-paper-plane"></i>
            </button>
        </form>
    </div>
</div>

@php
    $ccisItemCatalog = $items->map(fn($i) => [
        'id' => $i->id, 'name' => $i->name, 'category' => $i->category, 'unit' => $i->unit,
        'quantity' => $i->quantity, 'unit_price' => $i->unit_price,
    ]);
@endphp
<script>
    window.CCIS_ITEM_CATALOG = @json($ccisItemCatalog);
</script>
