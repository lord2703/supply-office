{{-- PPMP tab: the plans CCIS submitted, with the form of the one that is open. --}}
@use('App\Models\Ppmp')
<div class="section-card">
    <div class="section-header">
        <div class="section-title-row">
            <i class="fas fa-calendar-check"></i>
            <h3>Project Procurement Management Plans (PPMP)</h3>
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

    <div class="table-wrapper" style="overflow-x:auto">
        <table class="excel-table">
            <thead>
                <tr><th>PPMP No.</th><th>Fiscal Year</th><th>Unit</th><th>Type</th><th>Items</th><th>Total Budget</th><th>Submitted</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                @forelse($ppmps as $plan)
                <tr class="{{ $plan->is($open) ? 'ppmp-row-open' : '' }}">
                    <td>No. {{ $plan->number }}</td>
                    <td>{{ $plan->fiscal_year }}</td>
                    <td>{{ $plan->end_user }}</td>
                    <td>{{ Ppmp::TYPES[$plan->type] }}</td>
                    <td>{{ $plan->items->count() }}</td>
                    <td>₱{{ number_format($plan->total_budget, 2) }}</td>
                    <td>{{ $plan->submitted_at?->format('M d, Y') }}</td>
                    <td><span class="ppmp-status {{ $plan->status }}">{{ $plan->status_label }}</span></td>
                    <td>
                        <div>
                            <a href="{{ route('admin.procurement.index', ['tab' => 'ppmp', 'ppmp' => $plan->id]) }}" class="icon-act" title="Open" aria-label="Open {{ $plan->ppmp_no }}"><i class="fas fa-eye"></i></a>
                            <a href="{{ route('admin.ppmp.print', $plan) }}" target="_blank" class="icon-act" title="Print" aria-label="Print {{ $plan->ppmp_no }}"><i class="fas fa-print"></i></a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" style="text-align:center;padding:36px;color:#64748b">CCIS has not submitted a PPMP yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($open)
<div class="section-card">
    <div class="section-header">
        <div class="section-title-row">
            <h3>{{ $open->ppmp_no }}</h3>
            <span class="ppmp-status {{ $open->status }}">{{ $open->status_label }}</span>
        </div>
        <div class="ppmp-bar">
            <a href="{{ route('admin.ppmp.print', $open) }}" target="_blank" class="ad-btn ad-btn-ghost"><i class="fas fa-print"></i> Print</a>
            @if($open->status === 'submitted')
            <button type="button" class="ad-btn ad-btn-ghost" onclick="document.getElementById('ppmpReturnModal').style.display='flex';document.getElementById('ppmpReturnRemarks').focus()">
                <i class="fas fa-rotate-left"></i> Return to CCIS
            </button>
            <form method="POST" action="{{ route('admin.ppmp.approve', $open) }}"
                  data-confirm="Approve {{ $open->ppmp_no }}? CCIS will be notified." data-confirm-title="Approve PPMP" data-confirm-ok="Approve" data-confirm-variant="success">
                @csrf
                <button type="submit" class="btn-add"><i class="fas fa-check"></i> Approve</button>
            </form>
            @endif
        </div>
    </div>

    @if($open->status === 'returned')
    <div class="ppmp-note returned"><strong>Returned to CCIS:</strong> {{ $open->review_remarks }}</div>
    @elseif($open->status === 'approved')
    <div class="ppmp-note">Approved{{ $open->reviewer ? ' by ' . $open->reviewer->name : '' }} on {{ $open->reviewed_at?->format('M d, Y') }}.</div>
    @endif

    <div class="ppmp-paper">
        @include('partials.ppmp-title', ['ppmp' => $open])
        @include('partials.ppmp-sheet', ['ppmp' => $open])
    </div>
</div>

{{-- Return modal (what to correct is required) --}}
@if($open->status === 'submitted')
<div class="ad-modal" id="ppmpReturnModal">
    <div class="ad-modal-card">
        <div class="ad-modal-head">
            <span><i class="fas fa-rotate-left"></i> Return {{ $open->ppmp_no }}</span>
            <button type="button" class="ad-btn ad-btn-ghost" onclick="document.getElementById('ppmpReturnModal').style.display='none'" title="Close"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('admin.ppmp.return', $open) }}">
            @csrf
            <div class="ad-modal-body">
                <label for="ppmpReturnRemarks" style="display:block;margin-bottom:6px;font-weight:600">What should CCIS correct? <span style="color:#DC2626">*</span></label>
                <textarea name="remarks" id="ppmpReturnRemarks" class="ad-textarea" required minlength="5" maxlength="1000" placeholder="CCIS will see this."></textarea>
            </div>
            <div class="ad-modal-foot">
                <button type="button" class="ad-btn ad-btn-ghost" onclick="document.getElementById('ppmpReturnModal').style.display='none'">Cancel</button>
                <button type="submit" class="ad-btn ad-btn-danger"><i class="fas fa-rotate-left"></i> Return to CCIS</button>
            </div>
        </form>
    </div>
</div>
@endif
@endif
