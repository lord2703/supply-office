{{-- Stats --}}
<div class="stat-grid" style="margin-bottom:20px">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-file-invoice"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total PR</span>
            <span class="stat-value" data-stat="total">{{ $totalPr }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-file-invoice"></i></div>
    </div>
    <div class="stat-card stat-amber">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <span class="stat-label">This Quarter</span>
            <span class="stat-value">{{ $quarterSummary['Q1']['count'] + $quarterSummary['Q2']['count'] + $quarterSummary['Q3']['count'] + $quarterSummary['Q4']['count'] }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-circle-check"></i></div>
        <div class="stat-info">
            <span class="stat-label">With PO Generated</span>
            <span class="stat-value" data-stat="approved">{{ $approved }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-circle-check"></i></div>
    </div>
    <div class="stat-card stat-red">
        <div class="stat-icon"><i class="fas fa-circle-xmark"></i></div>
        <div class="stat-info">
            <span class="stat-label">Cancelled</span>
            <span class="stat-value" data-stat="rejected">{{ $rejected }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-circle-xmark"></i></div>
    </div>
</div>

{{-- PR Table --}}
<div class="section-card">
    <div class="section-header">
        <div class="section-title-row">
            <i class="fas fa-file-invoice"></i>
            <h3>Purchase Requests</h3>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
            <select id="statusFilter" class="filter-select">
                <option value="">All Status</option>
                <option value="pending">Pending Review</option>
                <option value="approved">Active</option>
                <option value="processing">Processing</option>
                <option value="rejected">Rejected</option>
            </select>
            <select id="quarterFilter" class="filter-select">
                <option value="">All Quarters</option>
                <option value="Q1">Q1</option>
                <option value="Q2">Q2</option>
                <option value="Q3">Q3</option>
                <option value="Q4">Q4</option>
            </select>
            <div class="search-box">
                <i class="fas fa-magnifying-glass"></i>
                <input type="text" id="searchInput" autocomplete="off" placeholder="Search PR...">
            </div>

            <button type="button"
                    style="display:inline-flex;align-items:center;gap:6px;padding:9px 16px;background:#F8F9FC;border:1.5px solid var(--border,#E5E7EB);border-radius:10px;font-size:13px;font-weight:600;color:#374151;cursor:pointer;white-space:nowrap;font-family:'Inter',sans-serif"
                    onclick="(function(){
                        var rows=[].slice.call(document.querySelectorAll('#prTable tbody tr')).filter(function(r){return r.style.display!=='none';});
                        var body='<html><head><title>Purchase Requests<\/title><style>*{margin:0;padding:0;box-sizing:border-box}body{font-family:Arial,sans-serif;font-size:12px;padding:24px 32px}h1{font-size:13px;font-weight:800;text-transform:uppercase;text-align:center}h2{font-size:12px;text-align:center;margin:4px 0 12px}table{width:100%;border-collapse:collapse}th{background:#1e293b;color:#fff;padding:7px 9px;font-size:10px;text-transform:uppercase;text-align:left}td{padding:6px 9px;border-bottom:1px solid #e5e7eb;font-size:11.5px}tr:nth-child(even) td{background:#f8f9fc}.ft{text-align:center;margin-top:14px;font-size:10px;color:#94a3b8;border-top:1px solid #e5e7eb;padding-top:8px}<\/style><\/head><body>';
                        body+='<h1>University of Antique — Tario-Lim Memorial Campus<\/h1><h2>Purchase Requests — '+new Date().toLocaleString()+'<\/h2>';
                        body+='<table><thead><tr><th>#<\/th><th>PR No.<\/th><th>Item<\/th><th>Category<\/th><th>Qty<\/th><th>Unit<\/th><th>Est. Cost<\/th><th>Quarter<\/th><th>Requested By<\/th><\/tr><\/thead><tbody>';
                        rows.forEach(function(r,i){var c=r.querySelectorAll('td');body+='<tr><td>'+(i+1)+'<\/td><td>'+(c[0]?c[0].innerText:'')+'<\/td><td>'+(c[1]?c[1].innerText:'')+'<\/td><td>'+(c[2]?c[2].innerText:'')+'<\/td><td>'+(c[3]?c[3].innerText:'')+'<\/td><td>'+(c[4]?c[4].innerText:'')+'<\/td><td>'+(c[5]?c[5].innerText:'')+'<\/td><td>'+(c[6]?c[6].innerText:'')+'<\/td><td>'+(c[7]?c[7].innerText:'')+'<\/td><\/tr>';});
                        body+='<\/tbody><\/table><div class=ft>Total: '+rows.length+' record(s)<\/div><\/body><\/html>';
                        var w=window.open('','_blank');w.document.write(body);w.document.close();w.onload=function(){w.print();};
                    })()">
                <i class="fas fa-print"></i> Print
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert-success-msg"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert-error-msg"><i class="fas fa-circle-exclamation"></i> {{ session('error') }}</div>
    @endif

    <div class="table-wrapper">
        <table class="data-table" id="prTable">
            <thead>
                <tr>
                    <th>PR No.</th>
                    <th>Item / Description</th>
                    <th>Category</th>
                    <th>Qty</th>
                    <th>Unit</th>
                    <th>Est. Cost</th>
                    <th>Quarter</th>
                    <th>Requested By</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($prs as $pr)
                @php
                    $prBadge = match($pr->status) {
                        'pending'  => ['bg'=>'#FEF3C7','color'=>'#B45309'],
                        'approved' => ['bg'=>'#DCFCE7','color'=>'#15803D'],
                        'rejected' => ['bg'=>'#FEE2E2','color'=>'#991B1B'],
                        default    => ['bg'=>'#F3F4F6','color'=>'#6B7280'],
                    };
                @endphp
                <tr data-status="{{ $pr->status }}" data-quarter="{{ $pr->quarter }}">
                    <td><span class="pr-id">PR-{{ str_pad($pr->id, 4, '0', STR_PAD_LEFT) }}</span></td>
                    <td class="item-name-cell">{{ $pr->item_description }}</td>
                    <td>{{ $pr->category }}</td>
                    <td>{{ $pr->quantity }}</td>
                    <td>{{ $pr->unit }}</td>
                    <td>₱{{ number_format($pr->estimated_cost, 2) }}</td>
                    <td><span class="quarter-badge">{{ $pr->quarter }}</span></td>
                    <td>{{ $pr->creator->name ?? '—' }}</td>
                    <td>
                        <span style="display:inline-block;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:700;background:{{ $prBadge['bg'] }};color:{{ $prBadge['color'] }}">
                            {{ ucfirst($pr->status) }}
                        </span>
                        @if($pr->status === 'rejected' && $pr->review_remarks)
                        <div style="font-size:11px;color:#991B1B;margin-top:3px;max-width:180px">{{ $pr->review_remarks }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="action-btns">
                            @if($pr->isPending())
                            <button type="button" class="btn-edit" title="Approve"
                                    onclick="openPrApproveModal({{ $pr->id }}, '{{ addslashes($pr->item_description) }}', {{ $pr->quantity }})">
                                <i class="fas fa-check"></i>
                            </button>
                            <button type="button" class="btn-delete" title="Reject"
                                    onclick="openPrRejectModal({{ $pr->id }}, '{{ addslashes($pr->item_description) }}')">
                                <i class="fas fa-xmark"></i>
                            </button>
                            @else
                            {{-- Print individual PR --}}
                            <a href="{{ route('admin.pr.print', $pr->id) }}"
                               target="_blank" class="btn-edit" title="Print PR">
                                <i class="fas fa-print"></i>
                            </a>
                            <form method="POST" action="{{ route('admin.pr.destroy', $pr->id) }}"
                                  onsubmit="return confirm('Delete this PR?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-delete" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" class="empty-row">
                        <i class="fas fa-file-invoice"></i> No purchase requests yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($prs->hasPages())
        <div class="pagination-wrap">{{ $prs->links() }}</div>
    @endif
</div>

{{-- Approve PR Modal — Admin sets the unit cost (CCIS doesn't know supplier pricing) --}}
<div class="modal-overlay" id="prApproveModal" style="display:none">
    <div class="modal-card" style="max-width:440px;width:95%">
        <div class="modal-header">
            <h3><i class="fas fa-circle-check"></i> Approve Purchase Request</h3>
            <button type="button" class="modal-close" onclick="document.getElementById('prApproveModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="prApproveForm">
            @csrf
            <div class="modal-body">
                <p id="prApproveInfo" style="font-size:13px;color:#475569;margin-bottom:12px"></p>
                <div class="form-group">
                    <label for="prApproveUnitCost">Unit Cost (₱) <span class="req">*</span></label>
                    <input type="number" name="unit_cost" id="prApproveUnitCost" step="0.01" min="0" required autocomplete="off">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit" onclick="document.getElementById('prApproveModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-save-profile"><i class="fas fa-check"></i> Approve</button>
            </div>
        </form>
    </div>
</div>

{{-- Reject PR Modal — remarks required --}}
<div class="modal-overlay" id="prRejectModal" style="display:none">
    <div class="modal-card" style="max-width:440px;width:95%">
        <div class="modal-header">
            <h3><i class="fas fa-circle-xmark"></i> Reject Purchase Request</h3>
            <button type="button" class="modal-close" onclick="document.getElementById('prRejectModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="prRejectForm">
            @csrf
            <div class="modal-body">
                <p id="prRejectInfo" style="font-size:13px;color:#475569;margin-bottom:12px"></p>
                <div class="form-group">
                    <label for="prRejectRemarks">Reason for rejection <span class="req">*</span></label>
                    <textarea name="review_remarks" id="prRejectRemarks" rows="3" required
                              placeholder="CCIS will see this."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit" onclick="document.getElementById('prRejectModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-delete" style="padding:9px 18px"><i class="fas fa-xmark"></i> Reject</button>
            </div>
        </form>
    </div>
</div>