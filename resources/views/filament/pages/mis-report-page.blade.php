<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Top Metric Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <span class="text-xs font-semibold uppercase text-gray-500">Total Customer Base</span>
                <p class="text-3xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($totalCustomers) }}</p>
                <span class="text-xs text-green-600 mt-1 block">Active: {{ $activeCustomers }} | Inactive: {{ $expiredCustomers }}</span>
            </div>
            <div class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <span class="text-xs font-semibold uppercase text-gray-500">This Month Invoiced</span>
                <p class="text-3xl font-black text-indigo-600 mt-1">৳ {{ number_format($monthlyBilled, 2) }}</p>
                <span class="text-xs text-gray-400 mt-1 block">{{ now()->format('F Y') }} Billing Run</span>
            </div>
            <div class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <span class="text-xs font-semibold uppercase text-gray-500">Collected Revenue</span>
                <p class="text-3xl font-black text-emerald-600 mt-1">৳ {{ number_format($monthlyCollected, 2) }}</p>
                <span class="text-xs text-emerald-600 mt-1 block">Collections realization</span>
            </div>
            <div class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <span class="text-xs font-semibold uppercase text-gray-500">ARPU (Avg Revenue / User)</span>
                <p class="text-3xl font-black text-purple-600 mt-1">৳ {{ number_format($arpu, 2) }}</p>
                <span class="text-xs text-gray-400 mt-1 block">Healthy profitability margin</span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Package Distribution -->
            <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <h3 class="text-base font-bold text-gray-900 dark:text-white mb-4">Package Subscription Density</h3>
                <div class="space-y-4">
                    @foreach($packageBreakdown as $pkg)
                        <div>
                            <div class="flex justify-between text-xs font-semibold mb-1">
                                <span>{{ $pkg->name }} (৳ {{ number_format($pkg->price) }})</span>
                                <span class="text-indigo-600 font-bold">{{ $pkg->subscribers_count }} Users</span>
                            </div>
                            <div class="w-full bg-gray-100 dark:bg-gray-700 rounded-full h-2">
                                <div class="bg-indigo-600 h-2 rounded-full" style="width: {{ $totalCustomers > 0 ? min(100, round(($pkg->subscribers_count / $totalCustomers) * 100)) : 0 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- POP Breakdown -->
            <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <h3 class="text-base font-bold text-gray-900 dark:text-white mb-4">POP Station Customer Breakdown</h3>
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b dark:border-gray-700 text-gray-500">
                            <th class="pb-2">POP Name</th>
                            <th class="pb-2">Subscribers</th>
                            <th class="pb-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        @foreach($popBreakdown as $p)
                            <tr>
                                <td class="py-2.5 font-medium">{{ $p->name }}</td>
                                <td class="py-2.5 font-bold text-indigo-600">{{ $p->subscribers_count }} Users</td>
                                <td class="py-2.5">
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold {{ $p->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' }}">
                                        {{ $p->is_active ? 'ONLINE' : 'OFFLINE' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
