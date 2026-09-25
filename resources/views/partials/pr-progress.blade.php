{{-- Purchase Request progress tracker: PR → PO → Delivered → IAR → RIS → Received.
     Shared DISPLAY only, used by both portals — the stage logic itself lives
     in ItemRequest::procurementProgress(), so both sides always agree.

     Params:
       $req      ItemRequest with purchaseOrders.iar.requisitions loaded
       $side     'admin' | 'ccis' — whose view this is (colours, "Your turn")
       $actions  optional view name for that portal's next-step buttons,
                 rendered inside the tracker when it's $side's turn:
                   ccis.procurement._pr-actions / admin.procurement._pr-actions
                 It receives $req and $p (the procurementProgress() array).

     Inline styles on purpose: the two portals load different stylesheets. --}}
@php
    $p = $req->procurementProgress();
    $steps = ['PR', 'PO', 'Delivered', 'IAR', 'RIS', 'Received'];
    $accent = $side === 'ccis' ? '#16A34A' : '#D9622B';
    $myTurn = $p && $p['actor'] === $side;
@endphp
@if($p)
<div style="min-width:230px">
    <div style="display:flex;align-items:center;gap:3px;margin-bottom:5px" aria-label="Progress: step {{ min($p['step'] + 1, 6) }} of 6">
        @foreach($steps as $i => $label)
        @php
            $done    = $i < $p['step'];
            $current = $i === $p['step'];
        @endphp
        <span title="{{ $label }}" style="display:inline-flex;align-items:center;gap:3px;font-size:10px;font-weight:600;white-space:nowrap;
              color:{{ $done ? $accent : ($current ? '#B45309' : '#94A3B8') }}">
            <span style="width:9px;height:9px;border-radius:50%;display:inline-block;
                  background:{{ $done ? $accent : '#fff' }};
                  border:2px solid {{ $done ? $accent : ($current ? '#F59E0B' : '#CBD5E1') }}"></span>
            {{ $label }}
        </span>
        @if(!$loop->last)<span style="width:6px;height:2px;background:{{ $done ? $accent : '#E2E8F0' }}"></span>@endif
        @endforeach
    </div>

    <div style="font-size:11.5px;font-weight:600;color:{{ $p['stage'] === 'received' ? $accent : ($myTurn ? '#B45309' : '#64748B') }}">
        @if($p['stage'] === 'received')
            <i class="fas fa-circle-check"></i> Completed — received {{ $req->confirmed_received_at?->format('M d, Y') }}
        @elseif($myTurn)
            <i class="fas fa-hand-point-right"></i> Your turn: {{ $p['label'] }}
        @else
            <i class="fas fa-hourglass-half"></i> {{ $p['label'] }}
            <span style="font-weight:500;color:#94A3B8">· {{ $p['actor'] === 'admin' ? 'Supply Office' : 'CCIS' }}</span>
        @endif
    </div>

    @if($p['po'] || $p['iar'] || $p['ris'])
    <div style="font-size:10.5px;color:#94A3B8;margin-top:2px">
        {{ collect([
            $p['po']  ? 'PO-'  . str_pad($p['po']->id, 4, '0', STR_PAD_LEFT)  : null,
            $p['iar'] ? 'IAR-' . str_pad($p['iar']->id, 4, '0', STR_PAD_LEFT) : null,
            $p['ris']?->ris_no,
        ])->filter()->implode(' · ') }}
    </div>
    @endif

    {{-- Next-step action — each portal supplies its own --}}
    @if($myTurn && !empty($actions))
        @include($actions, ['req' => $req, 'p' => $p])
    @endif
</div>
@endif
