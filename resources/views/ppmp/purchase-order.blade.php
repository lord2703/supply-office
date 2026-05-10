@extends('layouts.admin')
@section('title', 'Purchase Order')
@section('page-title', 'Purchase Order')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/ppmp/purchase-order.css') }}">
<link rel="stylesheet" href="{{ asset('css/ppmp/print.css') }}">
@endpush

@section('content')

{{-- Print View --}}
@if(request('print') && isset($printPo))
<div class="print-area">
    <div class="print-header">
        <h2>University of Antique — Tario-Lim Memorial Campus</h2>
        <h3>PURCHASE ORDER</h3>
        <p>Supply Management Office</p>
    </div>
    <div class="print-meta-grid">
        <div><span>PO No.:</span> PO-{{ str_pad($printPo->id, 4, '0', STR_PAD_LEFT) }}</div>
        <div><span>Date:</span> {{ $printPo->created_at->format('F d, Y') }}</div>
        <div><span>Supplier:</span> {{ $printPo->supplier->name ?? '—' }}</div>
        <div><span>Contact:</span> {{ $printPo->supplier->phone ?? '—' }}</div>
        <div><span>Status:</span> {{ ucfirst($printPo->status) }}</div>
        <div><span>Prepared By:</span> {{ $printPo->creator->name ?? '—' }}</div>
    </div>
    <table class="print-table">
        <thead>
            <tr>
                <th>#</th><th>Item / Description</th><th>Category</th>
                <th>Unit</th><th>Qty</th><th>Unit Cost</th><th>Total Cost</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>{{ $printPo->item_description }}</td>
                <td>{{ $printPo->category }}</td>
                <td>{{ $printPo->unit }}</td>
                <td>{{ $printPo->quantity }}</td>
                <td>₱{{ number_format($printPo->unit_cost, 2) }}</td>
                <td>₱{{ number_format($printPo->total_cost, 2) }}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" style="text-align:right;font-weight:700">Total Amount:</td>
                <td colspan="2" style="font-weight:700">₱{{ number_format($printPo->total_cost, 2) }}</td>
            </tr>
        </tfoot>
    </table>
    @if($printPo->remarks)
    <div class="print-remarks"><strong>Remarks:</strong> {{ $printPo->remarks }}</div>
    @endif
    <div class="print-signatories">
        <div class="signatory">
            <div class="sig-line"></div>
            <p>{{ $printPo->creator->name ?? '___________________' }}</p>
            <small>Prepared By</small>
        </div>
        <div class="signatory">
            <div class="sig-line"></div>
            <p>___________________</p>
            <small>Approved By</small>
        </div>
        <div class="signatory">
            <div class="sig-line"></div>
            <p>{{ $printPo->supplier->name ?? '___________________' }}</p>
            <small>Supplier</small>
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
        <div class="stat-icon"><i class="fas fa-file-contract"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total PO</span>
            <span class="stat-value">{{ $totalPo }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-file-contract"></i></div>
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
        <div class="stat-icon"><i class="fas fa-truck"></i></div>
        <div class="stat-info">
            <span class="stat-label">Delivered</span>
            <span class="stat-value">{{ $delivered }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-truck"></i></div>
    </div>
    <div class="stat-card stat-red">
        <div class="stat-icon"><i class="fas fa-circle-xmark"></i></div>
        <div class="stat-info">
            <span class="stat-label">Cancelled</span>
            <span class="stat-value">{{ $cancelled }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-circle-xmark"></i></div>
    </div>
</div>

<div class="section-card">
    <div class="section-header">
        <div class="section-title-row">
            <i class="fas fa-file-contract"></i>
            <h3>Purchase Orders</h3>
        </div>
        <div class="ppmp-filters">
            <select id="statusFilter" class="filter-select">
                <option value="">All Status</option>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="delivered">Delivered</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <div class="search-box">
                <i class="fas fa-magnifying-glass"></i>
                <input type="text" id="searchInput" placeholder="Search PO...">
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
        <table class="data-table" id="poTable">
            <thead>
                <tr>
                    <th>PO No.</th>
                    <th>Item / Description</th>
                    <th>Supplier</th>
                    <th>Qty</th>
                    <th>Unit Cost</th>
                    <th>Total Cost</th>
                    <th>Date Ordered</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pos as $po)
                <tr data-status="{{ $po->status }}">
                    <td><span class="pr-id">PO-{{ str_pad($po->id, 4, '0', STR_PAD_LEFT) }}</span></td>
                    <td class="item-name-cell">{{ $po->item_description }}</td>
                    <td>{{ $po->supplier->name ?? '—' }}</td>
                    <td>{{ $po->quantity }}</td>
                    <td>₱{{ number_format($po->unit_cost, 2) }}</td>
                    <td>₱{{ number_format($po->total_cost, 2) }}</td>
                    <td>{{ $po->created_at->format('M d, Y') }}</td>
                    <td>
                        <span class="ppmp-status {{ $po->status }}">
                            {{ ucfirst($po->status) }}
                        </span>
                    </td>
                    <td>
                        <div class="action-btns">
                            @if($po->status === 'approved')
                            <form method="POST" action="{{ route('admin.po.deliver', $po->id) }}">
                                @csrf
                                <button type="submit" class="btn-approve" title="Mark as Delivered">
                                    <i class="fas fa-truck"></i>
                                </button>
                            </form>
                            @endif

                            @if($po->status === 'delivered' && !$po->iar_generated)
                            <form method="POST" action="{{ route('admin.po.generate-iar', $po->id) }}">
                                @csrf
                                <button type="submit" class="btn-pr" title="Generate IAR">
                                    <i class="fas fa-clipboard-check"></i>
                                </button>
                            </form>
                            @endif

                            <a href="{{ route('admin.po.index', ['print' => 1, 'id' => $po->id]) }}"
                               target="_blank" class="btn-edit" title="Print PO">
                                <i class="fas fa-print"></i>
                            </a>

                            @if($po->status === 'pending')
                            <form method="POST" action="{{ route('admin.po.cancel', $po->id) }}"
                                  onsubmit="return confirm('Cancel this PO?')">
                                @csrf
                                <button type="submit" class="btn-delete" title="Cancel">
                                    <i class="fas fa-ban"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="empty-row">
                        <i class="fas fa-file-contract"></i> No purchase orders yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($pos->hasPages())
        <div class="pagination-wrap">{{ $pos->links() }}</div>
    @endif
</div>

@push('scripts')
<script src="{{ asset('js/ppmp/purchase-order.js') }}"></script>
@endpush

@endsection