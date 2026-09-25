{{-- CCIS — Requisition (RIS) tab --}}
<div class="ccis-stat-grid">
    <div class="ccis-stat-card blue">
        <div class="ccis-stat-icon"><i class="fas fa-file-signature"></i></div>
        <div><div class="ccis-stat-label">Total</div><div class="ccis-stat-value">{{ $totalRis }}</div></div>
    </div>
    <div class="ccis-stat-card amber">
        <div class="ccis-stat-icon"><i class="fas fa-clock"></i></div>
        <div><div class="ccis-stat-label">Pending</div><div class="ccis-stat-value">{{ $pending }}</div></div>
    </div>
    <div class="ccis-stat-card green">
        <div class="ccis-stat-icon"><i class="fas fa-box-open"></i></div>
        <div><div class="ccis-stat-label">Issued</div><div class="ccis-stat-value">{{ $issued }}</div></div>
    </div>
    <div class="ccis-stat-card red">
        <div class="ccis-stat-icon"><i class="fas fa-circle-xmark"></i></div>
        <div><div class="ccis-stat-label">Denied</div><div class="ccis-stat-value">{{ $denied }}</div></div>
    </div>
</div>

<div class="ccis-card">
    <div class="ccis-card-header">
        <div class="ccis-card-title"><i class="fas fa-file-signature"></i> My Requisitions</div>
        <button type="button" class="ccis-btn ccis-btn-primary" onclick="document.getElementById('newRisModal').style.display='flex'">
            <i class="fas fa-plus"></i> New Requisition
        </button>
    </div>

    <div class="ccis-table-wrapper">
        <table class="ccis-table">
            <thead>
                <tr><th>RIS No.</th><th>Item</th><th>Qty Requested</th><th>Qty Issued</th><th>Status</th><th>Date</th><th>Action</th></tr>
            </thead>
            <tbody>
                @forelse($ris as $r)
                <tr>
                    <td>RIS-{{ str_pad($r->id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td style="font-weight:600">
                        {{ $r->inventoryItem->name ?? '—' }}
                        @if($r->itemRequest)
                        <div style="font-size:11.5px;color:var(--ccis-muted);font-weight:500">for {{ $r->itemRequest->pr_no }}</div>
                        @endif
                    </td>
                    <td>{{ $r->quantity_requested }}</td>
                    <td>{{ $r->quantity_issued ?? '—' }}</td>
                    <td>
                        <span class="ccis-status {{ $r->status === 'issued' ? 'approved' : ($r->status === 'denied' ? 'disapproved' : 'pending') }}">
                            {{ $r->received_at ? 'Received' : ucfirst($r->status) }}
                        </span>
                        @if($r->received_at)
                        <div style="font-size:11px;color:var(--ccis-muted);margin-top:2px">{{ $r->received_at->format('M d, Y') }}</div>
                        @endif
                    </td>
                    <td>{{ $r->created_at->format('M d, Y') }}</td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
                        {{-- Issued → CCIS confirms physical receipt (credits My Inventory) --}}
                        @if($r->isAwaitingReceipt())
                        <form method="POST" action="{{ route('ccis.procurement.ris.confirm-received', $r->id) }}"
                              data-confirm="Confirm you received {{ $r->ris_no }}? The items will be added to My Inventory."
                              data-confirm-title="Confirm Receipt" data-confirm-ok="Confirm Receipt" data-confirm-variant="success">
                            @csrf
                            <button type="submit" class="ccis-btn ccis-btn-primary ccis-btn-sm"><i class="fas fa-box-open"></i> Confirm Receipt</button>
                        </form>
                        @endif
                        @if($r->status === 'issued')
                        <a href="{{ route('ccis.procurement.ris.print', $r->id) }}" target="_blank" class="ccis-btn ccis-btn-ghost ccis-btn-sm" title="Print RIS">
                            <i class="fas fa-print"></i>
                        </a>
                        @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="ccis-empty-row"><i class="fas fa-file-signature"></i> No requisitions yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($ris->hasPages())
    <div class="ccis-pagination">{{ $ris->links() }}</div>
    @endif
</div>

{{-- New Requisition Modal --}}
<div class="ccis-modal" id="newRisModal" style="display:none">
    <div class="ccis-modal-card" style="max-width:480px">
        <div class="ccis-modal-header">
            <span><i class="fas fa-file-signature"></i> New Requisition</span>
            <button type="button" class="ccis-modal-close" onclick="document.getElementById('newRisModal').style.display='none'"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('ccis.procurement.ris.store') }}">
            @csrf
            <div class="ccis-modal-body">
                <div class="ccis-form-group">
                    <label>Item <span class="ccis-req">*</span></label>
                    <select name="inventory_item_id" id="risItem" required>
                        <option value="">Select item...</option>
                        @foreach($items as $item)
                        <option value="{{ $item->id }}" data-stock="{{ $item->quantity }}" data-unit="{{ $item->unit }}">
                            {{ $item->name }} ({{ $item->quantity }} {{ $item->unit }} available)
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="ccis-form-group">
                    <label>Available Stock</label>
                    <input type="text" id="risAvailableStock" readonly placeholder="Select item first" style="background:#F1F5F9">
                </div>
                <div class="ccis-form-group">
                    <label>Quantity Requested <span class="ccis-req">*</span></label>
                    <input type="number" name="quantity_requested" id="risQty" min="1" required>
                </div>
                <div class="ccis-form-group">
                    <label>Purpose <span class="ccis-req">*</span></label>
                    <textarea name="purpose" rows="2" required placeholder="Purpose of requisition..."></textarea>
                </div>
                <div class="ccis-form-group">
                    <label>Remarks</label>
                    <textarea name="remarks" rows="2" placeholder="Optional notes..."></textarea>
                </div>
            </div>
            <div class="ccis-modal-footer">
                <button type="button" class="ccis-btn ccis-btn-ghost" onclick="document.getElementById('newRisModal').style.display='none'">Cancel</button>
                <button type="submit" class="ccis-btn ccis-btn-primary"><i class="fas fa-paper-plane"></i> Submit</button>
            </div>
        </form>
    </div>
</div>