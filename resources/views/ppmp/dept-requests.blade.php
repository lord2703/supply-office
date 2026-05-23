@extends('layouts.admin')
@section('title', 'Department Requests')
@section('page-title', 'Department Requests')

@push('styles')
<style>
/* ── Action button variants ──────────────────────────── */
.btn-action {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 12px;
    border: none;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    font-family: 'Inter', sans-serif;
    cursor: pointer;
    white-space: nowrap;
    transition: all 0.2s;
    text-decoration: none;
}
.btn-action:hover { opacity: 0.88; transform: translateY(-1px); }

.btn-send-admin  { background: #1D4ED8; color: #fff; }
.btn-approve-act { background: #16A34A; color: #fff; }
.btn-partial-act { background: #D97706; color: #fff; }
.btn-disapprove-act { background: #DC2626; color: #fff; }
.btn-purple-act  { background: #7C3AED; color: #fff; }

/* ── Message thread modal ────────────────────────────── */
.thread-wrap {
    display: flex;
    flex-direction: column;
    gap: 12px;
    max-height: 340px;
    overflow-y: auto;
    padding: 4px 2px 4px 0;
    scrollbar-width: thin;
}

.msg-bubble-wrap {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.msg-meta {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    color: #64748b;
}

.msg-role-tag {
    display: inline-block;
    padding: 1px 7px;
    border-radius: 10px;
    font-size: 10px;
    font-weight: 700;
}

.msg-bubble {
    max-width: 85%;
    padding: 10px 14px;
    border-radius: 12px;
    font-size: 13px;
    line-height: 1.55;
}

.msg-bubble.ppmp  { background: #FFF8DC; border: 1px solid #F5C518; border-bottom-right-radius: 3px; align-self: flex-end; }
.msg-bubble.admin { background: #EFF6FF; border: 1px solid #BFDBFE; border-bottom-left-radius: 3px; }
.msg-bubble.ccis  { background: #F0FDF4; border: 1px solid #BBF7D0; border-bottom-left-radius: 3px; }

.msg-input-row {
    display: flex;
    gap: 8px;
    padding: 14px 20px;
    border-top: 1px solid var(--border);
    background: #F8FAFC;
    border-radius: 0 0 16px 16px;
}

.msg-input-row input {
    flex: 1;
    padding: 9px 14px;
    border: 1.5px solid var(--border);
    border-radius: 9px;
    font-family: 'Inter', sans-serif;
    font-size: 13px;
    outline: none;
    background: #fff;
    transition: border-color 0.2s;
}
.msg-input-row input:focus { border-color: var(--gold); }

.msg-send-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 9px 16px;
    background: linear-gradient(135deg, var(--gold, #F5C518), var(--gold-dark, #D4A800));
    border: none;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 700;
    font-family: 'Inter', sans-serif;
    color: #000;
    cursor: pointer;
    white-space: nowrap;
    transition: opacity 0.2s;
}
.msg-send-btn:hover { opacity: 0.9; }
</style>
@endpush

@section('content')

{{-- Stat Cards --}}
<div class="stat-grid" style="margin-bottom:20px">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-inbox"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total Requests</span>
            <span class="stat-value" data-stat="total">{{ $total }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-inbox"></i></div>
    </div>
    <div class="stat-card stat-amber">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <span class="stat-label">In Progress</span>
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

{{-- Flow Guide --}}
<div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:12px;padding:14px 18px;margin-bottom:20px;font-size:13px;color:#1D4ED8;display:flex;align-items:center;gap:8px;flex-wrap:wrap">
    <i class="fas fa-info-circle"></i>
    <strong>Flow:</strong>
    CCIS submits request →
    <strong>PPMP</strong> reviews &amp; forwards to Supply Office →
    <strong>Supply Office</strong> checks stock &amp; responds →
    <strong>PPMP</strong> relays decision to CCIS
</div>

{{-- Requests Table --}}
<div class="section-card">
    <div class="section-header">
        <div class="section-title-row">
            <i class="fas fa-inbox"></i>
            <h3>Department Item Requests</h3>
        </div>
        <div style="display:flex;gap:10px;align-items:center">
            <select id="statusFilter" class="filter-select">
                <option value="">All Status</option>
                <option value="pending">Pending (PPMP)</option>
                <option value="sent_to_admin">Sent to Admin</option>
                <option value="admin_approved">Admin Approved</option>
                <option value="admin_partial">Admin Partial</option>
                <option value="admin_disapproved">Admin Disapproved</option>
                <option value="partial_offered">Partial Offered</option>
                <option value="partial_agreed">Partial Agreed</option>
                <option value="approved">Approved</option>
                <option value="disapproved">Disapproved</option>
            </select>
            <div class="search-box">
                <i class="fas fa-magnifying-glass"></i>
                <input type="text" id="searchInput" placeholder="Search requests...">
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert-success-msg"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert-error-msg"><i class="fas fa-circle-exclamation"></i> {{ session('error') }}</div>
    @endif

    <div class="table-wrapper">
        <table class="data-table" id="reqTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Requester</th>
                    <th>Item</th>
                    <th>Qty Requested</th>
                    <th>Qty Approved</th>
                    <th>Dept</th>
                    <th>Needed By</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $req)
                @php
                    $statusMap = [
                        'pending'           => ['bg'=>'#FEF3C7','color'=>'#B45309','dot'=>'#F59E0B','label'=>'Pending (PPMP)'],
                        'sent_to_admin'     => ['bg'=>'#DBEAFE','color'=>'#1D4ED8','dot'=>'#3B82F6','label'=>'Sent to Admin'],
                        'admin_approved'    => ['bg'=>'#D1FAE5','color'=>'#065F46','dot'=>'#10B981','label'=>'Admin Approved'],
                        'admin_partial'     => ['bg'=>'#FEF9C3','color'=>'#854D0E','dot'=>'#EAB308','label'=>'Admin Partial'],
                        'admin_disapproved' => ['bg'=>'#FEE2E2','color'=>'#991B1B','dot'=>'#EF4444','label'=>'Admin Disapproved'],
                        'partial_offered'   => ['bg'=>'#FFF7ED','color'=>'#C2410C','dot'=>'#F97316','label'=>'Partial Offered'],
                        'partial_agreed'    => ['bg'=>'#EDE9FE','color'=>'#5B21B6','dot'=>'#8B5CF6','label'=>'Partial Agreed'],
                        'reviewing'         => ['bg'=>'#F0F9FF','color'=>'#0369A1','dot'=>'#0EA5E9','label'=>'Reviewing'],
                        'approved'          => ['bg'=>'#DCFCE7','color'=>'#15803D','dot'=>'#22C55E','label'=>'Approved'],
                        'disapproved'       => ['bg'=>'#FEE2E2','color'=>'#991B1B','dot'=>'#EF4444','label'=>'Disapproved'],
                        'cancelled'         => ['bg'=>'#F3F4F6','color'=>'#6B7280','dot'=>'#9CA3AF','label'=>'Cancelled'],
                    ];
                    $sc = $statusMap[$req->status] ?? ['bg'=>'#F3F4F6','color'=>'#6B7280','dot'=>'#9CA3AF','label'=>ucfirst($req->status)];
                @endphp
                <tr data-status="{{ $req->status }}">
                    <td style="color:#94a3b8;font-size:12px">{{ $loop->iteration }}</td>
                    <td style="font-weight:600">{{ $req->requester->name ?? '—' }}</td>
                    <td class="item-name-cell">{{ $req->item_description }}</td>
                    <td>{{ $req->quantity_requested }} {{ $req->unit }}</td>
                    <td>
                        @if($req->quantity_approved)
                            <strong style="color:#16A34A">{{ $req->quantity_approved }} {{ $req->unit }}</strong>
                        @else
                            <span style="color:#94a3b8">—</span>
                        @endif
                    </td>
                    <td>{{ $req->department->name ?? '—' }}</td>
                    <td>{{ $req->needed_date ? $req->needed_date->format('M d, Y') : '—' }}</td>
                    <td>
                        <span style="display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600;background:{{ $sc['bg'] }};color:{{ $sc['color'] }};white-space:nowrap"
                              data-req-status="{{ $req->id }}">
                            <span style="width:6px;height:6px;border-radius:50%;background:{{ $sc['dot'] }};flex-shrink:0"></span>
                            {{ $sc['label'] }}
                        </span>
                    </td>
                    <td>
                        <div class="action-btns" style="flex-wrap:nowrap">

                            {{-- ══ PPMP ACTIONS ══════════════════════════ --}}
                            @if(Auth::user()->isPpmp())

                                @if(in_array($req->status, ['pending','reviewing']))
                                <form method="POST" action="{{ route('admin.dept-requests.send-to-admin', $req->id) }}">
                                    @csrf
                                    <button type="submit" class="btn-action btn-send-admin"
                                            onclick="return confirm('Forward this request to the Supply Office for stock verification?')">
                                        <i class="fas fa-paper-plane"></i> Send to Admin
                                    </button>
                                </form>
                                @endif

                                @if($req->status === 'admin_approved')
                                <form method="POST" action="{{ route('admin.dept-requests.approve', $req->id) }}">
                                    @csrf
                                    <button type="submit" class="btn-action btn-approve-act"
                                            onclick="return confirm('Approve full quantity for CCIS?')">
                                        <i class="fas fa-check"></i> Approve CCIS
                                    </button>
                                </form>
                                @endif

                                @if($req->status === 'admin_partial')
                                <form method="POST" action="{{ route('admin.dept-requests.partial', $req->id) }}">
                                    @csrf
                                    <button type="submit" class="btn-action btn-partial-act"
                                            onclick="return confirm('Send partial offer of {{ $req->quantity_approved }} {{ $req->unit }} to CCIS?')">
                                        <i class="fas fa-scale-balanced"></i> Offer Partial
                                    </button>
                                </form>
                                @endif

                                @if($req->status === 'admin_disapproved')
                                <form method="POST" action="{{ route('admin.dept-requests.disapprove', $req->id) }}">
                                    @csrf
                                    <button type="submit" class="btn-action btn-disapprove-act"
                                            onclick="return confirm('Disapprove this CCIS request? No stock available.')">
                                        <i class="fas fa-xmark"></i> Disapprove
                                    </button>
                                </form>
                                @endif

                                @if($req->status === 'partial_agreed')
                                <form method="POST" action="{{ route('admin.dept-requests.final-approve', $req->id) }}">
                                    @csrf
                                    <button type="submit" class="btn-action btn-purple-act"
                                            onclick="return confirm('Final approve {{ $req->quantity_approved }} {{ $req->unit }} for CCIS?')">
                                        <i class="fas fa-circle-check"></i> Final Approve
                                    </button>
                                </form>
                                @endif

                            {{-- ══ ADMIN (SUPPLY OFFICE) ACTIONS ════════ --}}
                            @elseif(Auth::user()->isAdmin())

                                @if($req->status === 'sent_to_admin')
                                <form method="POST" action="{{ route('admin.dept-requests.admin-approve', $req->id) }}">
                                    @csrf
                                    <button type="submit" class="btn-action btn-approve-act"
                                            onclick="return confirm('Confirm {{ $req->quantity_requested }} {{ $req->unit }} available? This will deduct from inventory.')">
                                        <i class="fas fa-check"></i> Approve
                                    </button>
                                </form>

                                <button class="btn-action btn-partial-act"
                                        onclick="openAdminPartial({{ $req->id }}, '{{ addslashes($req->item_description) }}', {{ $req->quantity_requested }}, '{{ $req->unit }}', {{ $req->inventoryItem->quantity ?? 0 }})">
                                    <i class="fas fa-scale-balanced"></i> Partial
                                </button>

                                <button class="btn-action btn-disapprove-act"
                                        onclick="openAdminDisapprove({{ $req->id }}, '{{ addslashes($req->item_description) }}')">
                                    <i class="fas fa-xmark"></i> No Stock
                                </button>
                                @endif

                            @endif

                            {{-- Thread button — both roles --}}
                            <button class="btn-action"
                                    style="background:#3B82F6;color:#fff;position:relative"
                                    onclick="openThread({{ $req->id }})">
                                <i class="fas fa-message"></i> Chat
                                @if($req->messages->count() > 0)
                                <span style="position:absolute;top:-6px;right:-6px;background:#EF4444;color:#fff;width:17px;height:17px;border-radius:50%;font-size:9px;font-weight:700;display:flex;align-items:center;justify-content:center;border:2px solid #fff">
                                    {{ $req->messages->count() > 9 ? '9+' : $req->messages->count() }}
                                </span>
                                @endif
                            </button>

                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="empty-row">
                        <i class="fas fa-inbox"></i> No department requests yet.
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

{{-- ══ ADMIN PARTIAL MODAL ═══════════════════════════ --}}
@if(Auth::user()->isAdmin())
<div class="modal-overlay" id="adminPartialModal" style="display:none">
    <div class="modal-card" style="max-width:460px;width:95%">
        <div class="modal-header">
            <h3><i class="fas fa-scale-balanced" style="color:#D97706"></i> Partial Stock Available</h3>
            <button type="button" class="modal-close"
                    onclick="document.getElementById('adminPartialModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="adminPartialForm">
            @csrf
            <div class="modal-body">
                <div id="adminPartialInfo"
                     style="background:#FFF7ED;border:1px solid #FED7AA;border-radius:9px;padding:12px 14px;margin-bottom:14px;font-size:13px;color:#C2410C;line-height:1.6">
                </div>
                <div class="form-group">
                    <label>Quantity Available <span class="req">*</span></label>
                    <input type="number" name="quantity_available" id="adminPartialQty" min="1" required
                           placeholder="How many can be provided?">
                </div>
                <div class="form-group">
                    <label>Remarks to PPMP</label>
                    <textarea name="message" rows="2"
                              placeholder="e.g., Only 20 reams left in stock"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit"
                        onclick="document.getElementById('adminPartialModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-action btn-partial-act" style="padding:9px 18px">
                    <i class="fas fa-paper-plane"></i> Notify PPMP
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ ADMIN DISAPPROVE MODAL ════════════════════════ --}}
<div class="modal-overlay" id="adminDisapproveModal" style="display:none">
    <div class="modal-card" style="max-width:440px;width:95%">
        <div class="modal-header">
            <h3><i class="fas fa-circle-xmark" style="color:#EF4444"></i> No Stock Available</h3>
            <button type="button" class="modal-close"
                    onclick="document.getElementById('adminDisapproveModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="adminDisapproveForm">
            @csrf
            <div class="modal-body">
                <div id="adminDisapproveInfo"
                     style="background:#FEE2E2;border:1px solid #FCA5A5;border-radius:9px;padding:12px 14px;margin-bottom:14px;font-size:13px;color:#991B1B;line-height:1.6">
                </div>
                <div class="form-group">
                    <label>Reason (optional)</label>
                    <textarea name="message" rows="2"
                              placeholder="e.g., Item is out of stock until next delivery"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit"
                        onclick="document.getElementById('adminDisapproveModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-action btn-disapprove-act" style="padding:9px 18px">
                    <i class="fas fa-xmark"></i> Notify PPMP
                </button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- ══ THREAD / CHAT MODAL ════════════════════════════ --}}
<div class="modal-overlay" id="threadModal" style="display:none">
    <div class="modal-card" style="max-width:520px;width:95%;display:flex;flex-direction:column;max-height:85vh">
        <div class="modal-header">
            <div style="display:flex;align-items:center;gap:10px">
                <div style="width:36px;height:36px;background:linear-gradient(135deg,#3B82F6,#1D4ED8);border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:14px">
                    <i class="fas fa-message"></i>
                </div>
                <div>
                    <h3 style="font-size:15px;font-weight:700;color:var(--text)">Request Thread</h3>
                    <p style="font-size:11.5px;color:var(--muted);margin-top:1px">Messages between CCIS, PPMP &amp; Supply Office</p>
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
                <span style="width:10px;height:10px;border-radius:3px;background:#FFF8DC;border:1px solid #F5C518;display:inline-block"></span> PPMP
            </span>
            <span style="display:inline-flex;align-items:center;gap:5px;font-size:11px;color:#64748b">
                <span style="width:10px;height:10px;border-radius:3px;background:#EFF6FF;border:1px solid #BFDBFE;display:inline-block"></span> Supply Office
            </span>
            <span style="display:inline-flex;align-items:center;gap:5px;font-size:11px;color:#64748b">
                <span style="width:10px;height:10px;border-radius:3px;background:#F0FDF4;border:1px solid #BBF7D0;display:inline-block"></span> CCIS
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

@push('scripts')
<script>
let currentThreadId = null;

// ── Admin modals ──────────────────────────────────────
function openAdminPartial(id, item, qty, unit, available) {
    document.getElementById('adminPartialInfo').innerHTML =
        '<strong>' + item + '</strong><br>' +
        'Requested: <strong>' + qty + ' ' + unit + '</strong>' +
        ' &nbsp;·&nbsp; In Stock: <strong style="color:' + (available >= qty ? '#15803D' : '#DC2626') + '">' + available + ' ' + unit + '</strong>';
    document.getElementById('adminPartialQty').max   = qty;
    document.getElementById('adminPartialQty').value = Math.min(available, qty - 1 > 0 ? available : 1);
    document.getElementById('adminPartialForm').action = '/admin/dept-requests/' + id + '/admin-partial';
    document.getElementById('adminPartialModal').style.display = 'flex';
}

function openAdminDisapprove(id, item) {
    document.getElementById('adminDisapproveInfo').innerHTML =
        'You are about to inform PPMP that <strong>"' + item + '"</strong> is unavailable. PPMP will then disapprove the CCIS request.';
    document.getElementById('adminDisapproveForm').action = '/admin/dept-requests/' + id + '/admin-disapprove';
    document.getElementById('adminDisapproveModal').style.display = 'flex';
}

// ── Thread modal ──────────────────────────────────────
function openThread(id) {
    currentThreadId = id;
    document.getElementById('msgThread').innerHTML =
        '<div style="text-align:center;color:var(--muted);font-size:13px;padding:24px"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
    document.getElementById('threadModal').style.display = 'flex';
    loadThread(id);
}

function loadThread(id) {
    fetch('/admin/dept-requests/' + id + '/messages', {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(msgs => {
        const thread = document.getElementById('msgThread');

        if (!msgs.length) {
            thread.innerHTML = `
                <div style="text-align:center;padding:32px 20px">
                    <i class="fas fa-comment-slash" style="font-size:28px;color:#CBD5E1;display:block;margin-bottom:10px"></i>
                    <p style="color:#94a3b8;font-size:13px">No messages yet. Start the conversation.</p>
                </div>`;
            return;
        }

        const roleMeta = {
            ppmp:  { bg: '#FFF8DC', border: '#F5C518', tag: '#92700A', tagBg: '#FEF3C7', label: 'PPMP' },
            admin: { bg: '#EFF6FF', border: '#BFDBFE', tag: '#1D4ED8', tagBg: '#DBEAFE', label: 'Supply Office' },
            ccis:  { bg: '#F0FDF4', border: '#BBF7D0', tag: '#15803D', tagBg: '#DCFCE7', label: 'CCIS' },
        };

        thread.innerHTML = msgs.map(m => {
            const r = roleMeta[m.sender_role] || { bg: '#F3F4F6', border: '#E5E7EB', tag: '#374151', tagBg: '#F3F4F6', label: m.sender_role };
            return `
            <div class="msg-bubble-wrap">
                <div class="msg-meta">
                    <span class="msg-role-tag" style="background:${r.tagBg};color:${r.tag}">${r.label}</span>
                    <span style="font-weight:600;color:#374151">${m.sender_name}</span>
                    <span style="margin-left:auto">${m.time}</span>
                </div>
                <div class="msg-bubble ${m.sender_role}"
                     style="background:${r.bg};border-color:${r.border}">
                    ${m.message}
                </div>
            </div>`;
        }).join('');

        thread.scrollTop = thread.scrollHeight;
    }).catch(() => {});
}

function sendMessage() {
    const input = document.getElementById('msgInput');
    const msg   = input.value.trim();
    if (!msg || !currentThreadId) return;

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    input.disabled = true;

    fetch('/admin/dept-requests/' + currentThreadId + '/message', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ message: msg })
    })
    .then(() => {
        input.value    = '';
        input.disabled = false;
        input.focus();
        loadThread(currentThreadId);
    })
    .catch(() => { input.disabled = false; });
}

document.getElementById('msgInput')?.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
});

// ── Filters ───────────────────────────────────────────
document.getElementById('statusFilter')?.addEventListener('change', function () {
    const val = this.value;
    document.querySelectorAll('#reqTable tbody tr').forEach(row => {
        row.style.display = !val || row.dataset.status === val ? '' : 'none';
    });
});

document.getElementById('searchInput')?.addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#reqTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});

// ── Close on backdrop ─────────────────────────────────
document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', e => { if (e.target === el) el.style.display = 'none'; });
});

// ── Stat polling ──────────────────────────────────────
(function () {
    function poll() {
        fetch('{{ route("admin.dept-requests.live") }}', {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(d => {
            ['total','pending','approved','offered','closed'].forEach(k => {
                const el = document.querySelector(`[data-stat="${k}"]`);
                if (el && d[k] !== undefined) el.textContent = d[k];
            });
        }).catch(() => {});
    }
    poll();
    setInterval(poll, 20000);
})();
</script>
@endpush

@endsection