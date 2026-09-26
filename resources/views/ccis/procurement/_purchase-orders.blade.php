{{-- CCIS — Purchase Order tab --}}
<div class="ccis-stat-grid">
    <div class="ccis-stat-card blue">
        <div class="ccis-stat-icon"><i class="fas fa-file-contract"></i></div>
        <div><div class="ccis-stat-label">Total</div><div class="ccis-stat-value">{{ $totalPo }}</div></div>
    </div>
    <div class="ccis-stat-card amber">
        <div class="ccis-stat-icon"><i class="fas fa-clock"></i></div>
        <div><div class="ccis-stat-label">Pending Review</div><div class="ccis-stat-value">{{ $pending }}</div></div>
    </div>
    <div class="ccis-stat-card blue">
        <div class="ccis-stat-icon"><i class="fas fa-gear"></i></div>
        <div><div class="ccis-stat-label">Processing</div><div class="ccis-stat-value">{{ $processing }}</div></div>
    </div>
    <div class="ccis-stat-card green">
        <div class="ccis-stat-icon"><i class="fas fa-truck"></i></div>
        <div><div class="ccis-stat-label">Delivered</div><div class="ccis-stat-value">{{ $delivered }}</div></div>
    </div>
</div>

<div class="ccis-card">
    <div class="ccis-card-header">
        <div class="ccis-card-title"><i class="fas fa-file-contract"></i> My Purchase Orders</div>
        <button type="button" class="ccis-btn ccis-btn-primary" onclick="document.getElementById('newPoModal').style.display='flex'">
            <i class="fas fa-plus"></i> New Purchase Order
        </button>
    </div>

    <div class="ccis-table-wrapper">
        <table class="ccis-table">
            <thead>
                <tr><th>PO No.</th><th>Item</th><th>Qty</th><th>Total Cost</th><th>Status</th><th>Progress</th><th>Date</th><th>Action</th></tr>
            </thead>
            <tbody>
                @forelse($pos as $po)
                @php
                    $poStatusClass = match($po->status) {
                        'approved','processing' => 'reviewing',
                        'delivered'             => 'approved',
                        'rejected','cancelled'  => 'disapproved',
                        default                 => 'pending',
                    };

                    // How far along the Supply Office has moved this PO —
                    // Submitted → Approved → Processing → Delivered → Inspected.
                    $poInspected = $po->iar && $po->iar->isAccepted();
                    $poReached = match(true) {
                        $poInspected                  => 4,
                        $po->status === 'delivered'   => 3,
                        $po->status === 'processing'  => 2,
                        $po->status === 'approved'    => 1,
                        default                       => 0,
                    };
                    $poSteps = [
                        ['Submitted',  $po->created_at],
                        ['Approved',   $po->approved_at],
                        ['Processing', $po->processing_at],
                        ['Delivered',  $po->delivered_at],
                        ['Inspected',  $po->iar?->inspected_at],
                    ];
                @endphp
                <tr>
                    <td>PO-{{ str_pad($po->id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td style="font-weight:600">
                        {{ $po->item_description }}
                        @if($po->itemRequest)
                        <div style="font-size:11.5px;color:var(--ccis-muted);font-weight:500">from {{ $po->itemRequest->pr_no }}</div>
                        @endif
                        @if($po->status === 'rejected' && $po->review_remarks)
                        <div style="font-size:11.5px;color:#DC2626;margin-top:3px">{{ $po->review_remarks }}</div>
                        @endif
                    </td>
                    <td>{{ $po->quantity }} {{ $po->unit }}</td>
                    <td>{{ $po->total_cost > 0 ? '₱' . number_format($po->total_cost, 2) : '—' }}</td>
                    <td><span class="ccis-status {{ $poStatusClass }}">{{ ucfirst($po->status) }}</span></td>
                    <td>
                        @if(in_array($po->status, ['rejected', 'cancelled']))
                            <span class="po-track-stopped"><i class="fas fa-ban"></i> Stopped — {{ $po->status }}</span>
                        @else
                            <div class="po-track">
                                @foreach($poSteps as $i => [$label, $at])
                                <div class="po-track-step {{ $i <= $poReached ? 'done' : ($i === $poReached + 1 ? 'current' : '') }}"
                                     title="{{ $label }}{{ $at ? ' — ' . $at->format('M d, Y h:i A') : '' }}">
                                    <span class="po-track-dot"></span>
                                    {{ $label }}
                                </div>
                                @endforeach
                            </div>
                            @if($po->status === 'delivered' && $po->iar?->status === 'for_inspection')
                            <a href="{{ route('ccis.procurement.index', 'inspections') }}"
                               style="display:inline-block;margin-top:6px;font-size:11.5px;font-weight:600;color:#B45309">
                                <i class="fas fa-clipboard-check"></i> Delivered — inspect it now
                            </a>
                            @elseif($po->iar?->status === 'rejected')
                            <span style="display:inline-block;margin-top:6px;font-size:11.5px;font-weight:600;color:#DC2626">
                                <i class="fas fa-rotate"></i> Rejected — waiting for redelivery
                            </span>
                            @endif
                        @endif
                    </td>
                    <td>{{ $po->created_at->format('M d, Y') }}</td>
                    <td>
                        {{-- Editable only while the Supply Office hasn't reviewed it --}}
                        @if($po->status === 'pending')
                        <button type="button" class="ccis-btn ccis-btn-ghost ccis-btn-sm" title="Edit PO"
                                onclick="openEditPo(this)"
                                data-url="{{ route('ccis.procurement.po.update', $po->id) }}"
                                data-no="PO-{{ str_pad($po->id, 4, '0', STR_PAD_LEFT) }}"
                                data-item="{{ $po->item_description }} — {{ $po->quantity }} {{ $po->unit }}"
                                data-terms="{{ $po->delivery_terms }}"
                                data-remarks="{{ $po->remarks }}">
                            <i class="fas fa-pen"></i> Edit
                        </button>
                        @endif
                        @if(in_array($po->status, ['approved','processing','delivered']))
                        <a href="{{ route('ccis.procurement.po.print', $po->id) }}" target="_blank" class="ccis-btn ccis-btn-ghost ccis-btn-sm" title="Print PO">
                            <i class="fas fa-print"></i>
                        </a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="ccis-empty-row"><i class="fas fa-file-contract"></i> No purchase orders yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($pos->hasPages())
    <div class="ccis-pagination">{{ $pos->links() }}</div>
    @endif
</div>

{{-- Edit PO Modal — only delivery terms and remarks: the item, unit and
     quantity come from the Purchase Request and can't be changed here. --}}
<div class="ccis-modal" id="editPoModal" style="display:none">
    <div class="ccis-modal-card" style="max-width:480px">
        <div class="ccis-modal-header">
            <span><i class="fas fa-pen"></i> Edit <span id="editPoNo">Purchase Order</span></span>
            <button type="button" class="ccis-modal-close" onclick="document.getElementById('editPoModal').style.display='none'"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" id="editPoForm">
            @csrf
            @method('PUT')
            <div class="ccis-modal-body">
                <div class="ccis-form-group">
                    <label for="editPoItem">Item</label>
                    <input type="text" id="editPoItem" readonly style="background:#F1F5F9">
                    <p style="font-size:11.5px;color:var(--ccis-muted);margin-top:5px">
                        <i class="fas fa-circle-info"></i> The item and quantity come from the Purchase Request.
                    </p>
                </div>
                <div class="ccis-form-group">
                    <label for="editPoTerms">Delivery Terms</label>
                    <select name="delivery_terms" id="editPoTerms">
                        <option value="">Select...</option>
                        <option value="Within 30 days">Within 30 days</option>
                        <option value="Within 60 days">Within 60 days</option>
                        <option value="Upon Order">Upon Order</option>
                        <option value="As Scheduled">As Scheduled</option>
                    </select>
                </div>
                <div class="ccis-form-group">
                    <label for="editPoRemarks">Remarks</label>
                    <textarea name="remarks" id="editPoRemarks" rows="3" placeholder="Optional notes..."></textarea>
                </div>
            </div>
            <div class="ccis-modal-footer">
                <button type="button" class="ccis-btn ccis-btn-ghost" onclick="document.getElementById('editPoModal').style.display='none'">Cancel</button>
                <button type="submit" class="ccis-btn ccis-btn-primary"><i class="fas fa-floppy-disk"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>

{{-- New PO Modal --}}
<div class="ccis-modal" id="newPoModal" style="display:none">
    <div class="ccis-modal-card" style="max-width:520px">
        <div class="ccis-modal-header">
            <span><i class="fas fa-file-contract"></i> New Purchase Order</span>
            <button type="button" class="ccis-modal-close" onclick="document.getElementById('newPoModal').style.display='none'"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('ccis.procurement.po.store') }}">
            @csrf
            <div class="ccis-modal-body">
                {{-- A PO is always for an approved Purchase Request — the item
                     details come from that PR (read-only here). --}}
                @if($availablePrs->count())
                <div class="ccis-form-group">
                    <label for="poFromPr">Approved Purchase Request <span class="ccis-req">*</span></label>
                    <select name="item_request_id" id="poFromPr" required>
                        <option value="">— Select a Purchase Request —</option>
                        @foreach($availablePrs as $apr)
                        <option value="{{ $apr->id }}" {{ old('item_request_id') == $apr->id ? 'selected' : '' }}
                                data-desc="{{ $apr->item_description }}" data-cat="{{ $apr->category }}"
                                data-unit="{{ $apr->unit }}" data-qty="{{ $apr->procurementShortfall() }}">
                            {{ $apr->pr_no }} — {{ $apr->item_description }} ({{ $apr->procurementShortfall() }} {{ $apr->unit }})
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="ccis-form-group">
                    <label for="poItemDesc">Item / Description</label>
                    <input type="text" id="poItemDesc" readonly placeholder="Select a Purchase Request" style="background:#F1F5F9">
                </div>
                <div class="ccis-form-row">
                    <div class="ccis-form-group">
                        <label for="poCategory">Category</label>
                        <input type="text" id="poCategory" readonly style="background:#F1F5F9">
                    </div>
                    <div class="ccis-form-group">
                        <label for="poUnit">Unit</label>
                        <input type="text" id="poUnit" readonly style="background:#F1F5F9">
                    </div>
                </div>
                <div class="ccis-form-group">
                    <label for="poQty">Quantity</label>
                    <input type="number" id="poQty" readonly style="background:#F1F5F9">
                </div>
                @else
                <p style="font-size:12.5px;color:var(--ccis-muted);margin:0 0 14px;line-height:1.6">
                    <i class="fas fa-circle-info"></i>
                    No approved Purchase Requests are waiting for a PO. Submit a Purchase Request first —
                    once the Supply Office approves it, it appears here.
                </p>
                @endif
                <div class="ccis-form-group">
                    <label>Delivery Terms</label>
                    <select name="delivery_terms">
                        <option value="">Select...</option>
                        <option value="Within 30 days">Within 30 days</option>
                        <option value="Within 60 days">Within 60 days</option>
                        <option value="Upon Order">Upon Order</option>
                        <option value="As Scheduled">As Scheduled</option>
                    </select>
                </div>
                <div class="ccis-form-group">
                    <label>Remarks</label>
                    <textarea name="remarks" rows="2" placeholder="Optional notes..."></textarea>
                </div>
            </div>
            <div class="ccis-modal-footer">
                <button type="button" class="ccis-btn ccis-btn-ghost" onclick="document.getElementById('newPoModal').style.display='none'">Cancel</button>
                <button type="submit" class="ccis-btn ccis-btn-primary" {{ $availablePrs->count() ? '' : 'disabled' }}><i class="fas fa-paper-plane"></i> Submit for Review</button>
            </div>
        </form>
    </div>
</div>