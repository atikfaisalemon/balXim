<x-filament-panels::page>
    <form wire:submit="submit" class="space-y-6">
        {{ $this->form }}

        @if($selectedSubscriber)
            <div class="bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-gray-800 dark:to-gray-900 border border-blue-200 dark:border-gray-700 rounded-xl p-5 shadow-sm">
                <h4 class="text-sm font-semibold uppercase tracking-wider text-blue-800 dark:text-blue-300 mb-3 flex items-center gap-2">
                    <x-filament::icon icon="heroicon-o-information-circle" class="w-5 h-5 text-blue-600" />
                    Customer Live Snapshot (From Maxim / Signal Icon)
                </h4>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                    <div>
                        <span class="text-gray-500 block text-xs">Customer Name:</span>
                        <div class="flex items-center gap-1.5">
                            <strong class="text-gray-900 dark:text-white">{{ $selectedSubscriber->name }}</strong>
                            @if($selectedSubscriber->is_vip)
                                <span class="bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-200 font-bold px-1.5 py-0.5 rounded text-xs">⭐ VIP</span>
                            @elseif($selectedSubscriber->is_free)
                                <span class="bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200 font-bold px-1.5 py-0.5 rounded text-xs">FREE</span>
                            @endif
                        </div>
                    </div>
                    <div>
                        <span class="text-gray-500 block text-xs">Username / IP:</span>
                        <span class="font-mono text-xs bg-white dark:bg-gray-700 px-2 py-0.5 rounded border">{{ $selectedSubscriber->pppoe_username }}</span>
                        @if($selectedSubscriber->static_ip)
                            <span class="font-mono text-xs text-indigo-600 block">({{ $selectedSubscriber->static_ip }})</span>
                        @endif
                    </div>
                    <div>
                        <span class="text-gray-500 block text-xs">Package / Speed:</span>
                        <span class="text-gray-900 dark:text-white font-medium">{{ $selectedSubscriber->package?->name ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 block text-xs">Current Balance / Due:</span>
                        <span class="{{ $selectedSubscriber->isDue() ? 'text-red-600 font-bold' : 'text-green-600 font-bold' }}">
                            ৳ {{ number_format($selectedSubscriber->balance, 2) }}
                        </span>
                    </div>
                    <div>
                        <span class="text-gray-500 block text-xs">POP Location:</span>
                        <span class="text-gray-800 dark:text-gray-200">{{ $selectedSubscriber->pop?->name ?? 'Main POP' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 block text-xs">Distribution Box:</span>
                        <span class="text-gray-800 dark:text-gray-200">{{ $selectedSubscriber->box?->name ?? 'Direct' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 block text-xs">Optical Rx Power:</span>
                        <span class="font-mono text-xs px-2 py-0.5 rounded {{ ($selectedSubscriber->onu?->rx_power ?? 0) < -24 ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
                            {{ $selectedSubscriber->onu?->rx_power ? $selectedSubscriber->onu->rx_power . ' dBm' : 'N/A' }}
                        </span>
                    </div>
                    <div>
                        <span class="text-gray-500 block text-xs">Address:</span>
                        <span class="text-gray-800 dark:text-gray-200 truncate block">{{ $selectedSubscriber->address ?? '-' }}</span>
                    </div>
                </div>
            </div>
        @endif

        <div class="flex justify-end gap-3">
            <x-filament::button color="gray" href="/admin/tickets" tag="a">
                Cancel
            </x-filament::button>
            <x-filament::button type="submit" icon="heroicon-o-paper-airplane">
                Dispatch Ticket
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
