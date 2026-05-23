@extends('layouts.admin')
@section('title', 'Supply Requests')
@section('page-title', 'Supply Requests')

@section('content')

{{-- Stat Cards --}}
<div class="stat-grid" style="margin-bottom:20px">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-inbox"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total Forwarded</span>
            <span class="stat-value">{{ $total }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-inbox"></i></div>
    </div>
    <div class="stat-card stat-amber">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <span class="stat-label">Awaiting Response</span>
            <span class="stat-value">{{ $pending }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-circle-check"></i></div>
        <div class="stat-info">
            <span class="stat-label">Already Responded</span>
            <span class="stat-value">{{ $responded }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-circle-check"></i></div>
    </div>
</div>

{{-- Info Banner --}}
<div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:12px;padding:14px 18px;margin-bottom:20px;font-size:13px;color:#1D4ED8;display:flex;align-items:center;gap:8px;flex-wrap:wrap">
    <i class="fas fa-info-circle" style="flex-shrink:0"></i>
    <span>These requests were forwarded by <strong>PPMP</strong> for stock verification.
    Check your inventory and respond: <strong>Approve</strong> if stock is sufficient,
    <strong>Partial</strong> if limited, or <strong>No Stock</strong> if unavailable.</span>
</div>

{{-- Requests Table --}}
<div class="section-card">
    <div class="section-header">
        <div class="section-title-row">
            <i class="fas fa-boxes-stacked"></i>
            <h3>Stock Verification Requests</h3>
        </div>
        <div style="display:flex;gap:10px;align-items:center">
            <select id="statusFilter" class="filter-select">
                <option value="">All Status</option>
                <option value="sent_to_admin">Awaiting Response</option>
                <option value="admin_approved">Approved</option>
                <option value="admin_partial">Partial</option>
                <option value="admin_disapproved">No Stock</option>
            </select>
            <div class="search-box">
                <i class="fas fa-magnifying-glass"></i>
                <input type="text" id="searchInput" placeholder="Search...">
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
                    <th>Category</th>
                    <th>Qty Requested</th>
                    <th>In Stock</th>
                    <th>Dept</th>
                    <th>Needed By</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $req)
                @php
                    $inStock   = $req->inventoryItem->quantity ?? 0;
                    $statusMap = [
                        'sent_to_admin'     => ['bg'=>'#DBEAFE','color'=>'#1D4ED8','dot'=>'#3B82F6','label'=>'Awaiting Response'],
                        'admin_approved'    => ['bg'=>'#D1FAE5','color'=>'#065F46','dot'=>'#10B981','label'=>'Approved'],
                        'admin_partial'     => ['bg'=>'#FEF9C3','color'=>'#854D0E','dot'=>'#EAB308','label'=>'Partial Sent'],
                        'admin_disapproved' => ['bg'=>'#FEE2E2','color'=>'#991B1B','dot'=>'#EF4444','label'=>'No Stock'],
                    ];
                    $sc = $statusMap[$req->status] ?? ['bg'=>'#F3F4F6','color'=>'#6B7280','dot'=>'#9CA3AF','label'=>ucfirst($req->status)];
                @endphp
                <tr data-status="{{ $req->status }}">
                    <td style="color:#94a3b8;font-size:12px">{{ $loop->iteration }}</td>
                    <td style="font-weight:600">{{ $req->requester->name ?? '—' }}</td>
                    <td class="item-name-cell">{{ $req->item_description }}</td>
                    <td>{{ $req->category ?? '—' }}</td>
                    <td style="font-weight:700">{{ $req->quantity_requested }} {{ $req->unit }}</td>
                    <td>
                        @if($inStock === 0)
                            <span style="color:#DC2626;font-weight:700">0 {{ $req->unit }}</span>
                        @elseif($inStock < $req->quantity_requested)
                            <span style="color:#D97706;font-weight:700">{{ $inStock }} {{ $req->unit }}</span>
                        @else
                            <span style="color:#16A34A;font-weight:700">{{ $inStock }} {{ $req->unit }}</span>
                        @endif
                    </td>
                    <td>{{ $req->department->name ?? '—' }}</td>
                    <td>{{ $req->needed_date ? $req->needed_date->format('M d, Y') : '—' }}</td>
                    <td>
                        <span style="display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600;background:{{ $sc['bg'] }};color:{{ $sc['color'] }};white-space:nowrap">
                            <span style="width:6px;height:6px;border-radius:50%;background:{{ $sc['dot'] }};flex-shrink:0"></span>
                            {{ $sc['label'] }}
                        </span>
                    </td>
                    <td>
                        <div class="action-btns">
                            @if($req->status === 'sent_to_admin')

                            <form method="POST" action="{{ route('admin.dept-requests.admin-approve', $req->id) }}">
                                @csrf
                                <button type="submit" class="btn-action btn-approve-act"
                                        onclick="return confirm('Confirm {{ $req->quantity_requested }} {{ $req->unit }} available? PPMP will then approve CCIS and inventory will be deducted.')">
                                    <i class="fas fa-check"></i> Approve
                                </button>
                            </form>

                            <button class="btn-action btn-partial-act"
                                    onclick="openPartialModal({{ $req->id }}, '{{ addslashes($req->item_description) }}', {{ $req->quantity_requested }}, '{{ $req->unit }}', {{ $inStock }})">
                                <i class="fas fa-scale-balanced"></i> Partial
                            </button>

                            <button class="btn-action btn-disapprove-act"
                                    onclick="openNoStockModal({{ $req->id }}, '{{ addslashes($req->item_description) }}')">
                                <i class="fas fa-xmark"></i> No Stock
                            </button>

                            @endif

                            {{-- Chat --}}
                            <button class="btn-action" style="background:#3B82F6;color:#fff;position:relative"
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
                    <td colspan="10" class="empty-row">
                        <i class="fas fa-inbox"></i> No requests forwarded yet.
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

{{-- ══ PARTIAL MODAL ══════════════════════════════════ --}}
<div class="modal-overlay" id="partialModal" style="display:none">
    <div class="modal-card" style="max-width:460px;width:95%">
        <div class="modal-header">
            <h3><i class="fas fa-scale-balanced" style="color:#D97706"></i> Partial Stock Available</h3>
            <button type="button" class="modal-close"
                    onclick="document.getElementById('partialModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="partialForm">
            @csrf
            <div class="modal-body">
                <div id="partialInfo"
                     style="background:#FFF7ED;border:1px solid #FED7AA;border-radius:9px;padding:12px 14px;margin-bottom:14px;font-size:13px;color:#C2410C;line-height:1.6">
                </div>
                <div class="form-group">
                    <label>Quantity Available <span class="req">*</span></label>
                    <input type="number" name="quantity_available" id="partialQty" min="1" required
                           placeholder="How many can be provided?">
                </div>
                <div class="form-group">
                    <label>Remarks to PPMP</label>
                    <textarea name="message" rows="2"
                              placeholder="e.g., Only 20 reams left in storage"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit"
                        onclick="document.getElementById('partialModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-action btn-partial-act" style="padding:9px 18px">
                    <i class="fas fa-paper-plane"></i> Notify PPMP
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ NO STOCK MODAL ════════════════════════════════ --}}
<div class="modal-overlay" id="noStockModal" style="display:none">
    <div class="modal-card" style="max-width:440px;width:95%">
        <div class="modal-header">
            <h3><i class="fas fa-circle-xmark" style="color:#EF4444"></i> No Stock Available</h3>
            <button type="button" class="modal-close"
                    onclick="document.getElementById('noStockModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="noStockForm">
            @csrf
            <div class="modal-body">
                <div id="noStockInfo"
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
                        onclick="document.getElementById('noStockModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-action btn-disapprove-act" style="padding:9px 18px">
                    <i class="fas fa-xmark"></i> Notify PPMP
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ THREAD / CHAT MODAL ═══════════════════════════ --}}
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
        {{-- Legend --}}
        <div style="display:flex;gap:10px;padding:10px 20px;border-bottom:1px solid var(--border);flex-wrap:wrap">
            <span style="font-size:11px;color:#64748b;display:inline-flex;align-items:center;gap:5px">
                <span style="width:10px;height:10px;border-radius:3px;background:#FFF8DC;border:1px solid #F5C518;display:inline-block"></span> PPMP
            </span>
            <span style="font-size:11px;color:#64748b;display:inline-flex;align-items:center;gap:5px">
                <span style="width:10px;height:10px;border-radius:3px;background:#EFF6FF;border:1px solid #BFDBFE;display:inline-block"></span> Supply Office
            </span>
            <span style="font-size:11px;color:#64748b;display:inline-flex;align-items:center;gap:5px">
                <span style="width:10px;height:10px;border-radius:3px;background:#F0FDF4;border:1px solid #BBF7D0;display:inline-block"></span> CCIS
            </span>
        </div>
        <div class="modal-body" style="flex:1;overflow-y:auto;padding:16px 20px">
            <div id="msgThread" style="display:flex;flex-direction:column;gap:12px">
                <div style="text-align:center;color:var(--muted);font-size:13px;padding:20px">
                    <i class="fas fa-spinner fa-spin"></i> Loading...
                </div>
            </div>
        </div>
        <div style="display:flex;gap:8px;padding:14px 20px;border-top:1px solid var(--border);background:#F8FAFC;border-radius:0 0 16px 16px">
            <input type="text" id="msgInput" placeholder="Type a message..."
                   style="flex:1;padding:9px 14px;border:1.5px solid var(--border);border-radius:9px;font-family:'Inter',sans-serif;font-size:13px;outline:none;background:#fff;transition:border-color .2s">
            <button type="button" onclick="sendMessage()"
                    style="display:inline-flex;align-items:center;gap:6px;padding:9px 16px;background:linear-gradient(135deg,var(--gold,#F5C518),var(--gold-dark,#D4A800));border:none;border-radius:9px;font-size:13px;font-weight:700;font-family:'Inter',sans-serif;color:#000;cursor:pointer">
                <i class="fas fa-paper-plane"></i> Send
            </button>
        </div>
    </div>
</div>

@push('styles')
<style>
.btn-action          { display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border:none;border-radius:8px;font-size:12px;font-weight:600;font-family:'Inter',sans-serif;cursor:pointer;white-space:nowrap;transition:all .2s; }
.btn-action:hover    { opacity:.88;transform:translateY(-1px); }
.btn-approve-act     { background:#16A34A;color:#fff; }
.btn-partial-act     { background:#D97706;color:#fff; }
.btn-disapprove-act  { background:#DC2626;color:#fff; }
</style>
@endpush

@push('scripts')
<script>
let currentThreadId = null;

function openPartialModal(id, item, qty, unit, available) {
    document.getElementById('partialInfo').innerHTML =
        '<strong>' + item + '</strong><br>' +
        'Requested: <strong>' + qty + ' ' + unit + '</strong>' +
        ' &nbsp;·&nbsp; In Stock: <strong style="color:' + (available >= qty ? '#15803D' : '#DC2626') + '">' + available + ' ' + unit + '</strong>';
    document.getElementById('partialQty').max   = qty;
    document.getElementById('partialQty').value = Math.min(available > 0 ? available : 1, qty);
    document.getElementById('partialForm').action = '/admin/dept-requests/' + id + '/admin-partial';
    document.getElementById('partialModal').style.display = 'flex';
}

function openNoStockModal(id, item) {
    document.getElementById('noStockInfo').innerHTML =
        'You are about to inform PPMP that <strong>"' + item + '"</strong> is unavailable. PPMP will then disapprove the CCIS request.';
    document.getElementById('noStockForm').action = '/admin/dept-requests/' + id + '/admin-disapprove';
    document.getElementById('noStockModal').style.display = 'flex';
}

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
        const roleMeta = {
            ppmp:  { bg:'#FFF8DC', border:'#F5C518', tagBg:'#FEF3C7', tag:'#92700A', label:'PPMP' },
            admin: { bg:'#EFF6FF', border:'#BFDBFE', tagBg:'#DBEAFE', tag:'#1D4ED8', label:'Supply Office' },
            ccis:  { bg:'#F0FDF4', border:'#BBF7D0', tagBg:'#DCFCE7', tag:'#15803D', label:'CCIS' },
        };
        if (!msgs.length) {
            thread.innerHTML = '<div style="text-align:center;padding:32px 20px"><i class="fas fa-comment-slash" style="font-size:28px;color:#CBD5E1;display:block;margin-bottom:10px"></i><p style="color:#94a3b8;font-size:13px">No messages yet.</p></div>';
            return;
        }
        thread.innerHTML = msgs.map(m => {
            const r = roleMeta[m.sender_role] || { bg:'#F3F4F6', border:'#E5E7EB', tagBg:'#F3F4F6', tag:'#374151', label:m.sender_role };
            return `<div style="display:flex;flex-direction:column;gap:3px">
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:3px">
                    <span style="padding:2px 8px;border-radius:12px;font-size:10px;font-weight:700;background:${r.tagBg};color:${r.tag}">${r.label}</span>
                    <span style="font-weight:600;font-size:12.5px;color:#374151">${m.sender_name}</span>
                    <span style="font-size:11px;color:#94a3b8;margin-left:auto">${m.time}</span>
                </div>
                <div style="max-width:85%;background:${r.bg};border:1px solid ${r.border};border-radius:12px;padding:10px 13px;font-size:13px;line-height:1.55;color:#1A1D23">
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
    fetch('/admin/dept-requests/' + currentThreadId + '/message', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        body: JSON.stringify({ message: msg })
    })
    .then(() => { input.value = ''; input.disabled = false; input.focus(); loadThread(currentThreadId); })
    .catch(() => { input.disabled = false; });
}

document.getElementById('msgInput')?.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
});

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

document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', e => { if (e.target === el) el.style.display = 'none'; });
});
</script>
@endpush

@endsection