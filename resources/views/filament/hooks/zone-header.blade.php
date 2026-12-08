@php
    $zone = auth()->user()?->operatorZone();
@endphp

@if ($zone)
    <style data-zone-topbar-styles>
        .fi-topbar:has(.zone-topbar-account) {
            height: auto !important;
        }

        .fi-topbar nav:has(> .zone-topbar-account) {
            min-height: 4rem;
            height: auto;
            gap: 0.65rem;
            padding: 0.45rem clamp(0.625rem, 2.4vw, 1.75rem);
        }

        .fi-topbar nav:has(> .zone-topbar-account) > :is(.fi-topbar-open-sidebar-btn, .fi-topbar-close-sidebar-btn) {
            order: -1;
            flex-shrink: 0;
        }

        .zone-topbar-account,
        .zone-topbar-identity {
            display: flex;
            align-items: center;
            min-width: 0;
        }

        .zone-topbar-account {
            gap: clamp(0.75rem, 2vw, 1.5rem);
        }

        .zone-topbar-identity {
            gap: 0.65rem;
        }

        .zone-topbar-icon {
            width: 2.25rem;
            height: 2.25rem;
            padding: 0.5rem;
            flex: none;
            border: 1px solid #365256;
            border-radius: 0.55rem;
            background-color: #233c3f;
            color: #8de2e1;
        }

        .zone-topbar-details {
            display: grid;
            min-width: 0;
        }

        .zone-topbar-sdt {
            color: #9bbdc1;
            font-size: 0.69rem;
            font-weight: 650;
            letter-spacing: 0.045em;
        }

        .zone-topbar-name {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: #f8fafc;
            font-size: 0.95rem;
            line-height: 1.25;
        }

        .zone-topbar-balance {
            display: grid;
            gap: 0.125rem;
            flex: none;
            padding: 0.35rem 0.65rem;
            border: 1px solid #49545b;
            border-radius: 0.5rem;
            background-color: #292f34;
        }

        .zone-topbar-balance dt {
            color: #c5cdd3;
            font-size: 0.69rem;
            line-height: 1.15;
        }

        .zone-topbar-balance dd {
            color: #fff;
            font-size: 0.99rem;
            font-weight: 750;
            font-variant-numeric: tabular-nums;
            line-height: 1.2;
            white-space: nowrap;
        }

        .zone-topbar-balance-due dd {
            color: #ffd487;
        }

        .zone-topbar-balance-credit dd {
            color: #9ce5ce;
        }

        @media (max-width: 639px) {
            .fi-topbar nav:has(> .zone-topbar-account) {
                display: grid;
                grid-template-columns: auto minmax(0, 1fr) auto;
            }

            .fi-topbar nav:has(> .zone-topbar-account) > .ms-auto {
                display: contents;
            }

            .fi-topbar nav:has(> .zone-topbar-account) > :is(.fi-topbar-open-sidebar-btn, .fi-topbar-close-sidebar-btn) {
                grid-area: 1 / 1;
            }

            .fi-topbar nav:has(> .zone-topbar-account) .fi-user-menu {
                grid-area: 1 / 3;
            }

            .zone-topbar-account {
                display: grid;
                grid-area: 1 / 2;
                grid-template-columns: minmax(0, 1fr);
                gap: 0.28rem;
            }

            .zone-topbar-icon {
                display: none;
            }

            .zone-topbar-balance {
                display: flex;
                flex-wrap: wrap;
                align-items: baseline;
                gap: 0.1rem 0.5rem;
                padding: 0.25rem 0.4rem;
            }

            .fi-topbar nav:has(> .zone-topbar-account) .fi-global-search {
                grid-area: 2 / 1 / 3 / -1;
            }

            .fi-topbar nav:has(> .zone-topbar-account) .fi-global-search > div {
                width: 100%;
            }
        }
    </style>

    <div class="zone-topbar-account" role="group" aria-label="Zone account">
        <div class="zone-topbar-identity">
            <x-filament::icon icon="heroicon-o-building-office-2" class="zone-topbar-icon" width="36" height="36" aria-hidden="true" />
            <div class="zone-topbar-details">
                @if (filled($zone->sdt_id))
                    <span class="zone-topbar-sdt">SDT {{ $zone->sdt_id }}</span>
                @endif
                <strong class="zone-topbar-name" title="{{ $zone->name }}">{{ $zone->name }}</strong>
            </div>
        </div>
        @livewire(\App\Filament\Widgets\ZoneBalance::class)
    </div>
@endif
