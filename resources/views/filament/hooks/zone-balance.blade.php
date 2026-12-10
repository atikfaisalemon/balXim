@php
    $balanceSign = match (true) {
        $balance < 0 => '−',
        $balance > 0 => '+',
        default => '',
    };
@endphp

<div>
    @isset($balance)
    <dl @class([
        'zone-topbar-balance',
        'zone-topbar-balance-due' => $balance < 0,
        'zone-topbar-balance-credit' => $balance > 0,
    ])>
        <dt>Balance with Main</dt>
        <dd>{{ $balanceSign }}৳{{ number_format(abs($balance), 2) }}</dd>
    </dl>
    @endisset
</div>
