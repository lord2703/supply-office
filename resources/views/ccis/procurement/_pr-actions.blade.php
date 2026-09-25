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
              data-confirm="Confirm PO-{{ str_pad($p['po']->id, 4, '0', STR_PAD_LEFT) }} arrived? The Supply Office will inspect it next."
              data-confirm-title="Confirm Delivery" data-confirm-ok="Confirm Delivery" data-confirm-variant="success">
            @csrf
            <button type="submit" class="ccis-btn ccis-btn-primary ccis-btn-sm"><i class="fas fa-truck"></i> Confirm Delivery</button>
        </form>
        @break
    @case('request_ris')
        <form method="POST" action="{{ route('ccis.procurement.iar.request-ris', $p['iar']->id) }}"
                  data-confirm="Ask the Supply Office to issue these items to you?" data-confirm-title="Request Issue (RIS)" data-confirm-ok="Request Issue" data-confirm-variant="primary">
            @csrf
            <button type="submit" class="ccis-btn ccis-btn-primary ccis-btn-sm"><i class="fas fa-dolly"></i> Request Issue (RIS)</button>
        </form>
        @break
    @case('confirm_receipt')
        <form method="POST" action="{{ route('ccis.procurement.ris.confirm-received', $p['ris']->id) }}"
              data-confirm="Confirm you received the items? They will be added to My Inventory and {{ $req->pr_no }} will be completed."
              data-confirm-title="Confirm Receipt" data-confirm-ok="Confirm Receipt" data-confirm-variant="success">
            @csrf
            <button type="submit" class="ccis-btn ccis-btn-primary ccis-btn-sm"><i class="fas fa-box-open"></i> Confirm Receipt</button>
        </form>
        @break
@endswitch
</div>
