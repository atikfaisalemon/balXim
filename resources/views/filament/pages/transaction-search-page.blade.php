<x-filament-panels::page>
    <div class="space-y-6">
        <form wire:submit="search" class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Audit & Reconcile Transaction</h3>
            <div class="flex gap-3">
                <div class="flex-1">
                    {{ $this->form }}
                </div>
                <div class="pt-6">
                    <x-filament::button type="submit" icon="heroicon-o-magnifying-glass">
                        Search Transaction
                    </x-filament::button>
                </div>
            </div>
        </form>

        @if($hasSearched)
            <div class="space-y-6">
                <!-- Direct Customer Payments -->
                <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                    <h4 class="font-bold text-gray-900 dark:text-white text-base mb-3">Billing System Payment Records ({{ count($searchResults['payments'] ?? []) }})</h4>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b dark:border-gray-700 text-gray-500 text-xs">
                                    <th class="pb-2">Trx ID</th>
                                    <th class="pb-2">Date</th>
                                    <th class="pb-2">Customer</th>
                                    <th class="pb-2">Method</th>
                                    <th class="pb-2">Amount</th>
                                    <th class="pb-2">Received By</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y dark:divide-gray-700">
                                @forelse($searchResults['payments'] ?? [] as $p)
                                    <tr>
                                        <td class="py-2.5 font-mono font-bold text-indigo-600">{{ $p->transaction_id ?? '-' }}</td>
                                        <td class="py-2.5">{{ $p->payment_date ? \Carbon\Carbon::parse($p->payment_date)->format('d M Y') : '-' }}</td>
                                        <td class="py-2.5 font-medium">{{ $p->subscriber?->name }} ({{ $p->subscriber?->pppoe_username }})</td>
                                        <td class="py-2.5 uppercase font-mono text-xs">{{ $p->payment_method }}</td>
                                        <td class="py-2.5 font-bold text-emerald-600">৳ {{ number_format($p->amount, 2) }}</td>
                                        <td class="py-2.5">{{ $p->received_by }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-4 text-center text-gray-400 text-xs">No matching billing receipts.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Gateway Webhook Logs -->
                <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                    <h4 class="font-bold text-gray-900 dark:text-white text-base mb-3">Mobile Gateway Webhook Feeds ({{ count($searchResults['mbLogs'] ?? []) }})</h4>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b dark:border-gray-700 text-gray-500 text-xs">
                                    <th class="pb-2">Gateway TrxID</th>
                                    <th class="pb-2">Channel</th>
                                    <th class="pb-2">Sender Mobile</th>
                                    <th class="pb-2">Username</th>
                                    <th class="pb-2">Amount</th>
                                    <th class="pb-2">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y dark:divide-gray-700">
                                @forelse($searchResults['mbLogs'] ?? [] as $mb)
                                    <tr>
                                        <td class="py-2.5 font-mono font-bold text-pink-600">{{ $mb->trx_id }}</td>
                                        <td class="py-2.5 font-bold text-xs">{{ $mb->gateway }} ({{ $mb->channel }})</td>
                                        <td class="py-2.5 font-mono">{{ $mb->sender_number ?? '-' }}</td>
                                        <td class="py-2.5 font-medium">{{ $mb->customer_username }}</td>
                                        <td class="py-2.5 font-bold text-emerald-600">৳ {{ number_format($mb->amount, 2) }}</td>
                                        <td class="py-2.5"><span class="px-2 py-0.5 rounded text-xs font-bold bg-green-100 text-green-800">{{ strtoupper($mb->status) }}</span></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-4 text-center text-gray-400 text-xs">No matching mobile gateway feeds.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
