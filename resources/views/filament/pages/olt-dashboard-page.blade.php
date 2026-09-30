<x-filament-panels::page>
    <div class="space-y-6">
        <!-- FTTH Top Stat Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <span class="text-xs font-bold uppercase text-gray-500">Connected ONUs</span>
                <p class="text-3xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($totalOnus) }}</p>
                <div class="mt-2 flex items-center gap-2 text-xs">
                    <span class="text-green-600 font-bold">● {{ $onlineOnus }} Online</span>
                    <span class="text-red-500 font-bold">● {{ $losOnus }} Offline / LOS</span>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <span class="text-xs font-bold uppercase text-gray-500">Optimal Laser (-24 to -8 dBm)</span>
                <p class="text-3xl font-black text-emerald-600 mt-1">{{ number_format($optimalPower) }}</p>
                <span class="text-xs text-gray-400 mt-1 block">Green healthy optical paths</span>
            </div>

            <div class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <span class="text-xs font-bold uppercase text-gray-500">Warning Signal (-24 to -26 dBm)</span>
                <p class="text-3xl font-black text-amber-500 mt-1">{{ number_format($warningPower) }}</p>
                <span class="text-xs text-gray-400 mt-1 block">Requires fiber cleaning / check</span>
            </div>

            <div class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <span class="text-xs font-bold uppercase text-gray-500">Critical / Red Loss (&lt; -26 dBm)</span>
                <p class="text-3xl font-black text-rose-600 mt-1">{{ number_format($criticalPower) }}</p>
                <span class="text-xs text-rose-500 font-semibold mt-1 block">Urgent fiber attention needed</span>
            </div>
        </div>

        <!-- Deployed OLT Units Grid -->
        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 flex items-center justify-between">
                <span>Deployed OLT Hardware Telemetry</span>
                <x-filament::button href="/admin/olts" tag="a" size="xs" color="gray" icon="heroicon-o-server">
                    Manage OLTs
                </x-filament::button>
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                @forelse($olts as $o)
                    <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-mono px-2 py-0.5 rounded uppercase font-bold {{ $o->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-700' }}">
                                    {{ strtoupper($o->brand) }}
                                </span>
                                <span class="w-2.5 h-2.5 rounded-full {{ $o->is_active ? 'bg-emerald-500' : 'bg-gray-400' }}"></span>
                            </div>
                            <h4 class="font-bold text-gray-900 dark:text-white text-base mt-2">{{ $o->name }}</h4>
                            <p class="text-xs text-gray-500 font-mono mt-0.5">IP: {{ $o->ip_address }}</p>
                            <p class="text-xs text-gray-400 mt-2">PON ONUs: {{ $o->onus()->count() }} configured</p>
                        </div>
                        <div class="mt-4 pt-3 border-t dark:border-gray-800 flex justify-between items-center text-xs">
                            <span class="text-gray-500">SNMP: Port {{ $o->snmp_port }}</span>
                            <a href="/admin/olts/{{ $o->id }}/edit" class="text-primary-600 font-semibold hover:underline">Diagnostics &rarr;</a>
                        </div>
                    </div>
                @empty
                    <div class="col-span-4 p-8 text-center text-gray-400">
                        No OLT equipment registered yet.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Recent Traps & Color Threshold Rules -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Active Optical Color Rules</h3>
                    <x-filament::button href="/admin/optical-power-rules" tag="a" size="xs" color="gray">
                        Edit Thresholds
                    </x-filament::button>
                </div>
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b dark:border-gray-700 text-gray-500">
                            <th class="pb-2">Rule Name</th>
                            <th class="pb-2">High Power</th>
                            <th class="pb-2">Low Power</th>
                            <th class="pb-2">Color</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        @foreach($colorRules as $r)
                            <tr>
                                <td class="py-2.5 font-medium">{{ $r->rule_name }}</td>
                                <td class="py-2.5 font-mono">{{ $r->high_power }} dBm</td>
                                <td class="py-2.5 font-mono">{{ $r->low_power }} dBm</td>
                                <td class="py-2.5">
                                    <span class="px-2 py-0.5 rounded text-white font-bold text-xs" style="background-color: {{ $r->color_code }}">
                                        {{ strtoupper($r->color_code) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Recent SNMP Fiber Traps</h3>
                    <x-filament::button href="/admin/olt-traps-page" tag="a" size="xs" color="gray">
                        View All
                    </x-filament::button>
                </div>
                <div class="space-y-3">
                    @forelse($recentTraps as $trap)
                        <div class="p-3 rounded-lg border border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 flex items-start justify-between">
                            <div>
                                <span class="font-mono text-xs font-bold text-rose-600 block">{{ $trap->trap_type }}</span>
                                <span class="text-xs text-gray-600 dark:text-gray-300">{{ $trap->info ?? 'Alarm triggered on PON port' }}</span>
                            </div>
                            <span class="text-xs text-gray-400">{{ $trap->created_at?->diffForHumans() }}</span>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-gray-400">
                            No active alarm traps. All fiber routes operating normally.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
