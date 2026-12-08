<x-filament-panels::page>
    <x-filament::section>
        <div class="flex flex-wrap items-end gap-4">
            <div class="min-w-60 flex-1">
                <label for="olt-device" class="mb-1 block text-sm font-medium">OLT switch</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="olt-device" wire:model.live="oltId">
                        <option value="">Select an OLT</option>
                        @foreach ($devices as $device)
                            <option value="{{ $device->id }}">{{ $device->name }}{{ isset($device->inventory_snapshot['olt_type']) ? ' · '.$device->inventory_snapshot['olt_type'] : '' }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            @if ($selectedOlt)
                <div class="min-w-40 flex-1">
                    <label for="olt-pon" class="mb-1 block text-sm font-medium">PON port</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select id="olt-pon" wire:model.live="port">
                            <option value="">All ports</option>
                            @foreach (array_keys($ports) as $pon)
                                <option value="{{ $pon }}">{{ $pon }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
                <div class="min-w-40 flex-1">
                    <label for="olt-onu-status" class="mb-1 block text-sm font-medium">ONU status</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select id="olt-onu-status" wire:model.live="status">
                            <option value="">All statuses</option>
                            <option value="online">Online</option>
                            <option value="down">Down / LOS</option>
                            <option value="unknown">Unknown</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <x-filament::button color="gray" wire:click="clearFilters">Clear filters</x-filament::button>
                @if ($this->canSync())
                    <x-filament::button icon="heroicon-o-arrow-path" wire:click="syncNow" wire:loading.attr="disabled" wire:target="syncNow">
                        Sync from OLT
                    </x-filament::button>
                @endif
            @endif
        </div>
    </x-filament::section>

    @if (! $selectedOlt)
        <x-filament::section>
            <p class="text-sm text-gray-600 dark:text-gray-400">Select an OLT to see its PON ports and ONU details.</p>
        </x-filament::section>
    @else
        <div wire:poll.30s.visible class="flex flex-col gap-6">
            <x-filament::section>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                    <span class="font-semibold">{{ $selectedOlt->name }}</span>
                    <span class="font-mono text-gray-600 dark:text-gray-400">{{ $selectedOlt->ip_address }}:{{ $selectedOlt->snmp_port }} UDP</span>
                    <x-filament::badge :color="$selectedOlt->snmp_monitoring_enabled ? 'success' : 'gray'">
                        {{ $selectedOlt->snmp_monitoring_enabled ? 'Automatic sync enabled' : 'Automatic sync off' }}
                    </x-filament::badge>
                    <span class="text-gray-600 dark:text-gray-400">
                        {{ $selectedOlt->onu_synced_at ? 'Last direct sync '.$selectedOlt->onu_synced_at->format('d M Y H:i:s') : 'Waiting for first direct sync' }}
                    </span>
                </div>

                @if ($selectedOlt->onu_sync_error)
                    <p role="status" class="mt-3 text-sm text-warning-600 dark:text-warning-400">{{ $selectedOlt->onu_sync_error }}</p>
                @endif
                @if (! $selectedOlt->onu_synced_at && count($ports))
                    <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">Showing existing local ONU records pending the first direct sync.</p>
                @endif
            </x-filament::section>

            @if ($ports)
                <x-filament::section>
                    <x-slot name="heading">PON port status</x-slot>
                    <x-slot name="description">{{ count($ports) }} PON ports · {{ array_sum(array_column($ports, 'total')) }} ONUs</x-slot>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        @foreach ($ports as $pon => $summary)
                            <article wire:key="pon-{{ $selectedOlt->id }}-{{ $pon }}" @class([
                                'flex flex-col gap-3 rounded-xl border p-4',
                                'border-primary-500' => $port === $pon,
                                'border-gray-200 dark:border-gray-700' => $port !== $pon,
                            ])>
                                <div class="flex items-center justify-between gap-2">
                                    <button type="button" wire:click="selectPort({{ \Illuminate\Support\Js::from($pon) }})"
                                        aria-pressed="{{ $port === $pon ? 'true' : 'false' }}"
                                        class="rounded-lg bg-gray-100 px-3 py-1.5 text-sm font-semibold hover:bg-gray-200 focus-visible:outline-primary-500 dark:bg-gray-800 dark:hover:bg-gray-700">
                                        {{ $pon }}
                                    </button>
                                    <span class="text-sm font-semibold tabular-nums">{{ $summary['total'] }} ONU</span>
                                </div>
                                <div class="flex h-2 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700" aria-hidden="true">
                                    @foreach (['online' => 'bg-success-500', 'down' => 'bg-danger-500', 'unknown' => 'bg-gray-400'] as $key => $color)
                                        <span class="{{ $color }}" style="width: {{ $summary['total'] ? 100 * $summary[$key] / $summary['total'] : 0 }}%"></span>
                                    @endforeach
                                </div>
                                <dl class="flex flex-wrap justify-between gap-2 text-xs tabular-nums">
                                    <div class="text-success-600 dark:text-success-400"><dt>Online</dt><dd class="font-semibold">{{ $summary['online'] }}</dd></div>
                                    <div class="text-danger-600 dark:text-danger-400"><dt>Down</dt><dd class="font-semibold">{{ $summary['down'] }}</dd></div>
                                    <div class="text-gray-600 dark:text-gray-400"><dt>Unknown</dt><dd class="font-semibold">{{ $summary['unknown'] }}</dd></div>
                                </dl>
                                <details class="text-sm text-gray-600 dark:text-gray-400">
                                    <summary class="cursor-pointer font-medium">PON details</summary>
                                    <p class="mt-2">Interface status {{ ucfirst($summary['state']) }}</p>
                                </details>
                            </article>
                        @endforeach
                    </div>
                </x-filament::section>
            @endif

            {{ $this->table }}
        </div>
    @endif
</x-filament-panels::page>
