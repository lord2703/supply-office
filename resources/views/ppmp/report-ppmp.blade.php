@extends('layouts.admin')
@section('title', 'PPMP Report')
@section('page-title', 'PPMP Report')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/ppmp/pr.css') }}">
@endpush

@section('content')

{{-- Header with filter and print --}}
<div class="section-card" style="margin-bottom:20px">
    <div class="section-header">
        <div class="section-title-row">
            <i class="fas fa-file-chart-column"></i>
            <h3>Procurement Plan Report</h3>
        </div>
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            {{-- Year filter --}}
            <form method="GET" action="{{ route('admin.ppmp.report') }}" style="display:flex;gap:8px;align-items:center">
                <select name="year" class="filter-select" onchange="this.form.submit()">
                    @foreach($years as $y)
                    <option value="{{ $y }}" {{ $fiscalYear == $y ? 'selected' : '' }}>FY {{ $y }}</option>
                    @endforeach
                </select>
                <select name="quarter" class="filter-select" onchange="this.form.submit()">
                    <option value="">All Quarters</option>
                    @foreach(['Q1','Q2','Q3','Q4'] as $q)
                    <option value="{{ $q }}" {{ $selectedQuarter === $q ? 'selected' : '' }}>{{ $q }}</option>
                    @endforeach
                </select>
                <select name="status" class="filter-select" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="pending"    {{ $selectedStatus === 'pending'    ? 'selected' : '' }}>Pending</option>
                    <option value="approved"   {{ $selectedStatus === 'approved'   ? 'selected' : '' }}>Approved</option>
                    <option value="rejected"   {{ $selectedStatus === 'rejected'   ? 'selected' : '' }}>Rejected</option>
                    <option value="processing" {{ $selectedStatus === 'processing' ? 'selected' : '' }}>Processing</option>
                </select>
            </form>

            {{-- Print button — opens print-ppmp with current filters --}}
            <a href="{{ route('admin.ppmp.print', ['year' => $fiscalYear, 'quarter' => $selectedQuarter, 'status' => $selectedStatus]) }}"
               target="_blank"
               class="btn-add" style="padding:9px 18px;white-space:nowrap;text-decoration:none">
                <i class="fas fa-print"></i> Print Report
            </a>
        </div>
    </div>

    {{-- Summary info --}}
    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:4px">
        <div style="padding:10px 16px;background:#F0FDF4;border:1px solid #BBF7D0;border-radius:10px;font-size:13px;color:#15803D">
            <i class="fas fa-calendar"></i> <strong>Fiscal Year:</strong> {{ $fiscalYear }}
        </div>
        <div style="padding:10px 16px;background:#EFF6FF;border:1px solid #BFDBFE;border-radius:10px;font-size:13px;color:#1D4ED8">
            <i class="fas fa-list"></i> <strong>Total Items:</strong> {{ $ppmps->count() }}
        </div>
        <div style="padding:10px 16px;background:#FFFBEB;border:1px solid #FDE68A;border-radius:10px;font-size:13px;color:#92400E">
            <i class="fas fa-peso-sign"></i> <strong>Total Est. Cost:</strong>
            ₱{{ number_format($ppmps->sum(fn($i) => $i->quantity * $i->estimated_cost), 2) }}
        </div>
    </div>
</div>

{{-- Quarter breakdown --}}
@php
    $quarters = ['Q1' => '1st Quarter', 'Q2' => '2nd Quarter', 'Q3' => '3rd Quarter', 'Q4' => '4th Quarter'];
    $counter = 1;
@endphp

@if($ppmps->count() === 0)
<div class="section-card">
    <div style="text-align:center;padding:40px;color:var(--muted)">
        <i class="fas fa-file-lines" style="font-size:32px;opacity:0.3;display:block;margin-bottom:12px"></i>
        No procurement plan items found for the selected filters.
    </div>
</div>
@else

@foreach($quarters as $qKey => $qLabel)
@php $qItems = $ppmps->where('quarter', $qKey); @endphp
@if($qItems->count() > 0)
<div class="section-card" style="margin-bottom:16px">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;flex-wrap:wrap;gap:8px">
        <div style="display:flex;align-items:center;gap:10px">
            <span class="quarter-badge" style="font-size:13px;padding:5px 14px">{{ $qKey }}</span>
            <span style="font-size:14px;font-weight:700;color:var(--text)">{{ $qLabel }}</span>
        </div>
        <div style="font-size:13px;color:var(--muted)">
            {{ $qItems->count() }} items &nbsp;·&nbsp;
            <strong style="color:var(--text)">₱{{ number_format($qItems->sum(fn($i) => $i->quantity * $i->estimated_cost), 2) }}</strong>
        </div>
    </div>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Item / Description</th>
                    <th>Category</th>
                    <th>Unit</th>
                    <th>Qty</th>
                    <th>Est. Unit Cost (₱)</th>
                    <th>Total Cost (₱)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($qItems as $item)
                <tr>
                    <td style="color:#94a3b8;font-size:12px">{{ $counter++ }}</td>
                    <td style="font-weight:600">{{ $item->item_description }}</td>
                    <td>{{ $item->category }}</td>
                    <td>{{ $item->unit }}</td>
                    <td style="font-weight:700">{{ $item->quantity }}</td>
                    <td>₱{{ number_format($item->estimated_cost, 2) }}</td>
                    <td style="font-weight:700">₱{{ number_format($item->quantity * $item->estimated_cost, 2) }}</td>
                    <td><span class="ppmp-status {{ $item->status }}">{{ ucfirst($item->status) }}</span></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endforeach

{{-- Grand Total --}}
<div style="text-align:right;padding:14px 20px;background:#F8F9FC;border:1px solid var(--border);border-radius:12px;font-size:14px;font-weight:700;color:var(--text)">
    Grand Total Estimated Cost:
    <span style="font-size:18px;margin-left:10px;color:var(--gold,#D4A800)">
        ₱{{ number_format($ppmps->sum(fn($i) => $i->quantity * $i->estimated_cost), 2) }}
    </span>
</div>

@endif

@endsection