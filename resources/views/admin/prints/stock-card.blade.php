<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Stock Card — {{ $item->name }}</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/prints/print-common.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/prints/transaction-print.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/prints/stock-card.css') }}">
</head>
<body>
    <div class="header">
        <img src="{{ asset('images/ua-logo.png') }}" alt="University of Antique logo" class="print-logo">
        <h1>Stock Card</h1>
        <p>University of Antique — Tario-Lim Memorial Campus · Supply Office</p>
    </div>

    <table class="card-info">
        <tr>
            <th>Item</th><td>{{ $item->name }}</td>
            <th>Category</th><td>{{ $item->category }}</td>
        </tr>
        <tr>
            <th>Unit</th><td>{{ $item->unit }}</td>
            <th>Reorder level</th><td>{{ $item->reorder_level }}</td>
        </tr>
        <tr>
            <th>Description</th><td>{{ $item->description ?: '—' }}</td>
            <th>Balance today</th><td><strong>{{ $item->quantity }} {{ $item->unit }}</strong></td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Reference</th>
                <th>Details</th>
                <th class="num">In</th>
                <th class="num">Out</th>
                <th class="num">Balance</th>
                <th>Recorded by</th>
            </tr>
        </thead>
        <tbody>
            @if($movements->isEmpty() || $opening != 0)
            <tr class="opening">
                <td colspan="5">{{ $movements->isEmpty() ? 'No movements recorded yet' : 'Balance before the first recorded movement' }}</td>
                <td class="num">{{ $opening }}</td>
                <td></td>
            </tr>
            @endif
            @foreach($movements as $m)
            <tr>
                <td>{{ $m->created_at->format('m/d/Y h:i A') }}</td>
                <td>{{ $m->reference ?? $m->txn_no }}</td>
                <td>
                    {{ $m->source_label }}
                    @if($m->recipient) · to {{ $m->recipient }} @endif
                    @if($m->remarks && $m->source !== 'initial')<div class="sub">{{ $m->remarks }}</div>@endif
                </td>
                <td class="num">{{ $m->isStockIn() ? $m->quantity : '' }}</td>
                <td class="num">{{ $m->isStockIn() ? '' : $m->quantity }}</td>
                <td class="num"><strong>{{ $m->balance }}</strong></td>
                <td>{{ $m->processor->name ?? '—' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="signatures">
        <div><span class="line"></span>Prepared by</div>
        <div><span class="line"></span>Supply Officer</div>
    </div>
    <script>window.onload = () => window.print();</script>
</body>
</html>
