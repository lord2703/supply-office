@extends('layouts.ccis')
@section('title', 'My Requests')
@section('page-title', 'My Requests')

@section('content')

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
                <input type="text" id="reqSearch" placeholder="Search requests...">
            </div>
            <button class="ccis-btn ccis-btn-primary"
                    onclick="document.getElementById('newRequestModal').style.display='flex'">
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
                    <td style="font-weight:600">{{ $req->item_description }}</td>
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
                            {{-- Chat button — CCIS only sees its own convo with PPMP --}}
                            <button class="ccis-btn ccis-btn-ghost ccis-btn-sm"
                                    onclick="openThread({{ $req->id }})" title="Messages">
                                <i class="fas fa-message"></i>
                                @php
                                    // Only count ccis + ppmp messages (not admin internal ones)
                                    $visibleMsgCount = $req->messages->whereIn('sender_role', ['ccis', 'ppmp'])->count();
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
                    <td colspan="7" class="ccis-empty-row">
                        <i class="fas fa-inbox" style="font-size:24px;opacity:0.3;display:block;margin-bottom:8px"></i>
                        No requests yet.
                        <button class="ccis-btn ccis-btn-primary ccis-btn-sm" style="margin-left:10px"
                                onclick="document.getElementById('newRequestModal').style.display='flex'">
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
        <form method="POST" action="{{ route('ccis.requests.store') }}">
            @csrf
            <div class="ccis-modal-body">

                <div class="ccis-form-group">
                    <label>Item <span class="ccis-req">*</span></label>
                    <select name="inventory_item_id" id="reqItemSelect" required
                            onchange="fillItemInfo(this)">
                        <option value="">Select an item...</option>
                        @foreach($items as $item)
                        <option value="{{ $item->id }}"
                                data-category="{{ $item->category }}"
                                data-unit="{{ $item->unit }}"
                                {{ old('inventory_item_id') == $item->id ? 'selected' : '' }}>
                            {{ $item->name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="ccis-form-group" id="reqItemInfo" style="display:none">
                    <div style="background:#F0FDF4;border:1px solid #BBF7D0;border-radius:8px;padding:10px 14px;font-size:13px;color:#15803D">
                        <i class="fas fa-tag"></i>
                        Category: <strong id="reqItemCategory"></strong>
                        &nbsp;|&nbsp; Unit: <strong id="reqItemUnit"></strong>
                    </div>
                </div>

                <div class="ccis-form-group">
                    <label>Quantity Needed <span class="ccis-req">*</span></label>
                    <input type="number" name="quantity_requested" id="reqQty"
                           placeholder="0" min="1" required
                           value="{{ old('quantity_requested') }}"
                           style="pointer-events:auto">
                </div>

                <div class="ccis-form-group">
                    <label>Purpose / Justification <span class="ccis-req">*</span></label>
                    <textarea name="purpose" rows="2" required
                              placeholder="Why do you need this item?">{{ old('purpose') }}</textarea>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                    <div class="ccis-form-group">
                        <label>Needed By (Date)</label>
                        <input type="date" name="needed_date"
                               value="{{ old('needed_date') }}"
                               min="{{ date('Y-m-d', strtotime('+1 day')) }}">
                    </div>
                    <div class="ccis-form-group">
                        <label>Remarks</label>
                        <input type="text" name="remarks"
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
                    <label>Reason for declining <span class="ccis-req">*</span></label>
                    <textarea name="reason" rows="3" required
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

{{-- ══ THREAD MODAL — private CCIS ↔ PPMP only ════════ --}}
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
            <input type="text" id="msgInput" placeholder="Type a message..."
                   style="flex:1;padding:9px 14px;border:1.5px solid var(--ccis-border);border-radius:9px;font-size:13px;font-family:'Inter',sans-serif;outline:none;background:#fff">
            <button type="button" onclick="sendMessage()"
                    style="padding:9px 16px;background:var(--ccis-primary);color:#fff;border:none;border-radius:9px;font-weight:700;cursor:pointer;font-family:'Inter',sans-serif;display:inline-flex;align-items:center;gap:6px">
                <i class="fas fa-paper-plane"></i> Send
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
let currentThreadId = null;

// ── Fill item info on select ──────────────────────────
function fillItemInfo(sel) {
    const opt     = sel.options[sel.selectedIndex];
    const infoBox = document.getElementById('reqItemInfo');
    if (sel.value) {
        document.getElementById('reqItemCategory').textContent = opt.dataset.category || '—';
        document.getElementById('reqItemUnit').textContent     = opt.dataset.unit      || '—';
        infoBox.style.display = 'block';
    } else {
        infoBox.style.display = 'none';
    }
}

// ── Disagree modal ────────────────────────────────────
function openDisagreeModal(id, item, qty, unit) {
    document.getElementById('disagreeInfo').innerHTML =
        `PPMP offered <strong>${qty} ${unit}</strong> of "<strong>${item}</strong>". Declining will cancel the request.`;
    document.getElementById('disagreeForm').action = '/ccis/requests/' + id + '/disagree';
    document.getElementById('disagreeModal').style.display = 'flex';
}

// ── Thread modal — private CCIS ↔ PPMP only ──────────
function openThread(id) {
    currentThreadId = id;
    const thread = document.getElementById('msgThread');
    thread.innerHTML = '<div style="text-align:center;color:#94a3b8;padding:20px;font-size:13px"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
    document.getElementById('threadModal').style.display = 'flex';
    loadThread(id);
}

function loadThread(id) {
    fetch('/ccis/requests/' + id + '/messages', {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(messages => {
        const thread = document.getElementById('msgThread');
        if (!messages.length) {
            thread.innerHTML = '<div style="text-align:center;color:#94a3b8;padding:24px;font-size:13px"><i class="fas fa-comment-slash" style="font-size:22px;display:block;margin-bottom:8px;opacity:.4"></i>No messages yet.</div>';
            return;
        }
        thread.innerHTML = messages.map(m => {
            const isMe = m.sender_role === 'ccis';
            return `
            <div style="display:flex;flex-direction:column;align-items:${isMe ? 'flex-end' : 'flex-start'};gap:3px">
                <span style="font-size:11px;color:#94a3b8;padding:0 4px">
                    ${isMe ? 'You' : 'PPMP Office'} &nbsp;·&nbsp; ${m.time}
                </span>
                <div style="max-width:82%;padding:10px 14px;border-radius:12px;font-size:13px;line-height:1.5;
                    ${isMe
                        ? 'background:#DCFCE7;border:1px solid #BBF7D0;border-bottom-right-radius:3px;color:#14532D;'
                        : 'background:#FFF8DC;border:1px solid #F5C518;border-bottom-left-radius:3px;color:#713F12;'}">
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
    const csrf  = document.querySelector('meta[name="csrf-token"]')?.content || '';
    input.disabled = true;
    fetch('/ccis/requests/' + currentThreadId + '/message', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ message: msg })
    })
    .then(() => { input.value = ''; input.disabled = false; input.focus(); loadThread(currentThreadId); })
    .catch(() => { input.disabled = false; });
}

document.getElementById('msgInput')?.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
});

// ── Search ────────────────────────────────────────────
document.getElementById('reqSearch')?.addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#reqTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});

// ── Live polling ──────────────────────────────────────
window.livePollUrl = '{{ route("ccis.requests.live") }}';
window.onLiveData  = function(data) {
    document.querySelectorAll('[data-stat="total"]').forEach(el      => el.textContent = data.total);
    document.querySelectorAll('[data-stat="pending"]').forEach(el    => el.textContent = data.pending);
    document.querySelectorAll('[data-stat="approved"]').forEach(el   => el.textContent = data.approved);
    document.querySelectorAll('[data-stat="disapproved"]').forEach(el=> el.textContent = data.disapproved);

    data.requests.forEach(req => {
        // Update status badge with friendly label
        const badge = document.querySelector('[data-req-status="' + req.id + '"]');
        if (badge) {
            badge.className  = 'ccis-status ' + req.status_class;
            badge.textContent = req.status_label;
        }
        // Show/hide agree+decline buttons
        const agreeEl    = document.querySelector('[data-req-agree="'    + req.id + '"]');
        const disagreeEl = document.querySelector('[data-req-disagree="' + req.id + '"]');
        if (agreeEl)    agreeEl.style.display    = req.status === 'partial_offered' ? '' : 'none';
        if (disagreeEl) disagreeEl.style.display = req.status === 'partial_offered' ? '' : 'none';
    });
};

// ── Close modals on backdrop ──────────────────────────
document.querySelectorAll('.ccis-modal').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.style.display = 'none'; });
});

// ── Auto-open modal if validation errors ──────────────
@if($errors->any())
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('newRequestModal').style.display = 'flex';
});
@endif
</script>
@endpush

@endsection