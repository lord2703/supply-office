{{-- Supply Office's next-step button for a Purchase Request. --}}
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
