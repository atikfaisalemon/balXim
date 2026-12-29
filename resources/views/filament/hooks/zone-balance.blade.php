@php
    $formatted = $balance !== null
        ? ($balance < 0 ? '-' : '').number_format(abs($balance), 2)
        : null;
@endphp

<div wire:poll.15s>
    @isset($balance)
        <span
            title="Balance with Main"
            @class([
                'zone-topbar-balance',
                'zone-topbar-balance-due' => $balance < 0,
                'zone-topbar-balance-credit' => $balance > 0,
            ])
        >
            [ {{ $formatted }} ]
        </span>
    @endisset
</div>
