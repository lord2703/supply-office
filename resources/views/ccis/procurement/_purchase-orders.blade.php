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
                <tr><th>PO No.</th><th>Item</th><th>Qty</th><th>Status</th><th>Date</th><th>Action</th></tr>
            </thead>
            <tbody>
                @forelse($pos as $po)
                <tr>
                    <td>PO-{{ str_pad($po->id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td style="font-weight:600">
                        {{ $po->item_description }}
                        @if($po->status === 'rejected' && $po->review_remarks)
                        <div style="font-size:11.5px;color:#DC2626;margin-top:3px">{{ $po->review_remarks }}</div>
                        @endif
                    </td>
                    <td>{{ $po->quantity }} {{ $po->unit }}</td>
                    <td>
                        @php
                            $poStatusClass = match($po->status) {
                                'approved','processing' => 'reviewing',
                                'delivered'             => 'approved',
                                'rejected','cancelled'   => 'disapproved',
                                default                 => 'pending',
                            };
                        @endphp
                        <span class="ccis-status {{ $poStatusClass }}">{{ ucfirst($po->status) }}</span>
                    </td>
                    <td>{{ $po->created_at->format('M d, Y') }}</td>
                    <td>
                        @if(in_array($po->status, ['approved','processing','delivered']))
                        <a href="{{ route('admin.po.print', $po->id) }}" target="_blank" class="ccis-btn ccis-btn-ghost ccis-btn-sm">
                            <i class="fas fa-print"></i>
                        </a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="ccis-empty-row"><i class="fas fa-file-contract"></i> No purchase orders yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($pos->hasPages())
    <div class="ccis-pagination">{{ $pos->links() }}</div>
    @endif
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
                @if($availablePrs->count())
                <div class="ccis-form-group">
                    <label>Based on an approved PR (optional)</label>
                    <select name="purchase_request_id" id="poFromPr">
                        <option value="">— None, enter details manually —</option>
                        @foreach($availablePrs as $apr)
                        <option value="{{ $apr->id }}"
                                data-desc="{{ $apr->item_description }}" data-cat="{{ $apr->category }}"
                                data-unit="{{ $apr->unit }}" data-qty="{{ $apr->quantity }}">
                            PR-{{ str_pad($apr->id, 4, '0', STR_PAD_LEFT) }} — {{ $apr->item_description }}
                        </option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="ccis-form-group">
                    <label>Item / Description <span class="ccis-req">*</span></label>
                    <input type="text" name="item_description" id="poItemDesc" required placeholder="e.g., Printer, Bond Paper A4">
                </div>
                <div class="ccis-form-row">
                    <div class="ccis-form-group">
                        <label>Category <span class="ccis-req">*</span></label>
                        <select name="category" id="poCategory" required>
                            <option value="">Select...</option>
                            <option value="Stationery">Stationery</option>
                            <option value="Furniture">Furniture</option>
                            <option value="Cleaning">Cleaning</option>
                            <option value="Electronics">Electronics</option>
                            <option value="Others">Others</option>
                        </select>
                    </div>
                    <div class="ccis-form-group">
                        <label>Unit <span class="ccis-req">*</span></label>
                        <select name="unit" id="poUnit" required>
                            <option value="">Select...</option>
                            <option value="pcs">pcs</option>
                            <option value="reams">reams</option>
                            <option value="boxes">boxes</option>
                            <option value="sets">sets</option>
                            <option value="units">units</option>
                            <option value="liters">liters</option>
                            <option value="bottles">bottles</option>
                            <option value="packs">packs</option>
                        </select>
                    </div>
                </div>
                <div class="ccis-form-group">
                    <label>Quantity <span class="ccis-req">*</span></label>
                    <input type="number" name="quantity" id="poQty" min="1" required>
                </div>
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
                <button type="submit" class="ccis-btn ccis-btn-primary"><i class="fas fa-paper-plane"></i> Submit for Review</button>
            </div>
        </form>
    </div>
</div>