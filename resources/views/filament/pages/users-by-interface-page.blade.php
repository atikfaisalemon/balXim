<x-filament-panels::page>
    @if ($isReseller)
        <x-filament::section>
            <x-slot name="description">Subscriber counts by assigned router, box and connection type.</x-slot>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr>
                            <th scope="col" class="p-3">Assigned Router</th>
                            <th scope="col" class="p-3">Box / VLAN</th>
                            <th scope="col" class="p-3">Connection Type</th>
                            <th scope="col" class="p-3">Subscribers</th>
                            <th scope="col" class="p-3">Online</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($connections as $connection)
                            <tr>
                                <td class="p-3">{{ $connection->router?->name ?? 'Unassigned' }}</td>
                                <td class="p-3">{{ $connection->box?->name ?? 'Unassigned' }}</td>
                                <td class="p-3">{{ $connection->connection_type ? str($connection->connection_type)->headline() : 'Unspecified' }}</td>
                                <td class="p-3">{{ number_format($connection->subscribers_count) }}</td>
                                <td class="p-3">{{ number_format($connection->online_count) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-3">No subscriber connections found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @else
    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm flex items-center justify-between">
            <div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Active Router Interfaces & VLAN Subscriber Density</h3>
                <p class="text-xs text-gray-500">Live port and virtual interface bandwidth telemetry from {{ $router?->name ?? 'Core BRAS MikroTik' }}.</p>
            </div>
            <span class="font-mono text-xs bg-gray-100 dark:bg-gray-700 px-3 py-1.5 rounded-full border">
                Router IP: {{ $router?->ip_address ?? '192.168.88.1' }}
            </span>
        </div>

        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b dark:border-gray-700 text-gray-500 text-xs">
                            <th class="pb-3">Interface Name</th>
                            <th class="pb-3">Type</th>
                            <th class="pb-3">Description</th>
                            <th class="pb-3 text-center">Subscribers</th>
                            <th class="pb-3">Traffic Throughput</th>
                            <th class="pb-3">Port Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        @foreach($interfaces as $iface)
                            <tr>
                                <td class="py-3 font-mono font-bold text-indigo-600 dark:text-indigo-400">{{ $iface['name'] }}</td>
                                <td class="py-3 text-xs"><span class="px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-700 font-mono">{{ $iface['type'] }}</span></td>
                                <td class="py-3 text-gray-600 dark:text-gray-300 text-xs">{{ $iface['description'] }}</td>
                                <td class="py-3 text-center font-bold text-emerald-600">{{ $iface['users'] }} {{ \Illuminate\Support\Str::plural('User', $iface['users']) }}</td>
                                <td class="py-3 font-mono text-xs font-semibold">{{ $iface['bandwidth'] }}</td>
                                <td class="py-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300">
                                        {{ $iface['status'] }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</x-filament-panels::page>
