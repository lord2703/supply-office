{{-- Title of the PPMP form. Needs $ppmp. --}}
<div class="ppmp-title">
    <div>UNIVERSITY OF ANTIQUE</div>
    <div>PROJECT PROCUREMENT MANAGEMENT PLAN (PPMP) NO. {{ $ppmp->number }}</div>
    <div class="ppmp-type">
        @foreach(\App\Models\Ppmp::TYPES as $key => $label)
        <span><i class="ppmp-check">{{ $ppmp->type === $key ? '✓' : '' }}</i> {{ mb_strtoupper($label) }}</span>
        @endforeach
    </div>
</div>
