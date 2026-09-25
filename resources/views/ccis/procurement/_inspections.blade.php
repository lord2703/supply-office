{{-- CCIS — Inspection (IAR) tab. Read-only: CCIS confirms a delivery
     arrived (generating the IAR); Admin does the actual inspection
     verdict — see Admin\IarController::accept/reject. --}}
<div class="ccis-stat-grid">
    <div class="ccis-stat-card blue">
        <div class="ccis-stat-icon"><i class="fas fa-clipboard-list"></i></div>
        <div><div class="ccis-stat-label">Total</div><div class="ccis-stat-value">{{ $totalIar }}</div></div>
    </div>
    <div class="ccis-stat-card amber">
        <div class="ccis-stat-icon"><i class="fas fa-magnifying-glass"></i></div>
        <div><div class="ccis-stat-label">For Inspection</div><div class="ccis-stat-value">{{ $forInspection }}</div></div>
    </div>
    <div class="ccis-stat-card green">
        <div class="ccis-stat-icon"><i class="fas fa-circle-check"></i></div>
        <div><div class="ccis-stat-label">Accepted</div><div class="ccis-stat-value">{{ $accepted }}</div></div>
    </div>
    <div class="ccis-stat-card red">
        <div class="ccis-stat-icon"><i class="fas fa-circle-xmark"></i></div>
        <div><div class="ccis-stat-label">Rejected</div><div class="ccis-stat-value">{{ $rejected }}</div></div>
    </div>
</div>

@if($awaitingConfirmation->count())
<div class="ccis-card" style="border-color:#FCD34D;background:#FFFBEB">
    <div class="ccis-card-title" style="margin-bottom:14px">
        <i class="fas fa-truck" style="color:#B45309"></i> Delivered — Confirm to Start Inspection
    </div>
    @foreach($awaitingConfirmation as $po)
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 0;border-bottom:1px solid #FDE68A">
        <div>
            <div style="font-weight:700">PO-{{ str_pad($po->id, 4, '0', STR_PAD_LEFT) }} — {{ $po->item_description }}</div>
            <div style="font-size:12px;color:var(--ccis-muted)">{{ $po->quantity }} {{ $po->unit }} · delivered {{ $po->delivered_at?->format('M d, Y') }}</div>
        </div>
        <form method="POST" action="{{ route('ccis.procurement.po.generate-iar', $po->id) }}"
              data-confirm="Confirm PO-{{ str_pad($po->id, 4, '0', STR_PAD_LEFT) }} arrived? The Supply Office will inspect it next."
              data-confirm-title="Confirm Delivery" data-confirm-ok="Confirm Delivery" data-confirm-variant="success">
            @csrf
            <button type="submit" class="ccis-btn ccis-btn-primary"><i class="fas fa-check"></i> Confirm Delivery</button>
        </form>
    </div>
    @endforeach
</div>
@endif

<div class="ccis-card">
    <div class="ccis-card-title" style="margin-bottom:14px"><i class="fas fa-clipboard-check"></i> Inspection Records</div>
    <div class="ccis-table-wrapper">
        <table class="ccis-table">
            <thead>
                <tr><th>IAR No.</th><th>PO No.</th><th>Item</th><th>Qty Delivered</th><th>Qty Accepted</th><th>Status</th><th>Inspected By</th><th>Action</th></tr>
            </thead>
            <tbody>
                @forelse($iars as $iar)
                <tr>
                    <td>IAR-{{ str_pad($iar->id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td>{{ $iar->purchase_order_id ? 'PO-' . str_pad($iar->purchase_order_id, 4, '0', STR_PAD_LEFT) : '—' }}</td>
                    <td style="font-weight:600">
                        {{ $iar->item_description }}
                        @if($iar->status === 'rejected' && $iar->remarks)
                        <div style="font-size:11.5px;color:#DC2626;margin-top:3px">{{ $iar->remarks }}</div>
                        @endif
                    </td>
                    <td>{{ $iar->quantity_delivered }}</td>
                    <td>{{ $iar->quantity_accepted ?? '—' }}</td>
                    <td>
                        @php
                            $iarStatusClass = match($iar->status) {
                                'accepted' => 'approved',
                                'rejected' => 'disapproved',
                                'partial'  => 'partial_offered',
                                default    => 'pending',
                            };
                        @endphp
                        <span class="ccis-status {{ $iarStatusClass }}">{{ ucfirst(str_replace('_',' ', $iar->status)) }}</span>
                    </td>
                    <td>{{ $iar->inspector->name ?? '—' }}</td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
                        {{-- Accepted → next step is issuing it to CCIS (RIS) --}}
                        @if($iar->isAccepted() && !$iar->activeRis())
                        <form method="POST" action="{{ route('ccis.procurement.iar.request-ris', $iar->id) }}"
                  data-confirm="Ask the Supply Office to issue these items to you?" data-confirm-title="Request Issue (RIS)" data-confirm-ok="Request Issue" data-confirm-variant="primary">
                            @csrf
                            <button type="submit" class="ccis-btn ccis-btn-primary ccis-btn-sm"><i class="fas fa-dolly"></i> Request Issue (RIS)</button>
                        </form>
                        @elseif($iarRis = $iar->activeRis())
                        <a href="{{ route('ccis.procurement.index', 'requisitions') }}" style="font-size:11.5px;font-weight:600;color:#1D4ED8">
                            {{ $iarRis->ris_no }} · {{ $iarRis->received_at ? 'Received' : ucfirst($iarRis->status) }}
                        </a>
                        @endif
                        <a href="{{ route('ccis.procurement.iar.print', $iar->id) }}" target="_blank" class="ccis-btn ccis-btn-ghost ccis-btn-sm" title="Print IAR">
                            <i class="fas fa-print"></i>
                        </a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="ccis-empty-row"><i class="fas fa-clipboard-check"></i> No inspection records yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($iars->hasPages())
    <div class="ccis-pagination">{{ $iars->links() }}</div>
    @endif
</div>