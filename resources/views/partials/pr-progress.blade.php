{{-- Purchase Request progress tracker. --}}
@php
    $p = $req->procurementProgress();
    $steps = ['PR', 'PO', 'Delivered', 'IAR', 'RIS', 'Received'];
    $myTurn = $p && $p['actor'] === $side;
@endphp
@if($p)
<div class="pr-progress">
    <ol class="pr-track" role="img" aria-label="Step {{ min($p['step'] + 1, 6) }} of 6: {{ $steps[min($p['step'], 5)] }}" @if($myTurn) title="{{ $p['todo'] }}" @endif>
        @foreach($steps as $i => $label)
        <li class="{{ $i < $p['step'] ? 'done' : ($i === $p['step'] ? 'current' : '') }}" title="{{ $label }}"></li>
        @endforeach
    </ol>

    {{-- On this side's turn the button below says what to do --}}
    @unless($myTurn)
    <div class="pr-stage {{ $p['stage'] === 'received' ? 'received' : '' }}">
        {{ $p['stage'] === 'received' ? 'Received ' . $req->confirmed_received_at?->format('M d, Y') : $p['label'] }}
    </div>
    @endunless

    {{-- Next-step action — each portal supplies its own --}}
    @if($myTurn && !empty($actions))
        @include($actions, ['req' => $req, 'p' => $p])
    @endif
</div>
@endif
