{{-- Purchase Request tab of the Procurement page. --}}
{{-- Stat Cards --}}
<div class="stat-grid" style="margin-bottom:20px">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-inbox"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total PRs</span>
            <span class="stat-value" data-stat="total">{{ $total }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-inbox"></i></div>
    </div>
    <div class="stat-card stat-amber">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <span class="stat-label">Pending</span>
            <span class="stat-value" data-stat="pending">{{ $pending }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-circle-check"></i></div>
        <div class="stat-info">
            <span class="stat-label">Approved</span>
            <span class="stat-value" data-stat="approved">{{ $approved }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-circle-check"></i></div>
    </div>
    <div class="stat-card stat-red">
        <div class="stat-icon"><i class="fas fa-circle-xmark"></i></div>
        <div class="stat-info">
            <span class="stat-label">Closed</span>
            <span class="stat-value" data-stat="closed">{{ $closed }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-circle-xmark"></i></div>
    </div>
</div>

{{-- Requests Table --}}
<div class="section-card">
    <div class="section-header">
        <div class="section-title-row">
            <i class="fas fa-inbox"></i>
            <h3>Purchase Requests from CCIS</h3>
        </div>
        <div style="display:flex;gap:10px;align-items:center">
            <select id="statusFilter" aria-label="Filter by status" class="filter-select">
                <option value="">All Status</option>
                <option value="pending">Pending</option>
                <option value="partial_offered">Partial Offered</option>
                <option value="approved">Approved</option>
                <option value="disapproved">Disapproved</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <div class="search-box">
                <i class="fas fa-magnifying-glass"></i>
                <input type="text" id="searchInput" autocomplete="off" placeholder="Search PR no., item, requester...">
            </div>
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

    <div class="table-wrapper">
        <table class="data-table pr-table" id="reqTable">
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
                    $statusMap = [
                        'pending'         => ['bg'=>'#FEF3C7','color'=>'#B45309','dot'=>'#F59E0B','label'=>'Pending'],
                        'partial_offered' => ['bg'=>'#FFF7ED','color'=>'#C2410C','dot'=>'#F97316','label'=>'Partial Offered'],
                        'approved'        => ['bg'=>'#DCFCE7','color'=>'#15803D','dot'=>'#22C55E','label'=>'Approved'],
                        'disapproved'     => ['bg'=>'#FEE2E2','color'=>'#991B1B','dot'=>'#EF4444','label'=>'Disapproved'],
                        'cancelled'       => ['bg'=>'#F3F4F6','color'=>'#6B7280','dot'=>'#9CA3AF','label'=>'Cancelled'],
                    ];
                    $sc = $statusMap[$req->status] ?? ['bg'=>'#F3F4F6','color'=>'#6B7280','dot'=>'#9CA3AF','label'=>ucfirst($req->status)];
                @endphp
                <tr data-status="{{ $req->status }}">
                    <td class="pr-no-cell">
                        <span class="pr-id">{{ $req->pr_no }}</span>
                        <span class="pr-sub">{{ $req->created_at->format('M d, Y') }}</span>
                    </td>
                    <td class="item-name-cell">
                        {{ $req->item_description }}
                        <span class="pr-sub">
                            {{ $req->requester->name ?? '—' }}
                            @if($req->needed_date) · needed by {{ $req->needed_date->format('M d, Y') }} @endif
                        </span>
                        @if($req->purpose)
                        <span class="pr-note" title="{{ $req->purpose }}"><strong>Justification:</strong> {{ $req->purpose }}</span>
                        @endif
                        @if($req->remarks)
                        <span class="pr-note" title="{{ $req->remarks }}"><strong>Remarks:</strong> {{ $req->remarks }}</span>
                        @endif
                        @if($req->legacy_stock_flow && ($latestPo = $req->purchaseOrders->sortByDesc('id')->first()))
                        <div style="font-size:11px;color:#1D4ED8;font-weight:600;margin-top:2px">
                            <i class="fas fa-file-contract"></i>
                            {{ $latestPo->po_no }} · {{ ucfirst($latestPo->status) }}
                        </div>
                        @endif
                    </td>
                    <td class="pr-qty-cell">
                        {{ $req->quantity_requested }} {{ $req->unit }}
                        @if($req->quantity_approved)
                        <span class="pr-sub pr-approved">{{ $req->quantity_approved }} approved</span>
                        @endif
                        @if(!is_null($req->unit_cost))
                        <span class="pr-sub">Est. ₱{{ number_format($req->unit_cost * $req->quantity_requested, 2) }}
                            <span>(₱{{ number_format($req->unit_cost, 2) }} / {{ $req->unit }})</span></span>
                        @endif
                    </td>
                    <td>
                        <span class="status-pill" style="background:{{ $sc['bg'] }};color:{{ $sc['color'] }}">
                            <span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:{{ $sc['dot'] }};margin-right:5px"></span>{{ $sc['label'] }}
                        </span>
                    </td>
                    <td>
                        @if(!$req->legacy_stock_flow)
                            {{-- PR → PO → Delivered → IAR → RIS → Received --}}
                            @include('partials.pr-progress', ['req' => $req, 'side' => 'admin', 'actions' => 'admin.procurement._pr-actions'])
                            @if(in_array($req->status, ['disapproved', 'cancelled'], true))
                            <span style="color:#64748b;font-size:12px">Closed</span>
                            @endif
                        {{-- Requests on the old stock flow --}}
                        @elseif($req->isConfirmedReceived())
                            <span style="color:#15803D;font-size:12px"><i class="fas fa-circle-check"></i> Confirmed {{ $req->confirmed_received_at->format('M d, Y') }}</span>
                        @elseif($req->isAwaitingConfirmation())
                            <span style="color:#C2410C;font-size:12px"><i class="fas fa-truck"></i> Awaiting CCIS confirmation</span>
                        @elseif(in_array($req->status, ['approved', 'partial_agreed'], true))
                            <form method="POST" action="{{ route('admin.ccis-requests.mark-delivered', $req->id) }}"
                  data-confirm="Mark {{ $req->pr_no }} as delivered? CCIS will be asked to confirm receipt." data-confirm-title="Mark as Delivered" data-confirm-ok="Mark Delivered" data-confirm-variant="primary">
                                @csrf
                                <button type="submit" class="btn-action" style="background:#2563EB;color:#fff">
                                    <i class="fas fa-truck-ramp-box"></i> Mark Delivered
                                </button>
                            </form>
                        @else
                            <span style="color:#64748b;font-size:12px">—</span>
                        @endif
                    </td>
                    <td>
                        <div class="pr-actions">
                            @if($req->status === 'pending')
                                {{-- Approve (sets the estimated unit cost) --}}
                                <button type="button" class="btn-action btn-approve-act"
                                        onclick="openPrApprove(this)"
                                        data-url="{{ route('admin.ccis-requests.approve', $req->id) }}"
                                        data-no="{{ $req->pr_no }}" data-item="{{ $req->item_description }}"
                                        data-qty="{{ $req->quantity_requested }}" data-unit="{{ $req->unit }}"
                                        data-cost="{{ $req->unit_cost ?? $req->inventoryItem?->unit_price }}"
                                        data-requester="{{ $req->requester->name ?? '' }}"
                                        data-purpose="{{ $req->purpose }}" data-remarks="{{ $req->remarks }}">
                                    <i class="fas fa-check"></i> Approve
                                </button>

                                <button class="btn-action btn-disapprove-act"
                                        onclick="openDisapprove({{ $req->id }}, '{{ addslashes($req->item_description) }}')">
                                    <i class="fas fa-xmark"></i> Disapprove
                                </button>
                            @endif

                            {{-- Chat --}}
                            <button class="btn-action"
                                    style="background:#3B82F6;color:#fff;position:relative"
                                    onclick="openThread({{ $req->id }})">
                                <i class="fas fa-message"></i> Chat
                                {{-- Unread messages from CCIS --}}
                                @php $unreadMsgCount = $req->messages->where('sender_role', '!=', 'admin')->where('is_read', false)->count(); @endphp
                                @if($unreadMsgCount > 0)
                                <span data-unread-for="{{ $req->id }}" title="Unread messages"
                                      style="position:absolute;top:-6px;right:-6px;background:#EF4444;color:#fff;width:17px;height:17px;border-radius:50%;font-size:9px;font-weight:700;display:flex;align-items:center;justify-content:center;border:2px solid #fff">
                                    {{ $unreadMsgCount > 9 ? '9+' : $unreadMsgCount }}
                                </span>
                                @endif
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="empty-row">
                        <i class="fas fa-inbox"></i> No purchase requests from CCIS yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($requests->hasPages())
        <div class="pagination-wrap">{{ $requests->links() }}</div>
    @endif
</div>

{{-- Approve modal (sets the estimated unit cost) --}}
<div class="modal-overlay" id="prApproveModal" style="display:none">
    <div class="modal-card" style="max-width:440px;width:95%">
        <div class="modal-header">
            <h3><i class="fas fa-circle-check" style="color:#16A34A"></i> Approve <span id="prApproveNo">Purchase Request</span></h3>
            <button type="button" class="modal-close"
                    onclick="document.getElementById('prApproveModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="prApproveForm">
            @csrf
            <div class="modal-body">
                <p id="prApproveItem" style="font-size:13px;color:#475569;margin-bottom:12px"></p>
                <div id="prApproveWhy" style="margin-bottom:14px;padding:10px 12px;background:#FFF7ED;border:1px solid #FED7AA;border-radius:9px;font-size:13px;color:#431407;line-height:1.5">
                    <div style="font-size:11px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#9A3F14;margin-bottom:3px">
                        Justification from <span id="prApproveRequester">CCIS</span>
                    </div>
                    <div id="prApprovePurpose" style="white-space:pre-wrap;word-break:break-word"></div>
                    <div id="prApproveRemarks" style="margin-top:6px;color:#7C2D12;white-space:pre-wrap;word-break:break-word"></div>
                </div>
                <div class="form-group">
                    <label for="prApproveCost">Estimated Unit Cost (₱) <span class="req">*</span></label>
                    <input type="number" name="unit_cost" id="prApproveCost" step="0.01" min="0" required autocomplete="off"
                           oninput="updatePrApproveTotal()">
                    <small style="display:block;margin-top:4px;font-size:11.5px;color:#64748b">
                        Pre-filled from the catalog price. The actual cost is set when the PO is approved.
                    </small>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 12px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:9px;font-size:13px">
                    <span style="color:#64748b">Estimated total</span>
                    <strong id="prApproveTotal" style="font-size:15px;color:#0F172A">₱0.00</strong>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit"
                        onclick="document.getElementById('prApproveModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-action btn-approve-act" style="padding:9px 18px">
                    <i class="fas fa-check"></i> Approve
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Disapprove modal --}}
<div class="modal-overlay" id="disapproveModal" style="display:none">
    <div class="modal-card" style="max-width:440px;width:95%">
        <div class="modal-header">
            <h3><i class="fas fa-circle-xmark" style="color:#EF4444"></i> Disapprove Purchase Request</h3>
            <button type="button" class="modal-close"
                    onclick="document.getElementById('disapproveModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="disapproveForm">
            @csrf
            <div class="modal-body">
                <div id="disapproveInfo"
                     style="background:#FEE2E2;border:1px solid #FCA5A5;border-radius:9px;padding:12px 14px;margin-bottom:14px;font-size:13px;color:#991B1B;line-height:1.6">
                </div>
                <div class="form-group">
                    <label for="disapproveMessage">Reason (shown to CCIS)</label>
                    <textarea name="message" id="disapproveMessage" rows="2" autocomplete="off"
                              placeholder="e.g., Not in this year's PPMP / budget"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit"
                        onclick="document.getElementById('disapproveModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-action btn-disapprove-act" style="padding:9px 18px">
                    <i class="fas fa-xmark"></i> Disapprove
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Chat modal --}}
<div class="modal-overlay" id="threadModal" style="display:none">
    <div class="modal-card" style="max-width:520px;width:95%;display:flex;flex-direction:column;max-height:85vh">
        <div class="modal-header">
            <div style="display:flex;align-items:center;gap:10px">
                <div style="width:36px;height:36px;background:linear-gradient(135deg,#3B82F6,#1D4ED8);border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:14px">
                    <i class="fas fa-message"></i>
                </div>
                <div>
                    <h3 style="font-size:15px;font-weight:700;color:var(--text)">Request Thread</h3>
                    <p style="font-size:11.5px;color:var(--muted);margin-top:1px">Messages between CCIS &amp; Supply Office</p>
                </div>
            </div>
            <button type="button" class="modal-close"
                    onclick="document.getElementById('threadModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>

        {{-- Role legend --}}
        <div style="display:flex;gap:8px;padding:10px 20px;border-bottom:1px solid var(--border);flex-wrap:wrap">
            <span style="display:inline-flex;align-items:center;gap:5px;font-size:11px;color:#64748b">
                <span style="width:10px;height:10px;border-radius:3px;background:#FDF1EA;border:1px solid #F0C9AE;display:inline-block"></span> Supply Office
            </span>
            <span style="display:inline-flex;align-items:center;gap:5px;font-size:11px;color:#64748b">
                <span style="width:10px;height:10px;border-radius:3px;background:#EDF6F1;border:1px solid #BEDDCC;display:inline-block"></span> CCIS
            </span>
        </div>

        <div class="modal-body" style="flex:1;overflow-y:auto;padding:16px 20px">
            <div class="thread-wrap" id="msgThread">
                <div style="text-align:center;color:var(--muted);font-size:13px;padding:20px">
                    <i class="fas fa-spinner fa-spin"></i> Loading...
                </div>
            </div>
        </div>

        <div class="msg-input-row">
            <input type="text" id="msgInput" placeholder="Type a message and press Enter or click Send...">
            <button type="button" class="msg-send-btn" onclick="sendMessage()">
                <i class="fas fa-paper-plane"></i> Send
            </button>
        </div>
    </div>
</div>
