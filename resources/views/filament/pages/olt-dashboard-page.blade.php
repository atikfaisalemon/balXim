<x-filament-panels::page>
    <div class="olt-dashboard">
        <section class="olt-overview">
            <div class="olt-overview-inner">
                <div class="olt-overview-title">
                    <div class="olt-overview-icon">
                        <x-heroicon-o-signal class="olt-signal-icon" aria-hidden="true" />
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-lg font-semibold tracking-tight">Network overview</h2>
                        <p class="mt-1 text-sm text-slate-300">
                            @if ($lastSync)
                                Last direct SNMP sync <time datetime="{{ $lastSync->toIso8601String() }}">{{ $lastSync->format('d M Y, H:i') }}</time>
                            @else
                                Waiting for the first direct SNMP sync
                            @endif
                        </p>
                    </div>
                </div>
                <div class="olt-toolbar">
                    <div class="olt-picker">
                        <label for="dashboard-olt" class="olt-picker-label">OLT switch</label>
                        <select id="dashboard-olt" wire:model.live="oltId" class="olt-picker-select">
                            <option value="">All OLTs</option>
                            @foreach ($devices as $device)
                                <option value="{{ $device->id }}">{{ $device->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-filament::button wire:click="$refresh" wire:loading.attr="disabled" color="gray" icon="heroicon-o-arrow-path">Refresh view</x-filament::button>
                    @if ($canViewPorts && isset($links['ports']))
                        <x-filament::button tag="a" color="info" icon="heroicon-o-queue-list" :href="\App\Filament\Pages\OltPortsPage::getUrl($this->oltId ? ['olt' => $this->oltId] : [])">OLT Ports</x-filament::button>
                    @endif
                </div>
            </div>
        </section>

        <dl class="olt-metrics">
            @foreach ([
                ['Registered OLTs', $provisionedOlts, number_format($syncedOlts).' synced', 'heroicon-o-server-stack', '#0369a1'],
                ['PON Ports', $ponPorts, 'Inventory and discovery', 'heroicon-o-rectangle-group', '#0369a1'],
                ['Total ONUs', $totalOnus, 'Recorded interfaces', 'heroicon-o-circle-stack', '#4338ca'],
                ['Online ONUs', $onlineOnus, ($totalOnus ? number_format($onlineOnus / $totalOnus * 100, 1).'%' : '—').' of recorded ONUs', 'heroicon-o-check-circle', '#0f766e'],
                ['Down / LOS', $downOnus, ($totalOnus ? number_format($downOnus / $totalOnus * 100, 1).'%' : '—').' of recorded ONUs', 'heroicon-o-exclamation-triangle', '#be123c'],
            ] as [$label, $value, $detail, $icon, $tone])
                <div class="olt-metric">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="olt-metric-label">{{ $label }}</dt>
                        <span class="olt-metric-icon" style="--metric-tone: {{ $tone }}">
                            <x-dynamic-component :component="$icon" class="size-4" aria-hidden="true" />
                        </span>
                    </div>
                    <dd class="olt-metric-value">{{ number_format($value) }}</dd>
                    <dd class="olt-muted mt-1 text-xs">{{ $detail }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="olt-panel-grid">
            <x-filament::section>
                <x-slot name="heading">Optical signal distribution</x-slot>
                @php
                    $recordedReadings = array_sum(array_column($powerBands, 'count'));
                    $peak = max(1, ...array_column($powerBands, 'count'));
                @endphp
                <x-slot name="description">{{ number_format($recordedReadings) }} online ONU RX readings in dBm</x-slot>
                @if ($recordedReadings > 0)
                    <ol class="flex flex-col gap-3" aria-label="Online ONU count by RX power band">
                        @foreach ($powerBands as $band)
                            <li class="olt-band">
                                <span class="text-slate-600 dark:text-slate-300">{{ $band['label'] }}</span>
                                <span class="olt-meter olt-band-meter" aria-hidden="true">
                                    <span class="olt-meter-fill" style="width: {{ $band['count'] / $peak * 100 }}%; background-color: {{ $band['color'] }}"></span>
                                </span>
                                <span class="text-right font-semibold tabular-nums">{{ number_format($band['count']) }}</span>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="rounded-lg border border-dashed border-slate-200 px-4 py-8 text-center text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">No RX readings for online ONUs in this selection.</p>
                @endif
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">Capacity per OLT</x-slot>
                <x-slot name="description">Estimated ONU capacity from PON ports × split ratio</x-slot>
                @if (isset($links['devices']))
                    <x-slot name="headerEnd">
                        <x-filament::link :href="$links['devices']" icon="heroicon-m-arrow-top-right-on-square">Manage OLTs</x-filament::link>
                    </x-slot>
                @endif
                <ul class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse ($deviceRows as $row)
                        @php($olt = $row['olt'])
                        <li wire:key="dashboard-olt-{{ $olt->id }}" class="py-3 first:pt-0 last:pb-0">
                            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                                <div class="min-w-0">
                                    @if ($canViewPorts && isset($links['ports']))
                                        <a href="{{ \App\Filament\Pages\OltPortsPage::getUrl(['olt' => $olt->id]) }}" class="text-sm font-semibold text-primary-600 hover:underline dark:text-primary-400">{{ $olt->name }}</a>
                                    @else
                                        <span class="text-sm font-semibold">{{ $olt->name }}</span>
                                    @endif
                                    <p class="olt-muted mt-0.5 text-xs">{{ strtoupper($olt->brand) }} · {{ $olt->ip_address }} · {{ number_format($row['ports']) }} PON</p>
                                </div>
                                @if (! $olt->is_active)
                                    <x-filament::badge color="gray">Inactive</x-filament::badge>
                                @elseif ($olt->onu_sync_error)
                                    <x-filament::badge color="warning" :title="$olt->onu_sync_error">Sync issue</x-filament::badge>
                                @elseif ($olt->onu_synced_at)
                                    <x-filament::badge color="success" :title="$olt->onu_synced_at->format('d M Y, H:i')">Synced</x-filament::badge>
                                @else
                                    <x-filament::badge color="gray">{{ $row['onus'] ? 'Local records' : 'Awaiting sync' }}</x-filament::badge>
                                @endif
                            </div>
                            <div class="mt-2 flex items-center gap-3">
                                @if ($row['capacity'])
                                    <span class="olt-meter olt-capacity-meter" aria-hidden="true">
                                        <span class="olt-meter-fill olt-capacity-fill" style="width: {{ $row['utilization'] }}%"></span>
                                    </span>
                                    <span class="text-xs text-slate-600 tabular-nums dark:text-slate-300">{{ number_format($row['onus']) }} / {{ number_format($row['capacity']) }} ONUs</span>
                                @else
                                    <span class="text-xs text-slate-600 dark:text-slate-300">{{ number_format($row['onus']) }} ONUs · Split ratio unavailable</span>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="py-5 text-sm text-slate-500 dark:text-slate-400">No OLTs found for this selection.</li>
                    @endforelse
                </ul>
            </x-filament::section>
        </div>

        <div class="olt-panel-grid">
            <x-filament::section>
                <x-slot name="heading">Recent SNMP traps</x-slot>
                @if (isset($links['traps']))
                    <x-slot name="headerEnd">
                        <x-filament::link :href="$links['traps']">View traps</x-filament::link>
                    </x-slot>
                @endif
                <ul class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse ($recentTraps as $trap)
                        <li class="flex flex-wrap items-start justify-between gap-2 py-3 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold">{{ $trap->trap_type }}</p>
                                @if ($trap->info)
                                    <p class="mt-1 break-words text-sm text-slate-600 dark:text-slate-300">{{ $trap->info }}</p>
                                @endif
                                <p class="olt-muted mt-1 text-xs">{{ $trap->olt?->name ?? 'Unknown OLT' }}{{ $trap->pon_port ? ' · '.$trap->pon_port : '' }} · {{ ($trap->occurred_at ?? $trap->created_at)?->diffForHumans() }}</p>
                            </div>
                            <x-filament::badge :color="match ($trap->severity) { 'critical' => 'danger', 'warning' => 'warning', default => 'gray' }">{{ ucfirst($trap->severity ?? 'Unknown') }}</x-filament::badge>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500 dark:text-slate-400">No SNMP traps recorded for this selection.</li>
                    @endforelse
                </ul>
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">Optical color rules</x-slot>
                @if (isset($links['rules']))
                    <x-slot name="headerEnd">
                        <x-filament::link :href="$links['rules']">View rules</x-filament::link>
                    </x-slot>
                @endif
                <ul class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse ($colorRules as $rule)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2.5 first:pt-0 last:pb-0">
                            <span class="text-sm font-medium">{{ $rule->rule_name }}</span>
                            <span class="flex items-center gap-2 text-xs text-slate-500 tabular-nums dark:text-slate-400">
                                {{ number_format(min($rule->high_power, $rule->low_power), 2) }} to {{ number_format(max($rule->high_power, $rule->low_power), 2) }} dBm
                                <x-filament::badge :color="match ($rule->color_code) { 'green' => 'success', 'red' => 'danger', 'orange', 'yellow' => 'warning', default => 'gray' }">{{ ucfirst($rule->color_code ?? 'Unknown') }}</x-filament::badge>
                            </span>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500 dark:text-slate-400">No active optical color rules.</li>
                    @endforelse
                </ul>
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>

@pushOnce('styles')
    <style>
        .olt-dashboard {
            --olt-surface: #fff;
            --olt-border: #dce4ee;
            --olt-track: #eaf0f6;
            --olt-ink: #15243b;
            --olt-muted: #53657d;
            display: grid;
            gap: 1.25rem;
        }

        .dark .olt-dashboard {
            --olt-surface: #172234;
            --olt-border: #344258;
            --olt-track: #2b3850;
            --olt-ink: #edf4fc;
            --olt-muted: #bdc9da;
        }

        .olt-dashboard .olt-overview {
            background: linear-gradient(112deg, #111d34, #173956);
            border: 1px solid #29445c;
            border-radius: 1rem;
            color: #f8fafc;
            overflow: hidden;
        }

        .olt-dashboard .olt-overview-inner,
        .olt-dashboard .olt-toolbar,
        .olt-dashboard .olt-overview-title {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .olt-dashboard .olt-overview-inner {
            justify-content: space-between;
            padding: 1.25rem 1.5rem;
        }

        .olt-dashboard .olt-overview-title h2 {
            font-size: 1.1rem;
            font-weight: 650;
        }

        .olt-dashboard .olt-overview-title p,
        .olt-dashboard .olt-picker-label {
            color: #c7d5e7;
        }

        .olt-dashboard .olt-overview-icon {
            display: grid;
            place-items: center;
            width: 2.75rem;
            height: 2.75rem;
            flex: 0 0 auto;
            border: 1px solid #47687d;
            border-radius: .75rem;
            background: #21455e;
            color: #93eaff;
        }

        .olt-dashboard .olt-signal-icon { width: 1.4rem; height: 1.4rem; }
        .olt-dashboard .olt-toolbar { flex-wrap: wrap; align-items: end; gap: .65rem; }
        .olt-dashboard .olt-picker { min-width: 12rem; flex: 1; }
        .olt-dashboard .olt-picker-label { display: block; margin-bottom: .25rem; font-size: .75rem; font-weight: 600; }
        .olt-dashboard .olt-picker-select {
            width: 100%;
            padding: .48rem 2rem .48rem .75rem;
            border: 1px solid #647991;
            border-radius: .55rem;
            background-color: #182b43;
            color: #fff;
            color-scheme: dark;
            font-size: .875rem;
        }

        .olt-dashboard .olt-picker-select:focus-visible { outline: 2px solid #67e8f9; outline-offset: 2px; }

        .olt-dashboard .olt-metrics,
        .olt-dashboard .olt-panel-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: .85rem; }

        .olt-dashboard .olt-metric {
            min-width: 0;
            padding: .85rem 1rem .95rem;
            background: var(--olt-surface);
            border: 1px solid var(--olt-border);
            border-radius: .85rem;
            color: var(--olt-ink);
            box-shadow: 0 1px 2px #17243612;
        }

        .olt-dashboard .olt-metric-label { color: var(--olt-muted); font-size: .82rem; font-weight: 600; }
        .olt-dashboard .olt-muted { color: var(--olt-muted); }
        .olt-dashboard .olt-metric-value { margin-top: .25rem; font-size: 1.85rem; font-weight: 650; letter-spacing: -.055em; font-variant-numeric: tabular-nums; }
        .olt-dashboard .olt-metric-icon {
            display: grid;
            place-items: center;
            width: 1.9rem;
            height: 1.9rem;
            flex: 0 0 auto;
            border-radius: .5rem;
            color: var(--metric-tone);
            background: color-mix(in srgb, var(--metric-tone) 9%, var(--olt-surface));
        }

        .dark .olt-dashboard .olt-metric-icon { color: color-mix(in srgb, var(--metric-tone) 35%, #fff); }
        .olt-dashboard .olt-metric-icon svg { width: 1.05rem; height: 1.05rem; }
        .olt-dashboard .olt-panel-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; }
        .olt-dashboard .olt-panel-grid > * { min-width: 0; }
        .olt-dashboard .olt-band { display: grid; grid-template-columns: 7.5rem minmax(0, 1fr) 2rem; align-items: center; gap: .55rem; font-size: .83rem; }
        .olt-dashboard .olt-meter { display: block; overflow: hidden; height: .55rem; border-radius: 999px; background: var(--olt-track); }
        .olt-dashboard .olt-meter-fill { display: block; height: 100%; border-radius: inherit; }
        .olt-dashboard .olt-band-meter { height: .65rem; }
        .olt-dashboard .olt-capacity-meter { flex: 1; min-width: 2rem; }
        .olt-dashboard .olt-capacity-fill { background: #087c9d; }

        @media (max-width: 1150px) {
            .olt-dashboard .olt-overview-inner { flex-direction: column; align-items: stretch; }
            .olt-dashboard .olt-metrics { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .olt-dashboard .olt-panel-grid { grid-template-columns: minmax(0, 1fr); }
        }

        @media (max-width: 600px) {
            .olt-dashboard .olt-overview-inner { padding: 1rem; }
            .olt-dashboard .olt-picker { min-width: 100%; }
            .olt-dashboard .olt-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .olt-dashboard .olt-metric { padding: .7rem .75rem; }
        }
    </style>
@endPushOnce
