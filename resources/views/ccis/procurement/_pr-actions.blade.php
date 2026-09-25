{{-- CCIS next-step button for a Purchase Request, shown inside the shared
     tracker (partials.pr-progress) only when it's CCIS's turn.
     Receives $req and $p (ItemRequest::procurementProgress()). --}}
<div style="margin-top:6px">
@switch($p['stage'])
    @case('raise_po')
        <a href="{{ route('ccis.procurement.index', 'purchase-orders') }}?from={{ $req->id }}" class="ccis-btn ccis-btn-primary ccis-btn-sm">
            <i class="fas fa-file-contract"></i> Raise PO
        </a>
        @break
    @case('confirm_delivery')
        <form method="POST" action="{{ route('ccis.procurement.po.generate-iar', $p['po']->id) }}"
              onsubmit="return confirm('Confirm this delivery arrived? The Supply Office will inspect it next.')">
            @csrf
            <button type="submit" class="ccis-btn ccis-btn-primary ccis-btn-sm"><i class="fas fa-truck"></i> Confirm Delivery</button>
        </form>
        @break
    @case('request_ris')
        <form method="POST" action="{{ route('ccis.procurement.iar.request-ris', $p['iar']->id) }}">
            @csrf
            <button type="submit" class="ccis-btn ccis-btn-primary ccis-btn-sm"><i class="fas fa-dolly"></i> Request Issue (RIS)</button>
        </form>
        @break
    @case('confirm_receipt')
        <form method="POST" action="{{ route('ccis.procurement.ris.confirm-received', $p['ris']->id) }}"
              onsubmit="return confirm('Confirm you received the items? They will be added to My Inventory.')">
            @csrf
            <button type="submit" class="ccis-btn ccis-btn-primary ccis-btn-sm"><i class="fas fa-box-open"></i> Confirm Receipt</button>
        </form>
        @break
@endswitch
</div>
