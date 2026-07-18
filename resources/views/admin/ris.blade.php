<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Requisition & Issue (RIS) — UA-TLMC</title>
    <link rel="stylesheet" href="{{ asset('css/admin/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/ris.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="layout">
    @include('admin.partials.sidebar')
    <main class="main">
        @include('admin.partials.topbar', ['pageTitle' => 'Requisition & Issue Slips'])
        <div class="page-body">

{{-- Print View --}}
@if(request('print') && isset($printRis))
<div class="print-area">
    <div class="print-header">
        <h2>University of Antique — Tario-Lim Memorial Campus</h2>
        <h3>REQUISITION AND ISSUE SLIP</h3>
        <p>Supply Management Office</p>
    </div>
    <div class="print-meta-grid">
        <div><span>RIS No.:</span> RIS-{{ str_pad($printRis->id, 4, '0', STR_PAD_LEFT) }}</div>
        <div><span>Date:</span> {{ $printRis->created_at->format('F d, Y') }}</div>
        <div><span>Department:</span> {{ $printRis->department->name ?? '—' }}</div>
        <div><span>Requested By:</span> {{ $printRis->requestedBy->name ?? '—' }}</div>
        <div><span>Status:</span> {{ ucfirst($printRis->status) }}</div>
        <div><span>Issued By:</span> {{ $printRis->issuedBy->name ?? '—' }}</div>
    </div>
    <table class="print-table">
        <thead>
            <tr>
                <th>#</th><th>Item</th><th>Unit</th>
                <th>Qty Requested</th><th>Qty Issued</th><th>Purpose</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>{{ $printRis->inventoryItem->name ?? '—' }}</td>
                <td>{{ $printRis->inventoryItem->unit ?? '—' }}</td>
                <td>{{ $printRis->quantity_requested }}</td>
                <td>{{ $printRis->quantity_issued ?? '—' }}</td>
                <td>{{ $printRis->purpose }}</td>
            </tr>
        </tbody>
    </table>
    @if($printRis->remarks)
    <div class="print-remarks"><strong>Remarks:</strong> {{ $printRis->remarks }}</div>
    @endif
    <div class="print-signatories">
        <div class="signatory">
            <div class="sig-line"></div>
            <p>{{ $printRis->requestedBy->name ?? '___________________' }}</p>
            <small>Requested By</small>
        </div>
        <div class="signatory">
            <div class="sig-line"></div>
            <p>{{ $printRis->issuedBy->name ?? '___________________' }}</p>
            <small>Issued By</small>
        </div>
        <div class="signatory">
            <div class="sig-line"></div>
            <p>___________________</p>
            <small>Received By</small>
        </div>
    </div>
    <div class="print-footer">
        <p>Generated: {{ now()->format('F d, Y h:i A') }} by {{ Auth::user()->name }}</p>
    </div>
</div>
<script>window.onload = () => window.print();</script>
@endif

{{-- Stats --}}
<div class="stat-grid" style="margin-bottom:20px">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-file-signature"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total RIS</span>
            <span class="stat-value">{{ $totalRis }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-file-signature"></i></div>
    </div>
    <div class="stat-card stat-amber">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <span class="stat-label">Pending</span>
            <span class="stat-value">{{ $pending }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-box-open"></i></div>
        <div class="stat-info">
            <span class="stat-label">Issued</span>
            <span class="stat-value">{{ $issued }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-box-open"></i></div>
    </div>
    <div class="stat-card stat-red">
        <div class="stat-icon"><i class="fas fa-circle-xmark"></i></div>
        <div class="stat-info">
            <span class="stat-label">Denied</span>
            <span class="stat-value">{{ $denied }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-circle-xmark"></i></div>
    </div>
</div>

<div class="inv-layout">

    {{-- Left: RIS Table --}}
    <div class="inv-main">
        <div class="section-card">
            <div class="section-header">
                <div class="section-title-row">
                    <i class="fas fa-file-signature"></i>
                    <h3>Requisition & Issue Slips</h3>
                </div>
                <div class="proc-filters">
                    <select id="statusFilter" class="filter-select">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="issued">Issued</option>
                        <option value="denied">Denied</option>
                    </select>
                    <div class="search-box">
                        <i class="fas fa-magnifying-glass"></i>
                        <input type="text" id="searchInput" autocomplete="off" placeholder="Search RIS...">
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
                <table class="data-table" id="risTable">
                    <thead>
                        <tr>
                            <th>RIS No.</th>
                            <th>Item</th>
                            <th>Qty Requested</th>
                            <th>Qty Issued</th>
                            <th>Department</th>
                            <th>Requested By</th>
                            <th>Purpose</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ris as $r)
                        <tr data-status="{{ $r->status }}">
                            <td><span class="pr-id">RIS-{{ str_pad($r->id, 4, '0', STR_PAD_LEFT) }}</span></td>
                            <td class="item-name-cell">{{ $r->inventoryItem->name ?? '—' }}</td>
                            <td>{{ $r->quantity_requested }}</td>
                            <td>{{ $r->quantity_issued ?? '—' }}</td>
                            <td>{{ $r->department->name ?? '—' }}</td>
                            <td>{{ $r->requestedBy->name ?? '—' }}</td>
                            <td>{{ $r->purpose ?? '—' }}</td>
                            <td>{{ $r->created_at->format('M d, Y') }}</td>
                            <td>
                                <span class="proc-status {{ $r->status }}">
                                    {{ ucfirst($r->status) }}
                                </span>
                            </td>
                            <td>
                                <div class="action-btns">
                                    @if($r->status === 'pending')
                                    <button class="btn-approve" title="Issue Items"
                                            onclick="RISForm.openIssue({{ $r }})">
                                        <i class="fas fa-box-open"></i>
                                    </button>
                                    <form method="POST" action="{{ route('admin.ris.deny', $r->id) }}"
                                          onsubmit="return confirm('Deny this request?')">
                                        @csrf
                                        <button type="submit" class="btn-reject" title="Deny">
                                            <i class="fas fa-xmark"></i>
                                        </button>
                                    </form>
                                    @endif

                                    <a href="{{ route('admin.ris.index', ['print' => 1, 'id' => $r->id]) }}"
                                       target="_blank" class="btn-edit" title="Print RIS">
                                        <i class="fas fa-print"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="empty-row">
                                <i class="fas fa-file-signature"></i> No RIS records yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($ris->hasPages())
                <div class="pagination-wrap">{{ $ris->links() }}</div>
            @endif
        </div>
    </div>

    {{-- Right: New RIS Form --}}
    <div class="inv-side">
        <div class="section-card">
            <div class="section-title-row" style="margin-bottom:20px">
                <i class="fas fa-circle-plus"></i>
                <h3>New Requisition</h3>
            </div>

            @if($errors->any())
                <div class="alert-error-msg">
                    <i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.ris.store') }}">
                @csrf
                <div class="form-group">
                    <label for="risItem">Item <span class="req">*</span></label>
                    <select name="inventory_item_id" id="risItem" required>
                        <option value="">Select Item...</option>
                        @foreach($items as $item)
                        <option value="{{ $item->id }}"
                                data-stock="{{ $item->quantity }}"
                                data-unit="{{ $item->unit }}"
                                {{ old('inventory_item_id') == $item->id ? 'selected' : '' }}>
                            {{ $item->name }} ({{ $item->quantity }} {{ $item->unit }} available)
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="availableStock">Available Stock</label>
                    <input type="text" id="availableStock" autocomplete="off" readonly
                           placeholder="Select item first" class="input-readonly">
                </div>
                <div class="form-group">
                    <label for="risQty">Quantity Requested <span class="req">*</span></label>
                    <input type="number" name="quantity_requested" id="risQty" autocomplete="off"
                           placeholder="0" min="1" required value="{{ old('quantity_requested') }}">
                </div>
                <div class="form-group">
                    <label for="risDept">Department <span class="req">*</span></label>
                    <select name="department_id" id="risDept" required>
                        <option value="">Select Department...</option>
                        @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="risPurpose">Purpose <span class="req">*</span></label>
                    <textarea name="purpose" id="risPurpose" rows="2" autocomplete="off"
                              placeholder="Purpose of requisition..." required>{{ old('purpose') }}</textarea>
                </div>
                <div class="form-group">
                    <label for="risRemarks">Remarks</label>
                    <textarea name="remarks" id="risRemarks" rows="2" autocomplete="off"
                              placeholder="Additional notes...">{{ old('remarks') }}</textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-add">
                        <i class="fas fa-paper-plane"></i>
                        <span>Submit RIS</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

{{-- Issue Modal --}}
<div class="modal-overlay" id="issueModal" style="display:none">
    <div class="modal-card">
        <div class="modal-header">
            <h3><i class="fas fa-box-open"></i> Issue Items</h3>
            <button class="modal-close" onclick="RISForm.closeModal()">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="issueForm" action="{{ old('ris_id') ? route('admin.ris.issue', old('ris_id')) : '' }}">
            @csrf
            <input type="hidden" name="ris_id" id="issueRisId" value="{{ old('ris_id') }}">
            <div class="modal-body">
                <div class="form-group">
                    <label for="issueItem">Item</label>
                    <input type="text" id="issueItem" autocomplete="off" readonly class="input-readonly">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="issueRequested">Qty Requested</label>
                        <input type="number" id="issueRequested" autocomplete="off" readonly class="input-readonly">
                    </div>
                    <div class="form-group">
                        <label for="issueQty">Qty to Issue <span class="req">*</span></label>
                        <input type="number" name="quantity_issued" id="issueQty" autocomplete="off"
                               min="1" required placeholder="0" value="{{ old('quantity_issued') }}">
                    </div>
                </div>
                <div class="form-group">
                    <label for="issueRemarks">Remarks</label>
                    <textarea name="remarks" id="issueRemarks" rows="2" autocomplete="off"
                              placeholder="Issue notes...">{{ old('remarks') }}</textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit" onclick="RISForm.closeModal()">
                    Cancel
                </button>
                <button type="submit" class="btn-save-profile">
                    <i class="fas fa-box-open"></i> Issue
                </button>
            </div>
        </form>
    </div>
</div>

        </div>
    </main>
</div>

<script>
window.PAGE_CONFIG = {
    hasValidationErrors: @json($errors->any()),
    isIssueError: @json($errors->has('quantity_issued'))
};
</script>
<script src="{{ asset('js/admin/ris.js') }}"></script>
</body>
</html>