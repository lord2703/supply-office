{{-- Admin next-step link for a Purchase Request, shown inside the shared
     tracker (partials.pr-progress) only when it's the Supply Office's turn.
     Approve/Disapprove for a pending PR are in the row's Actions column, so
     this only points to the tab where the PO / IAR / RIS step is done.
     Receives $req and $p (ItemRequest::procurementProgress()). --}}
@php
    $adminTab = match($p['stage']) {
        'po_review', 'po_delivery' => ['purchase-orders', 'Open Purchase Order'],
        'redelivery'               => ['inspections', 'Redeliver (IAR)'],
        'ris_review'               => ['requisitions', 'Open Requisition'],
        default                    => null,
    };
@endphp
@if($adminTab)
<a href="{{ route('admin.procurement.index', $adminTab[0]) }}"
   style="display:inline-block;margin-top:5px;font-size:11.5px;font-weight:700;color:#D9622B">
    {{ $adminTab[1] }} <i class="fas fa-arrow-right"></i>
</a>
@endif
