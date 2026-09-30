<x-filament-panels::page>
    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm flex items-center justify-between">
            <div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">IP Subnet & Pool Management</h3>
                <p class="text-xs text-gray-500">Live allocation of public BDIX routing blocks and private PPPoE CGNAT subnets.</p>
            </div>
            <span class="text-xs font-mono bg-indigo-50 dark:bg-gray-700 text-indigo-700 dark:text-indigo-300 font-bold px-3 py-1.5 rounded-full border border-indigo-200">
                BDIX ASN: AS138120
            </span>
        </div>

        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
            <h4 class="font-bold text-gray-900 dark:text-white text-base mb-3">Allocated IP Pools</h4>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b dark:border-gray-700 text-gray-500 text-xs">
                            <th class="pb-3">.Net.</th>
                            <th class="pb-3">Subnet</th>
                            <th class="pb-3">Remarks</th>
                            <th class="pb-3">User / Assignee</th>
                            <th class="pb-3 text-center">Total IPs</th>
                            <th class="pb-3 text-center">Used</th>
                            <th class="pb-3 text-center">Free</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        @foreach($subnets as $s)
                            <tr>
                                <td class="py-3 font-semibold text-indigo-600">{{ $s['network'] }}</td>
                                <td class="py-3 font-mono text-xs font-bold">{{ $s['subnet'] }}</td>
                                <td class="py-3 text-xs text-gray-500">{{ $s['remarks'] }}</td>
                                <td class="py-3 text-xs">{{ $s['user'] }}</td>
                                <td class="py-3 text-center font-mono font-bold">{{ number_format($s['total']) }}</td>
                                <td class="py-3 text-center font-mono font-bold text-emerald-600">{{ number_format($s['used']) }}</td>
                                <td class="py-3 text-center font-mono font-bold text-indigo-600">{{ number_format($s['total'] - $s['used']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Assigned Static IPs -->
        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
            <h4 class="font-bold text-gray-900 dark:text-white text-base mb-3">Assigned Static IP Subscribers ({{ $staticSubscribers->count() }})</h4>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b dark:border-gray-700 text-gray-500 text-xs">
                            <th class="pb-2">Static IP</th>
                            <th class="pb-2">Customer Name</th>
                            <th class="pb-2">Username</th>
                            <th class="pb-2">POP</th>
                            <th class="pb-2">Package</th>
                            <th class="pb-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        @forelse($staticSubscribers as $sub)
                            <tr>
                                <td class="py-2.5 font-mono font-bold text-indigo-600">{{ $sub->static_ip }}</td>
                                <td class="py-2.5 font-medium">{{ $sub->name }}</td>
                                <td class="py-2.5 font-mono text-xs">{{ $sub->pppoe_username }}</td>
                                <td class="py-2.5 text-xs">{{ $sub->pop?->name ?? 'Main POP' }}</td>
                                <td class="py-2.5 text-xs">{{ $sub->package?->name ?? '-' }}</td>
                                <td class="py-2.5">
                                    <span class="px-2 py-0.5 rounded text-xs font-bold {{ $sub->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ strtoupper($sub->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-4 text-center text-xs text-gray-400">No static IPs assigned yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
