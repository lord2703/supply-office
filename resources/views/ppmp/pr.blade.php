@extends('layouts.admin')
@section('title', 'Purchase Requests')
@section('page-title', 'Purchase Requests')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/ppmp/pr.css') }}">
@endpush

@section('content')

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
            <span class="stat-label">Rejected</span>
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
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
                <option value="processing">Processing</option>
                <option value="completed">Completed</option>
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
                <input type="text" id="searchInput" placeholder="Search PR...">
            </div>
            @if(Auth::user()->isPpmp())
            <button class="btn-add" style="white-space:nowrap"
                    onclick="document.getElementById('prModal').style.display='flex'">
                <i class="fas fa-plus"></i> New Request
            </button>
            @endif

            <button type="button" id="printBtn"
                    style="display:inline-flex;align-items:center;gap:6px;padding:9px 16px;background:#F8F9FC;border:1.5px solid var(--border,#E5E7EB);border-radius:10px;font-size:13px;font-weight:600;color:#374151;cursor:pointer;white-space:nowrap;font-family:'Inter',sans-serif;position:relative;z-index:1"
                    onclick="(function(){
                        var rows=[].slice.call(document.querySelectorAll('#prTable tbody tr')).filter(function(r){return r.style.display!=='none';});
                        var body='<html><head><title>Purchase Requests<\/title><style>*{margin:0;padding:0;box-sizing:border-box}body{font-family:Arial,sans-serif;font-size:12px;padding:24px 32px}h1{font-size:13px;font-weight:800;text-transform:uppercase;text-align:center}h2{font-size:12px;text-align:center;margin:4px 0 12px}table{width:100%;border-collapse:collapse}th{background:#1e293b;color:#fff;padding:7px 9px;font-size:10px;text-transform:uppercase;text-align:left}td{padding:6px 9px;border-bottom:1px solid #e5e7eb;font-size:11.5px}tr:nth-child(even) td{background:#f8f9fc}.ft{text-align:center;margin-top:14px;font-size:10px;color:#94a3b8;border-top:1px solid #e5e7eb;padding-top:8px}<\/style><\/head><body>';
                        body+='<h1>University of Antique — Tario-Lim Memorial Campus<\/h1><h2>Purchase Requests — '+new Date().toLocaleString()+'<\/h2>';
                        body+='<table><thead><tr><th>#<\/th><th>PR No.<\/th><th>Item<\/th><th>Category<\/th><th>Qty<\/th><th>Unit<\/th><th>Est. Cost<\/th><th>Quarter<\/th><th>Requested By<\/th><th>Status<\/th><\/tr><\/thead><tbody>';
                        rows.forEach(function(r,i){var c=r.querySelectorAll('td');body+='<tr><td>'+(i+1)+'<\/td><td>'+(c[0]?c[0].innerText:'')+'<\/td><td>'+(c[1]?c[1].innerText:'')+'<\/td><td>'+(c[2]?c[2].innerText:'')+'<\/td><td>'+(c[3]?c[3].innerText:'')+'<\/td><td>'+(c[4]?c[4].innerText:'')+'<\/td><td>'+(c[5]?c[5].innerText:'')+'<\/td><td>'+(c[6]?c[6].innerText:'')+'<\/td><td>'+(c[7]?c[7].innerText:'')+'<\/td><td>'+(c[8]?c[8].innerText:'')+'<\/td><\/tr>';});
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
            {{-- NOTE: colspan below adjusted to 9 since print col removed --}}
            <tbody>
                @forelse($prs as $pr)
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
                        <span class="ppmp-status {{ $pr->status }}" data-pr-status="{{ $pr->id }}">
                            {{ ucfirst($pr->status) }}
                        </span>
                    </td>
                    <td>
                        <div class="action-btns">
                            @if(Auth::user()->isAdmin())
                                @if($pr->status === 'pending')
                                <form method="POST" action="{{ route('admin.pr.approve', $pr->id) }}">
                                    @csrf
                                    <button type="submit" class="btn-approve" title="Approve">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.pr.reject', $pr->id) }}"
                                      onsubmit="return confirm('Reject this PR?')">
                                    @csrf
                                    <button type="submit" class="btn-reject" title="Reject">
                                        <i class="fas fa-xmark"></i>
                                    </button>
                                </form>
                                @endif
                                @if($pr->status === 'approved' && !$pr->po_generated)
                                <form method="POST" action="{{ route('admin.pr.generate-po', $pr->id) }}">
                                    @csrf
                                    <button type="submit" class="btn-pr" title="Generate PO">
                                        <i class="fas fa-file-arrow-up"></i>
                                    </button>
                                </form>
                                @endif
                                <form method="POST" action="{{ route('admin.pr.destroy', $pr->id) }}"
                                      onsubmit="return confirm('Delete this PR?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-delete" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            @endif

                            {{-- Print button removed from action column — now at top next to search --}}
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

{{-- New PR Modal (PPMP only) --}}
@if(Auth::user()->isPpmp())
<div class="modal-overlay" id="prModal" style="display:none">
    <div class="modal-card" style="max-width:500px;width:95%">
        <div class="modal-header">
            <h3><i class="fas fa-file-invoice"></i> New Purchase Request</h3>
            <button type="button" class="modal-close"
                    onclick="document.getElementById('prModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('admin.pr.store') }}">
            @csrf
            <div class="modal-body">

                <div class="form-group">
                    <label>Item / Description <span class="req">*</span></label>
                    <input type="text" name="item_description" required
                           placeholder="e.g., Bond Paper A4"
                           value="{{ old('item_description') }}">
                </div>

                <div class="form-group">
                    <label>Category <span class="req">*</span></label>
                    <select name="category" required>
                        <option value="">Select category...</option>
                        <option value="Stationery"  {{ old('category') === 'Stationery'  ? 'selected' : '' }}>Stationery</option>
                        <option value="Furniture"   {{ old('category') === 'Furniture'   ? 'selected' : '' }}>Furniture</option>
                        <option value="Cleaning"    {{ old('category') === 'Cleaning'    ? 'selected' : '' }}>Cleaning</option>
                        <option value="Electronics" {{ old('category') === 'Electronics' ? 'selected' : '' }}>Electronics</option>
                        <option value="Others"      {{ old('category') === 'Others'      ? 'selected' : '' }}>Others</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Unit <span class="req">*</span></label>
                    <select name="unit" required>
                        <option value="">Select unit...</option>
                        <option value="pcs"     {{ old('unit') === 'pcs'     ? 'selected' : '' }}>pcs</option>
                        <option value="reams"   {{ old('unit') === 'reams'   ? 'selected' : '' }}>reams</option>
                        <option value="boxes"   {{ old('unit') === 'boxes'   ? 'selected' : '' }}>boxes</option>
                        <option value="sets"    {{ old('unit') === 'sets'    ? 'selected' : '' }}>sets</option>
                        <option value="units"   {{ old('unit') === 'units'   ? 'selected' : '' }}>units</option>
                        <option value="liters"  {{ old('unit') === 'liters'  ? 'selected' : '' }}>liters</option>
                        <option value="bottles" {{ old('unit') === 'bottles' ? 'selected' : '' }}>bottles</option>
                        <option value="packs"   {{ old('unit') === 'packs'   ? 'selected' : '' }}>packs</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Quantity <span class="req">*</span></label>
                    <input type="number" name="quantity" required min="1"
                           placeholder="Enter quantity"
                           value="{{ old('quantity') }}"
                           style="pointer-events:auto">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Est. Cost (₱) <span class="req">*</span></label>
                        <input type="number" name="estimated_cost" required min="0" step="0.01"
                               value="{{ old('estimated_cost') }}" placeholder="0.00">
                    </div>
                    <div class="form-group">
                        <label>Quarter <span class="req">*</span></label>
                        <select name="quarter" required>
                            <option value="">Select...</option>
                            @foreach(['Q1','Q2','Q3','Q4'] as $q)
                            <option value="{{ $q }}" {{ old('quarter') === $q ? 'selected' : '' }}>{{ $q }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Fiscal Year <span class="req">*</span></label>
                    <input type="number" name="fiscal_year" required min="2020"
                           value="{{ old('fiscal_year', date('Y')) }}" placeholder="{{ date('Y') }}">
                </div>

                <div class="form-group">
                    <label>Remarks</label>
                    <textarea name="remarks" rows="3"
                              placeholder="Optional notes...">{{ old('remarks') }}</textarea>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit"
                        onclick="document.getElementById('prModal').style.display='none'">
                    Cancel
                </button>
                <button type="submit" class="btn-save-profile">
                    <i class="fas fa-paper-plane"></i> Submit PR
                </button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
(function () {
    function pollStats() {
        fetch('{{ route("admin.pr.live") }}', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            Object.keys(data).forEach(key => {
                const el = document.querySelector(`[data-stat="${key}"]`);
                if (el) el.textContent = data[key];
            });
        }).catch(() => {});
    }
    pollStats();
    setInterval(pollStats, 20000);
})();

function applyFilters() {
    const status  = document.getElementById('statusFilter').value;
    const quarter = document.getElementById('quarterFilter').value;
    const q       = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('#prTable tbody tr').forEach(row => {
        const matchStatus  = !status  || row.dataset.status  === status;
        const matchQuarter = !quarter || row.dataset.quarter === quarter;
        const matchSearch  = !q       || row.textContent.toLowerCase().includes(q);
        row.style.display = matchStatus && matchQuarter && matchSearch ? '' : 'none';
    });
}

document.getElementById('statusFilter') ?.addEventListener('change', applyFilters);
document.getElementById('quarterFilter')?.addEventListener('change', applyFilters);
document.getElementById('searchInput')  ?.addEventListener('input',  applyFilters);

@if($errors->any())
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('prModal').style.display = 'flex';
});
@endif
</script>
@endpush

@endsection