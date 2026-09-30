<x-filament-panels::page>
    <div class="space-y-6">
        <form wire:submit="search" class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Multi-Parameter Payment Search</h3>
            {{ $this->form }}
            <div class="flex justify-end">
                <x-filament::button type="submit" icon="heroicon-o-magnifying-glass">
                    Find Payments
                </x-filament::button>
            </div>
        </form>

        @if($searched)
            <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h4 class="font-bold text-gray-900 dark:text-white">Found Matching Records ({{ count($results) }})</h4>
                    <span class="text-sm font-black text-emerald-600">Total: ৳ {{ number_format($results->sum('amount'), 2) }}</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b dark:border-gray-700 text-gray-500 text-xs">
                                <th class="pb-2">Trx ID</th>
                                <th class="pb-2">Payment Date</th>
                                <th class="pb-2">Customer</th>
                                <th class="pb-2">POP</th>
                                <th class="pb-2">Method</th>
                                <th class="pb-2">Amount</th>
                                <th class="pb-2">Collector</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y dark:divide-gray-700">
                            @forelse($results as $res)
                                <tr>
                                    <td class="py-2.5 font-mono font-bold text-indigo-600">{{ $res->transaction_id ?? '-' }}</td>
                                    <td class="py-2.5">{{ $res->payment_date ? \Carbon\Carbon::parse($res->payment_date)->format('d M Y') : '-' }}</td>
                                    <td class="py-2.5 font-medium">{{ $res->subscriber?->name }} ({{ $res->subscriber?->pppoe_username }})</td>
                                    <td class="py-2.5">{{ $res->subscriber?->pop?->name ?? 'Main POP' }}</td>
                                    <td class="py-2.5 uppercase text-xs font-mono">{{ $res->payment_method }}</td>
                                    <td class="py-2.5 font-bold text-emerald-600">৳ {{ number_format($res->amount, 2) }}</td>
                                    <td class="py-2.5">{{ $res->received_by }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-6 text-center text-gray-400 text-xs">No payments match the search criteria.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
