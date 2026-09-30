<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Metric Cards matching maXim menu endpoints -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Active Customers (activeuser) -->
            <div class="p-5 rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 border-l-4 border-success-500">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Active Customers (activeuser)</span>
                <p class="text-3xl font-bold text-success-600 dark:text-success-400 mt-2">{{ number_format($activeCount) }}</p>
                <span class="text-xs text-gray-500 dark:text-gray-400 mt-1 block">Live PPPoE authorized</span>
            </div>

            <!-- Inactive Customers (popinactive) -->
            <div class="p-5 rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 border-l-4 border-warning-500">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Inactive / Expired (popinactive)</span>
                <p class="text-3xl font-bold text-warning-600 dark:text-warning-400 mt-2">{{ number_format($inactiveCount) }}</p>
                <span class="text-xs text-gray-500 dark:text-gray-400 mt-1 block">Expired or disconnected</span>
            </div>

            <!-- New Customers (popnewcust) -->
            <div class="p-5 rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 border-l-4 border-primary-500">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">New This Month (popnewcust)</span>
                <p class="text-3xl font-bold text-primary-600 dark:text-primary-400 mt-2">{{ number_format($newCount) }}</p>
                <span class="text-xs text-gray-500 dark:text-gray-400 mt-1 block">Newly registered subscribers</span>
            </div>

            <!-- Unauthorized / Locked (unauthuser) -->
            <div class="p-5 rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 border-l-4 border-danger-500">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Locked / Blocked (unauthuser)</span>
                <p class="text-3xl font-bold text-danger-600 dark:text-danger-400 mt-2">{{ number_format($unauthCount) }}</p>
                <span class="text-xs text-gray-500 dark:text-gray-400 mt-1 block">Access locked on MikroTik</span>
            </div>
        </div>

        <!-- POP Breakdown Table -->
        <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white mb-4">POP-Wise Subscriber Distribution</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm divide-y divide-gray-200 dark:divide-gray-800">
                    <thead class="bg-gray-50 dark:bg-gray-800/50">
                        <tr>
                            <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300">POP Owner</th>
                            <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300">POP Name</th>
                            <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300">Type</th>
                            <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300 text-center">Total</th>
                            <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300 text-center">Active</th>
                            <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300 text-center">Inactive</th>
                            <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300 text-center">Locked</th>
                            <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300 text-center">New</th>
                            <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300 text-right">Outstanding Due</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($pops as $p)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300 font-medium">
                                    {{ $p->owner_label }}
                                </td>
                                <td class="px-4 py-3 font-bold text-gray-900 dark:text-white">
                                    {{ $p->name }}
                                </td>
                                <td class="px-4 py-3 text-xs uppercase text-gray-500">
                                    {{ $p->pop_type }}
                                </td>
                                <td class="px-4 py-3 text-center font-semibold text-gray-900 dark:text-white">
                                    {{ $p->total_count }}
                                </td>
                                <td class="px-4 py-3 text-center text-success-600 dark:text-success-400 font-semibold">
                                    {{ $p->active_count }}
                                </td>
                                <td class="px-4 py-3 text-center text-warning-600 dark:text-warning-400">
                                    {{ $p->inactive_count }}
                                </td>
                                <td class="px-4 py-3 text-center text-danger-600 dark:text-danger-400">
                                    {{ $p->locked_count }}
                                </td>
                                <td class="px-4 py-3 text-center text-primary-600 dark:text-primary-400">
                                    {{ $p->new_count }}
                                </td>
                                <td class="px-4 py-3 text-right font-bold {{ $p->total_due > 0 ? 'text-danger-600 dark:text-danger-400' : 'text-gray-400' }}">
                                    ৳{{ number_format($p->total_due, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-6 text-center text-gray-500">No POP data available.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Zone Breakdown Table -->
        <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 p-6">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white mb-4">Zone / SDT Customer Breakdown</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm divide-y divide-gray-200 dark:divide-gray-800">
                    <thead class="bg-gray-50 dark:bg-gray-800/50">
                        <tr>
                            <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300">Zone / SDT Name</th>
                            <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300 text-center">Total Subscribers</th>
                            <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300 text-center">Active</th>
                            <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300 text-center">Inactive</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($zones as $z)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                <td class="px-4 py-3 font-bold text-gray-900 dark:text-white">
                                    {{ $z->name }}
                                </td>
                                <td class="px-4 py-3 text-center font-semibold text-gray-900 dark:text-white">
                                    {{ $z->total_count }}
                                </td>
                                <td class="px-4 py-3 text-center text-success-600 dark:text-success-400 font-semibold">
                                    {{ $z->active_count }}
                                </td>
                                <td class="px-4 py-3 text-center text-warning-600 dark:text-warning-400">
                                    {{ $z->inactive_count }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-gray-500">No Zone data available.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
