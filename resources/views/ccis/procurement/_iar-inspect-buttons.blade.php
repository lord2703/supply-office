{{-- Accept and reject buttons for a delivery waiting for inspection. --}}
@php $icons = $iconsOnly ?? false; @endphp
<div class="ccis-row-actions">
    <button type="button" class="{{ $icons ? 'icon-act' : 'ccis-btn ccis-btn-primary ccis-btn-sm' }}" title="Accept" aria-label="Accept"
            onclick="openIarAccept(this)"
            data-url="{{ route('ccis.procurement.iar.accept', $iar->id) }}"
            data-no="{{ $iar->iar_no }}" data-item="{{ $iar->item_description }}"
            data-qty="{{ $iar->quantity_delivered }}" data-unit="{{ $iar->purchaseOrder->unit ?? '' }}">
        <i class="fas fa-check"></i>{{ $icons ? '' : 'Accept' }}
    </button>
    <button type="button" class="{{ $icons ? 'icon-act' : 'ccis-btn ccis-btn-danger ccis-btn-sm' }}" title="Reject" aria-label="Reject"
            onclick="openIarReject(this)"
            data-url="{{ route('ccis.procurement.iar.reject', $iar->id) }}"
            data-no="{{ $iar->iar_no }}" data-item="{{ $iar->item_description }}">
        <i class="fas fa-xmark"></i>{{ $icons ? '' : 'Reject' }}
    </button>
</div>
