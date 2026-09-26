{{-- Accept / Reject buttons for an IAR waiting on CCIS inspection.
     They open the modals at the bottom of _inspections (ccis/procurement.js). --}}
<div style="display:flex;gap:6px;flex-wrap:wrap">
    <button type="button" class="ccis-btn ccis-btn-primary ccis-btn-sm"
            onclick="openIarAccept(this)"
            data-url="{{ route('ccis.procurement.iar.accept', $iar->id) }}"
            data-no="{{ $iar->iar_no }}" data-item="{{ $iar->item_description }}"
            data-qty="{{ $iar->quantity_delivered }}" data-unit="{{ $iar->purchaseOrder->unit ?? '' }}">
        <i class="fas fa-check"></i> Accept
    </button>
    <button type="button" class="ccis-btn ccis-btn-danger ccis-btn-sm"
            onclick="openIarReject(this)"
            data-url="{{ route('ccis.procurement.iar.reject', $iar->id) }}"
            data-no="{{ $iar->iar_no }}" data-item="{{ $iar->item_description }}">
        <i class="fas fa-xmark"></i> Reject
    </button>
</div>
