<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Purchase Requests — UA-TLMC</title>
    <link rel="stylesheet" href="{{ asset('css/admin/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/ccis-requests.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="layout">
    @include('admin.partials.sidebar')
    <main class="main">
        @include('admin.partials.topbar', ['pageTitle' => 'Purchase Requests'])
        <div class="page-body">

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
            <select id="statusFilter" class="filter-select">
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
        <table class="data-table" id="reqTable">
            <thead>
                <tr>
                    <th>PR No.</th>
                    <th>Requester</th>
                    <th>Item</th>
                    <th>Qty Requested</th>
                    <th>Qty Approved</th>
                    <th>CCIS</th>
                    <th>Needed By</th>
                    <th>Status</th>
                    <th>Delivery</th>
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
                    <td><span class="pr-id" style="font-weight:700;font-size:12px;white-space:nowrap">{{ $req->pr_no }}</span></td>
                    <td style="font-weight:600">{{ $req->requester->name ?? '—' }}</td>
                    <td class="item-name-cell">
                        {{ $req->item_description }}
                        @if($latestPo = $req->purchaseOrders->sortByDesc('id')->first())
                        <div style="font-size:11px;color:#1D4ED8;font-weight:600;margin-top:2px">
                            <i class="fas fa-file-contract"></i>
                            PO-{{ str_pad($latestPo->id, 4, '0', STR_PAD_LEFT) }} · {{ ucfirst($latestPo->status) }}
                        </div>
                        @endif
                    </td>
                    <td>{{ $req->quantity_requested }} {{ $req->unit }}</td>
                    <td>
                        @if($req->quantity_approved)
                            <strong style="color:#16A34A">{{ $req->quantity_approved }} {{ $req->unit }}</strong>
                        @else
                            <span style="color:#94a3b8">—</span>
                        @endif
                    </td>
                    <td>{{ $req->department->name ?? 'CCIS' }}</td>
                    <td>{{ $req->needed_date?->format('M d, Y') ?? '—' }}</td>
                    <td>
                        <span class="status-pill" style="background:{{ $sc['bg'] }};color:{{ $sc['color'] }}">
                            <span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:{{ $sc['dot'] }};margin-right:5px"></span>{{ $sc['label'] }}
                        </span>
                    </td>
                    <td>
                        @if($req->isConfirmedReceived())
                            <span style="color:#15803D;font-size:12px"><i class="fas fa-circle-check"></i> Confirmed {{ $req->confirmed_received_at->format('M d, Y') }}</span>
                        @elseif($req->isAwaitingConfirmation())
                            <span style="color:#C2410C;font-size:12px"><i class="fas fa-truck"></i> Awaiting CCIS confirmation</span>
                        @elseif(in_array($req->status, ['approved', 'partial_agreed'], true))
                            <form method="POST" action="{{ route('admin.ccis-requests.mark-delivered', $req->id) }}">
                                @csrf
                                <button type="submit" class="btn-action" style="background:#2563EB;color:#fff">
                                    <i class="fas fa-truck-ramp-box"></i> Mark Delivered
                                </button>
                            </form>
                        @else
                            <span style="color:#94a3b8;font-size:12px">—</span>
                        @endif
                    </td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap">
                            @if($req->status === 'pending')
                                <form method="POST" action="{{ route('admin.ccis-requests.approve', $req->id) }}"
                                      onsubmit="return confirm('Approve this request in full? This will deduct from inventory.')">
                                    @csrf
                                    <button class="btn-action btn-approve-act">
                                        <i class="fas fa-check"></i> Approve
                                    </button>
                                </form>

                                <button class="btn-action btn-partial-act"
                                        onclick="openPartial({{ $req->id }}, '{{ addslashes($req->item_description) }}', {{ $req->quantity_requested }}, '{{ $req->unit }}', {{ $req->inventoryItem->quantity ?? 0 }})">
                                    <i class="fas fa-scale-balanced"></i> Partial
                                </button>

                                <button class="btn-action btn-disapprove-act"
                                        onclick="openDisapprove({{ $req->id }}, '{{ addslashes($req->item_description) }}')">
                                    <i class="fas fa-xmark"></i> No Stock
                                </button>
                            @endif

                            {{-- Chat / thread button --}}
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
                    <td colspan="10" class="empty-row">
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

{{-- ══ PARTIAL MODAL ═══════════════════════════ --}}
<div class="modal-overlay" id="partialModal" style="display:none">
    <div class="modal-card" style="max-width:460px;width:95%">
        <div class="modal-header">
            <h3><i class="fas fa-scale-balanced" style="color:#D97706"></i> Offer Partial Quantity</h3>
            <button type="button" class="modal-close"
                    onclick="document.getElementById('partialModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="partialForm" action="{{ old('partial_req_id') ? route('admin.ccis-requests.partial', old('partial_req_id')) : '' }}">
            @csrf
            <input type="hidden" name="partial_req_id" id="partialReqId" value="{{ old('partial_req_id') }}">
            <div class="modal-body">
                <div id="partialInfo"
                     style="background:#FFF7ED;border:1px solid #FED7AA;border-radius:9px;padding:12px 14px;margin-bottom:14px;font-size:13px;color:#C2410C;line-height:1.6">
                </div>
                <div class="form-group">
                    <label for="partialQty">Quantity Available <span class="req">*</span></label>
                    <input type="number" name="quantity_available" id="partialQty" autocomplete="off" min="1" required
                           placeholder="How many can be provided?" value="{{ old('quantity_available') }}">
                </div>
                <div class="form-group">
                    <label for="partialMessage">Message to CCIS</label>
                    <textarea name="message" id="partialMessage" rows="2" autocomplete="off"
                              placeholder="e.g., Only 20 reams left in stock">{{ old('message') }}</textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit"
                        onclick="document.getElementById('partialModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-action btn-partial-act" style="padding:9px 18px">
                    <i class="fas fa-paper-plane"></i> Send Offer
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ DISAPPROVE MODAL ════════════════════════ --}}
<div class="modal-overlay" id="disapproveModal" style="display:none">
    <div class="modal-card" style="max-width:440px;width:95%">
        <div class="modal-header">
            <h3><i class="fas fa-circle-xmark" style="color:#EF4444"></i> No Stock Available</h3>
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
                    <label for="disapproveMessage">Reason (optional)</label>
                    <textarea name="message" id="disapproveMessage" rows="2" autocomplete="off"
                              placeholder="e.g., Item is out of stock until next delivery"></textarea>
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

        </div>
    </main>
</div>

<script>
window.PAGE_CONFIG = {
    liveUrl: '{{ route("admin.ccis-requests.live") }}',
    hasValidationErrors: @json($errors->any())
};
</script>
<script src="{{ asset('js/admin/ccis-requests.js') }}"></script>
</body>
</html>