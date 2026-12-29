@php
    $zone = auth()->user()?->operatorZone();
@endphp

@if ($zone)
    <style data-zone-topbar-styles>
        .fi-topbar:has(.zone-topbar-account) {
            height: 64px !important;
        }

        .fi-topbar nav:has(> .zone-topbar-account) {
            min-height: 4rem;
            height: 100%;
            gap: 0.75rem;
            padding: 0 clamp(0.625rem, 2vw, 1.5rem);
        }

        .fi-topbar nav:has(> .zone-topbar-account) > :is(.fi-topbar-open-sidebar-btn, .fi-topbar-close-sidebar-btn) {
            order: -1;
            flex-shrink: 0;
        }

        .zone-topbar-account {
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            min-width: 0;
            white-space: nowrap;
        }

        .zone-topbar-arrow {
            color: #fd7e14;
            font-size: 1rem;
            font-weight: 700;
            line-height: 1;
            flex-shrink: 0;
        }

        .zone-topbar-identity {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            min-width: 0;
            font-size: 0.95rem;
            line-height: 1.25;
        }

        .zone-topbar-sdt {
            color: #adb5bd;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
            flex-shrink: 0;
        }

        .zone-topbar-name {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: #ffffff;
            font-weight: 700;
            letter-spacing: 0.01em;
        }

        .zone-topbar-balance {
            display: inline-flex;
            align-items: center;
            margin: 0;
            padding: 0.22rem 0.6rem;
            border-radius: 4px;
            background-color: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.14);
            font-size: 0.94rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            line-height: 1.25;
            white-space: nowrap;
            color: #f8fafc;
        }

        .zone-topbar-balance-credit {
            color: #4ade80;
            border-color: rgba(74, 222, 128, 0.35);
            background-color: rgba(74, 222, 128, 0.08);
        }

        .zone-topbar-balance-due {
            color: #ff6b6b;
            border-color: rgba(255, 107, 107, 0.4);
            background-color: rgba(255, 107, 107, 0.1);
        }

        @media (max-width: 767px) {
            .fi-topbar:has(.zone-topbar-account) {
                height: auto !important;
            }

            .zone-topbar-account {
                flex-wrap: wrap;
                gap: 0.25rem 0.5rem;
                padding: 0.35rem 0;
            }

            .zone-topbar-arrow {
                display: none;
            }

            .zone-topbar-identity,
            .zone-topbar-balance {
                font-size: 0.84rem;
            }
        }
    </style>

    <div class="zone-topbar-account" role="group" aria-label="Zone account">
        <span class="zone-topbar-arrow" aria-hidden="true">➔</span>
        <div class="zone-topbar-identity">
            @if (filled($zone->sdt_id))
                <span class="zone-topbar-sdt">( {{ $zone->sdt_id }} )</span>
            @endif
            <strong class="zone-topbar-name" title="{{ $zone->name }}">{{ $zone->name }}</strong>
        </div>
        @livewire(\App\Filament\Widgets\ZoneBalance::class)
    </div>
@endif
