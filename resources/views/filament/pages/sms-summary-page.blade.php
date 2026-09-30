<x-filament-panels::page>
    <div class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <span class="text-xs font-semibold uppercase text-gray-500">Total SMS Dispatched</span>
                <p class="text-3xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($totalSent) }}</p>
                <span class="text-xs text-green-600 mt-1 block">Success rate: {{ $deliveryRate }}%</span>
            </div>
            <div class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <span class="text-xs font-semibold uppercase text-gray-500">Sent Today</span>
                <p class="text-3xl font-black text-blue-600 mt-1">{{ number_format($todaySent) }}</p>
                <span class="text-xs text-gray-400 mt-1 block">Real-time gateway feeds</span>
            </div>
            <div class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <span class="text-xs font-semibold uppercase text-gray-500">This Month</span>
                <p class="text-3xl font-black text-indigo-600 mt-1">{{ number_format($monthSent) }}</p>
                <span class="text-xs text-gray-400 mt-1 block">{{ now()->format('F Y') }}</span>
            </div>
            <div class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <span class="text-xs font-semibold uppercase text-gray-500">Gateway Balance</span>
                <p class="text-3xl font-black text-emerald-600 mt-1">৳ {{ number_format($totalBalance, 2) }}</p>
                <span class="text-xs text-gray-400 mt-1 block">Combined SMS + WhatsApp</span>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4">Configured Gateway Channels</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b dark:border-gray-700 text-gray-500">
                            <th class="pb-3">Channel Name</th>
                            <th class="pb-3">Type</th>
                            <th class="pb-3">Rate / SMS</th>
                            <th class="pb-3">Remaining Balance</th>
                            <th class="pb-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        @foreach($providers as $p)
                            <tr>
                                <td class="py-3 font-medium">{{ $p->name }}</td>
                                <td class="py-3"><span class="px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-xs font-mono">{{ $p->provider_type }}</span></td>
                                <td class="py-3">৳ {{ number_format($p->rate_per_sms, 4) }}</td>
                                <td class="py-3 font-bold text-indigo-600">৳ {{ number_format($p->balance, 2) }}</td>
                                <td class="py-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $p->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ $p->is_active ? 'ACTIVE' : 'DISABLED' }}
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
