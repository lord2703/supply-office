{{-- CCIS — Inspection (IAR) tab. The Supply Office delivers the PO to
     CCIS; CCIS inspects it here and accepts or rejects it. A rejected
     delivery comes back after the Supply Office redelivers it
     (Admin\IarController::redeliver). --}}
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

@php $toInspect = $iars->getCollection()->where('status', 'for_inspection'); @endphp
@if($toInspect->count())
<div class="ccis-card" style="border-color:#FCD34D;background:#FFFBEB">
    <div class="ccis-card-title" style="margin-bottom:6px">
        <i class="fas fa-truck-ramp-box" style="color:#B45309"></i> Delivered to You — Please Inspect
    </div>
    <p style="font-size:12.5px;color:var(--ccis-muted);margin:0 0 8px">
        Check that the items match the Purchase Order (item, quantity, condition), then accept or reject them.
    </p>
    @foreach($toInspect as $iar)
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 0;border-top:1px solid #FDE68A">
        <div>
            <div style="font-weight:700">{{ $iar->iar_no }} — {{ $iar->item_description }}</div>
            <div style="font-size:12px;color:var(--ccis-muted)">
                {{ $iar->quantity_delivered }} {{ $iar->purchaseOrder->unit ?? '' }}
                · PO-{{ str_pad($iar->purchase_order_id, 4, '0', STR_PAD_LEFT) }}
                @if($iar->redelivery_count)
                · <span style="color:#B45309;font-weight:600">Redelivered {{ $iar->redelivered_at?->format('M d, Y') }}</span>
                @endif
            </div>
            @if($iar->rejection_reason)
            <div style="font-size:11.5px;color:#DC2626;margin-top:2px">Previously rejected: {{ $iar->rejection_reason }}</div>
            @endif
        </div>
        @include('ccis.procurement._iar-inspect-buttons', ['iar' => $iar])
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
                    <td>{{ $iar->iar_no }}</td>
                    <td>{{ $iar->purchase_order_id ? 'PO-' . str_pad($iar->purchase_order_id, 4, '0', STR_PAD_LEFT) : '—' }}</td>
                    <td style="font-weight:600">
                        {{ $iar->item_description }}
                        @if($iar->rejection_reason)
                        <div style="font-size:11.5px;color:#DC2626;margin-top:3px;font-weight:500">
                            <i class="fas fa-comment"></i> {{ $iar->status === 'rejected' ? 'Rejected' : 'Previously rejected' }}: {{ $iar->rejection_reason }}
                        </div>
                        @endif
                        @if($iar->status === 'rejected')
                        <div style="font-size:11.5px;color:var(--ccis-muted);margin-top:2px;font-weight:500">Waiting for the Supply Office to redeliver</div>
                        @elseif($iar->remarks)
                        <div style="font-size:11.5px;color:var(--ccis-muted);margin-top:3px;font-weight:500">{{ $iar->remarks }}</div>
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
                        @if($iar->redelivery_count)
                        <div style="font-size:11px;color:var(--ccis-muted);margin-top:3px">Redelivered ×{{ $iar->redelivery_count }}</div>
                        @endif
                    </td>
                    <td>{{ $iar->inspector->name ?? '—' }}</td>
                    <td>
                        <div class="ccis-row-actions">
                        @if($iar->status === 'for_inspection')
                        @include('ccis.procurement._iar-inspect-buttons', ['iar' => $iar])
                        {{-- Accepted → next step is issuing it to CCIS (RIS) --}}
                        @elseif($iar->isAccepted() && !$iar->activeRis())
                        <form method="POST" action="{{ route('ccis.procurement.iar.request-ris', $iar->id) }}"
                  data-confirm="Ask the Supply Office to issue these items to you?" data-confirm-title="Request Issue (RIS)" data-confirm-ok="Request Issue" data-confirm-variant="primary">
                            @csrf
                            <button type="submit" class="ccis-btn ccis-btn-primary ccis-btn-sm"><i class="fas fa-dolly"></i> Request Issue (RIS)</button>
                        </form>
                        @elseif($iarRis = $iar->activeRis())
                        <a href="{{ route('ccis.procurement.index', 'requisitions') }}"
                           class="ccis-btn ccis-btn-sm {{ $iarRis->received_at ? 'ccis-btn-success' : 'ccis-btn-info' }}"
                           title="Open the Requisition (RIS) tab">
                            <i class="fas {{ $iarRis->received_at ? 'fa-circle-check' : 'fa-dolly' }}"></i>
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

{{-- Accept (inspection passed) --}}
<div class="ccis-modal" id="iarAcceptModal" style="display:none">
    <div class="ccis-modal-card" style="max-width:460px">
        <div class="ccis-modal-header">
            <span><i class="fas fa-clipboard-check"></i> Accept <span id="iarAcceptNo">Delivery</span></span>
            <button type="button" class="ccis-modal-close" onclick="document.getElementById('iarAcceptModal').style.display='none'"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" id="iarAcceptForm">
            @csrf
            <div class="ccis-modal-body">
                <div class="ccis-form-group">
                    <label for="iarAcceptItem">Item</label>
                    <input type="text" id="iarAcceptItem" readonly style="background:#F1F5F9">
                </div>
                <div class="ccis-form-group">
                    <label for="iarAcceptQty">Quantity accepted <span style="color:#DC2626">*</span></label>
                    <input type="number" name="quantity_accepted" id="iarAcceptQty" min="1" required>
                    <p style="font-size:11.5px;color:var(--ccis-muted);margin-top:5px">
                        <i class="fas fa-circle-info"></i> <span id="iarAcceptHint">Lower it if some items were missing — that records a partial delivery.</span>
                    </p>
                </div>
                <div class="ccis-form-group">
                    <label for="iarAcceptRemarks">Inspection remarks</label>
                    <textarea name="remarks" id="iarAcceptRemarks" rows="2" placeholder="Optional, e.g. all items in good condition"></textarea>
                </div>
            </div>
            <div class="ccis-modal-footer">
                <button type="button" class="ccis-btn ccis-btn-ghost" onclick="document.getElementById('iarAcceptModal').style.display='none'">Cancel</button>
                <button type="submit" class="ccis-btn ccis-btn-primary"><i class="fas fa-circle-check"></i> Accept Delivery</button>
            </div>
        </form>
    </div>
</div>

{{-- Reject (wrong / damaged item) --}}
<div class="ccis-modal" id="iarRejectModal" style="display:none">
    <div class="ccis-modal-card" style="max-width:460px">
        <div class="ccis-modal-header">
            <span><i class="fas fa-circle-xmark"></i> Reject <span id="iarRejectNo">Delivery</span></span>
            <button type="button" class="ccis-modal-close" onclick="document.getElementById('iarRejectModal').style.display='none'"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" id="iarRejectForm">
            @csrf
            <div class="ccis-modal-body">
                <p style="font-size:13px;color:var(--ccis-muted);margin:0 0 12px">
                    <strong id="iarRejectItem" style="color:#0F172A"></strong><br>
                    The Supply Office will be notified to bring the correct item. You'll inspect it again once it's redelivered.
                </p>
                <div class="ccis-form-group">
                    <label for="iarRejectReason">What's wrong with it? <span style="font-weight:500;color:var(--ccis-muted)">(optional)</span></label>
                    <textarea name="rejection_reason" id="iarRejectReason" rows="3" maxlength="1000"
                              placeholder="e.g. Wrong size — A4 was ordered but Legal was delivered"></textarea>
                </div>
            </div>
            <div class="ccis-modal-footer">
                <button type="button" class="ccis-btn ccis-btn-ghost" onclick="document.getElementById('iarRejectModal').style.display='none'">Cancel</button>
                <button type="submit" class="ccis-btn ccis-btn-danger"><i class="fas fa-circle-xmark"></i> Reject Delivery</button>
            </div>
        </form>
    </div>
</div>
