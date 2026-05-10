@extends('layouts.admin')
@section('title', 'PPMP')
@section('page-title', 'PPMP')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/ppmp/dashboard.css') }}">
@endpush

@section('content')

{{-- Stats --}}
<div class="stat-grid" style="margin-bottom:20px">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-file-lines"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total Items</span>
            <span class="stat-value">{{ $totalItems }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-file-lines"></i></div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-circle-check"></i></div>
        <div class="stat-info">
            <span class="stat-label">Approved</span>
            <span class="stat-value">{{ $approved }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-circle-check"></i></div>
    </div>
    <div class="stat-card stat-amber">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <span class="stat-label">Pending</span>
            <span class="stat-value">{{ $pending }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card stat-red">
        <div class="stat-icon"><i class="fas fa-circle-xmark"></i></div>
        <div class="stat-info">
            <span class="stat-label">Rejected</span>
            <span class="stat-value">{{ $rejected }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-circle-xmark"></i></div>
    </div>
</div>

<div class="inv-layout">

    {{-- Left: PPMP Table --}}
    <div class="inv-main">
        <div class="section-card">
            <div class="section-header">
                <div class="section-title-row">
                    <i class="fas fa-file-lines"></i>
                    <h3>PPMP Records</h3>
                </div>
                <div class="ppmp-filters">
                    <select id="quarterFilter" class="filter-select">
                        <option value="">All Quarters</option>
                        <option value="Q1">1st Quarter</option>
                        <option value="Q2">2nd Quarter</option>
                        <option value="Q3">3rd Quarter</option>
                        <option value="Q4">4th Quarter</option>
                    </select>
                    <select id="statusFilter" class="filter-select">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="processing">Processing</option>
                        <option value="completed">Completed</option>
                    </select>
                    <div class="search-box">
                        <i class="fas fa-magnifying-glass"></i>
                        <input type="text" id="searchInput" placeholder="Search items...">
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
                <table class="data-table" id="ppmpTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Item / Description</th>
                            <th>Category</th>
                            <th>Unit</th>
                            <th>Qty</th>
                            <th>Est. Cost</th>
                            <th>Quarter</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ppmps as $i => $ppmp)
                        <tr data-quarter="{{ $ppmp->quarter }}"
                            data-status="{{ $ppmp->status }}">
                            <td>{{ $i + 1 }}</td>
                            <td class="item-name-cell">{{ $ppmp->item_description }}</td>
                            <td>{{ $ppmp->category }}</td>
                            <td>{{ $ppmp->unit }}</td>
                            <td>{{ $ppmp->quantity }}</td>
                            <td>₱{{ number_format($ppmp->estimated_cost, 2) }}</td>
                            <td><span class="quarter-badge">{{ $ppmp->quarter }}</span></td>
                            <td>
                                <span class="ppmp-status {{ $ppmp->status }}">
                                    {{ ucfirst($ppmp->status) }}
                                </span>
                            </td>
                            <td>
                                <div class="action-btns">
                                    @if(Auth::user()->isAdmin())
                                        @if($ppmp->status === 'approved' && !$ppmp->pr_generated)
                                        <form method="POST" action="{{ route('admin.ppmp.generate-pr', $ppmp->id) }}">
                                            @csrf
                                            <button type="submit" class="btn-pr" title="Generate PR">
                                                <i class="fas fa-file-arrow-up"></i>
                                            </button>
                                        </form>
                                        @endif

                                        @if($ppmp->status === 'pending')
                                        <form method="POST" action="{{ route('admin.ppmp.approve', $ppmp->id) }}">
                                            @csrf
                                            <button type="submit" class="btn-approve" title="Approve">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.ppmp.reject', $ppmp->id) }}"
                                              onsubmit="return confirm('Reject this item?')">
                                            @csrf
                                            <button type="submit" class="btn-reject" title="Reject">
                                                <i class="fas fa-xmark"></i>
                                            </button>
                                        </form>
                                        @endif

                                        <button class="btn-edit" title="Edit"
                                                onclick="PPMPForm.openEdit({{ $ppmp }})">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                        <form method="POST" action="{{ route('admin.ppmp.destroy', $ppmp->id) }}"
                                              onsubmit="return confirm('Delete this item?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn-delete" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    @else
                                        {{-- PPMP role: view only --}}
                                        <span style="font-size:12px;color:var(--muted)">
                                            <i class="fas fa-eye"></i> View Only
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="empty-row">
                                <i class="fas fa-file-lines"></i> No PPMP items yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($ppmps->hasPages())
                <div class="pagination-wrap">{{ $ppmps->links() }}</div>
            @endif
        </div>
    </div>

    {{-- Right side --}}
    <div class="inv-side">

        {{-- Admin only: Add/Edit Form --}}
        @if(Auth::user()->isAdmin())
        <div class="section-card" id="ppmpFormCard">
            <div class="section-title-row" style="margin-bottom:20px">
                <i class="fas fa-circle-plus"></i>
                <h3 id="formTitle">Add PPMP Item</h3>
            </div>

            @if($errors->any())
                <div class="alert-error-msg">
                    <i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.ppmp.store') }}" id="ppmpForm">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div class="form-group">
                    <label>Item / Description <span class="req">*</span></label>
                    <input type="text" name="item_description" id="fieldDesc"
                           placeholder="e.g., Printer, Bond Paper" required>
                </div>
                <div class="form-group">
                    <label>Category <span class="req">*</span></label>
                    <select name="category" id="fieldCategory" required>
                        <option value="">Select Category</option>
                        <option value="Supplies">Supplies</option>
                        <option value="Equipment">Equipment</option>
                        <option value="Furniture">Furniture</option>
                        <option value="IT Equipment">IT Equipment</option>
                        <option value="Cleaning">Cleaning</option>
                        <option value="Others">Others</option>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Unit <span class="req">*</span></label>
                        <select name="unit" id="fieldUnit" required>
                            <option value="">Unit</option>
                            <option value="pcs">pcs</option>
                            <option value="reams">reams</option>
                            <option value="boxes">boxes</option>
                            <option value="sets">sets</option>
                            <option value="units">units</option>
                            <option value="liters">liters</option>
                            <option value="packs">packs</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Quantity <span class="req">*</span></label>
                        <input type="number" name="quantity" id="fieldQty"
                               placeholder="0" min="1" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Estimated Cost (₱) <span class="req">*</span></label>
                    <input type="number" name="estimated_cost" id="fieldCost"
                           placeholder="0.00" min="0" step="0.01" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Quarter <span class="req">*</span></label>
                        <select name="quarter" id="fieldQuarter" required>
                            <option value="">Quarter</option>
                            <option value="Q1">Q1 (Jan–Mar)</option>
                            <option value="Q2">Q2 (Apr–Jun)</option>
                            <option value="Q3">Q3 (Jul–Sep)</option>
                            <option value="Q4">Q4 (Oct–Dec)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Fiscal Year <span class="req">*</span></label>
                        <input type="number" name="fiscal_year" id="fieldYear"
                               value="{{ date('Y') }}" min="2020" max="2099" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Remarks</label>
                    <textarea name="remarks" id="fieldRemarks" rows="2"
                              placeholder="Optional notes..."></textarea>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-cancel" id="cancelEdit"
                            onclick="PPMPForm.reset()" style="display:none">
                        <i class="fas fa-xmark"></i> Cancel
                    </button>
                    <button type="submit" class="btn-add" id="submitBtn">
                        <i class="fas fa-plus"></i>
                        <span id="submitLabel">Add Item</span>
                    </button>
                </div>
            </form>
        </div>
        @endif

        {{-- Quarter Summary — both roles --}}
        <div class="section-card quarter-summary-card">
            <div class="section-title-row" style="margin-bottom:14px">
                <i class="fas fa-chart-pie"></i>
                <h3>Quarter Summary</h3>
            </div>
            <div class="quarter-summary">
                @foreach(['Q1'=>'1st Quarter','Q2'=>'2nd Quarter','Q3'=>'3rd Quarter','Q4'=>'4th Quarter'] as $q => $label)
                <div class="quarter-row">
                    <div class="quarter-info">
                        <span class="quarter-badge">{{ $q }}</span>
                        <span class="quarter-label">{{ $label }}</span>
                    </div>
                    <div class="quarter-stats">
                        <span class="q-count">{{ $quarterSummary[$q]['count'] ?? 0 }} items</span>
                        <span class="q-cost">₱{{ number_format($quarterSummary[$q]['cost'] ?? 0, 2) }}</span>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

    </div>

</div>

@push('scripts')
<script>
    const STORE_URL   = '{{ route("admin.ppmp.store") }}';
    const FISCAL_YEAR = '{{ date("Y") }}';
</script>
<script src="{{ asset('js/ppmp/dashboard.js') }}"></script>
@endpush

@endsection