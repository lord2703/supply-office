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
<a href="{{ route('admin.procurement.index', $adminTab[0]) }}" class="ios-link">
    {{ $adminTab[1] }}
</a>
@endif
