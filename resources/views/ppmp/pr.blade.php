@extends('layouts.admin')
@section('title', 'Purchase Request')
@section('page-title', 'Purchase Request')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/ppmp/pr.css') }}">
<link rel="stylesheet" href="{{ asset('css/ppmp/print.css') }}">
@endpush

@section('content')

{{-- ══════════════════════════════════════════════ --}}
{{-- PRINT VIEW (hidden on screen, shown on print) --}}
{{-- ══════════════════════════════════════════════ --}}
@if(request('print') && isset($printPr))
<div class="print-area">
    <div class="print-header">
        <h2>University of Antique — Tario-Lim Memorial Campus</h2>
        <h3>PURCHASE REQUEST</h3>
        <p>Supply Management Office</p>
    </div>
    <div class="print-meta-grid">
        <div><span>PR No.:</span> PR-{{ str_pad($printPr->id, 4, '0', STR_PAD_LEFT) }}</div>
        <div><span>Date:</span> {{ $printPr->created_at->format('F d, Y') }}</div>
        <div><span>Quarter:</span> {{ $printPr->quarter }}</div>
        <div><span>Fiscal Year:</span> {{ $printPr->fiscal_year }}</div>
        <div><span>Requested By:</span> {{ $printPr->creator->name ?? '—' }}</div>
        <div><span>Status:</span> {{ ucfirst($printPr->status) }}</div>
    </div>
    <table class="print-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Item / Description</th>
                <th>Category</th>
                <th>Unit</th>
                <th>Quantity</th>
                <th>Estimated Cost</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>{{ $printPr->item_description }}</td>
                <td>{{ $printPr->category }}</td>
                <td>{{ $printPr->unit }}</td>
                <td>{{ $printPr->quantity }}</td>
                <td>₱{{ number_format($printPr->estimated_cost, 2) }}</td>
                <td>₱{{ number_format($printPr->estimated_cost, 2) }}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" style="text-align:right;font-weight:700">Total:</td>
                <td colspan="2" style="font-weight:700">₱{{ number_format($printPr->estimated_cost, 2) }}</td>
            </tr>
        </tfoot>
    </table>
    @if($printPr->remarks)
    <div class="print-remarks"><strong>Remarks:</strong> {{ $printPr->remarks }}</div>
    @endif
    <div class="print-signatories">
        <div class="signatory">
            <div class="sig-line"></div>
            <p>{{ $printPr->creator->name ?? '___________________' }}</p>
            <small>Requested By</small>
        </div>
        <div class="signatory">
            <div class="sig-line"></div>
            <p>{{ $printPr->approver->name ?? '___________________' }}</p>
            <small>Approved By</small>
        </div>
        <div class="signatory">
            <div class="sig-line"></div>
            <p>___________________</p>
            <small>Supply Officer</small>
        </div>
    </div>
    <div class="print-footer">
        <p>Generated: {{ now()->format('F d, Y h:i A') }} by {{ Auth::user()->name }}</p>
    </div>
</div>
<script>window.onload = () => window.print();</script>
@endif
{{-- ══════════════════════════════════════════════ --}}

{{-- Stats --}}
<div class="stat-grid" style="margin-bottom:20px">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-file-invoice"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total PR</span>
            <span class="stat-value">{{ $totalPr }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-file-invoice"></i></div>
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
        <div class="stat-icon"><i class="fas fa-circle-check"></i></div>
        <div class="stat-info">
            <span class="stat-label">Approved</span>
            <span class="stat-value">{{ $approved }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-circle-check"></i></div>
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

<div class="section-card">
    <div class="section-header">
        <div class="section-title-row">
            <i class="fas fa-file-invoice"></i>
            <h3>Purchase Requests</h3>
        </div>
        <div class="ppmp-filters">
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
                        <span class="ppmp-status {{ $pr->status }}">
                            {{ ucfirst($pr->status) }}
                        </span>
                    </td>
                    <td>
                        <div class="action-btns">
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

                            {{-- Print: opens same page with ?print=1&id= --}}
                            <a href="{{ route('admin.pr.index', ['print' => 1, 'id' => $pr->id]) }}"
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

@push('scripts')
<script src="{{ asset('js/ppmp/pr.js') }}"></script>
@endpush

@endsection