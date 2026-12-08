<x-filament-widgets::widget>
    <x-filament::section class="fi-zone-due-vs-payment">
        <div class="flex flex-wrap gap-2 items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
            <div class="flex items-center gap-2">
                <span class="p-2 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                    </svg>
                </span>
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">
                        Customer Due vs Payment Analysis &bull; {{ $zone?->name ?? 'Zone' }}
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Live revenue recovery, receivables exposure, and collection channel split
                    </p>
                </div>
            </div>

            <span class="text-xs font-semibold px-2.5 py-1 rounded-md bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">
                {{ now()->format('F Y') }}
            </span>
        </div>

        <div class="zone-analysis-grid">
            {{-- Left Column: Collection Progress & Due Exposure --}}
            <div class="space-y-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    Monthly Target vs Recovery
                </h4>

                {{-- Progress bar: Collection vs Expected Billing --}}
                @php
                    $target = $paymentStats['expected_monthly_billing'];
                    $collected = $paymentStats['month_collection'];
                    $percent = $paymentStats['collection_rate'];
                @endphp
                <div>
                    <div class="flex flex-wrap gap-2 justify-between items-baseline text-xs mb-1.5 font-medium">
                        <span class="text-gray-700 dark:text-gray-300">
                            @if ($target > 0)
                                Collection rate: <strong class="font-bold">{{ $percent }}%</strong>
                            @else
                                No monthly billing target
                            @endif
                        </span>
                        <span class="text-gray-500">
                            ৳ {{ number_format($collected, 2) }} collected
                            @if ($target > 0)
                                of ৳ {{ number_format($target, 2) }}
                            @endif
                        </span>
                    </div>
                    @if ($target > 0)
                        <progress class="zone-collection-progress" aria-label="Collection progress" value="{{ max(0, min(100, $percent)) }}" max="100"></progress>
                    @endif
                </div>

                {{-- Metric Blocks: Due vs Advance --}}
                <div class="zone-analysis-metrics pt-2">
                    <div class="zone-dashboard-metric rounded-lg bg-red-50/60 dark:bg-red-950/20 border border-red-200 dark:border-red-900">
                        <div class="text-[11px] font-semibold text-red-700 dark:text-red-400 uppercase tracking-wide">
                            Receivables (Total Due)
                        </div>
                        <div class="text-base font-bold text-red-600 dark:text-red-400 mt-1">
                            ৳ {{ number_format($dueStats['total_due'], 2) }}
                        </div>
                        <div class="text-[11px] text-gray-500 mt-0.5">
                            {{ $dueStats['due_customer_count'] }} customer(s) owing money
                        </div>
                    </div>

                    <div class="zone-dashboard-metric rounded-lg bg-emerald-50/60 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-900">
                        <div class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 uppercase tracking-wide">
                            Customer Advance Credit
                        </div>
                        <div class="text-base font-bold text-emerald-600 dark:text-emerald-400 mt-1">
                            ৳ {{ number_format($dueStats['advance_amount'], 2) }}
                        </div>
                        <div class="text-[11px] text-gray-500 mt-0.5">
                            {{ $dueStats['advance_customer_count'] }} customer(s) with prepaid balance
                        </div>
                    </div>
                </div>

                {{-- Due Ratio Notice --}}
                @if ($dueStats['total_due'] > 0)
                    <div class="flex items-start gap-2 p-2.5 rounded-lg bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/50 text-xs text-amber-800 dark:text-amber-300">
                        <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                        </svg>
                        <span>
                            <strong>Collection Alert:</strong> There is ৳ {{ number_format($dueStats['total_due'], 2) }} in overdue receivables across {{ $dueStats['due_customer_count'] }} customer(s) in this zone. Review the due table below to collect payments.
                        </span>
                    </div>
                @else
                    <div class="flex items-start gap-2 p-2.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900/50 text-xs text-emerald-800 dark:text-emerald-300">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        <span>
                            <strong>Healthy Accounts:</strong> All customers in {{ $zone?->name ?? 'this zone' }} have zero overdue balance!
                        </span>
                    </div>
                @endif
            </div>

            {{-- Right Column: Payment Channels Breakdown --}}
            <div class="space-y-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    Payment Collection Breakdown (This Month)
                </h4>

                <div class="zone-analysis-metrics">
                    {{-- Cash --}}
                    <div class="zone-dashboard-metric rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/40">
                        <div class="flex items-center justify-between text-xs font-medium text-gray-600 dark:text-gray-300">
                            <span>💵 Cash Collection</span>
                            <span class="text-[10px] font-bold bg-gray-200 dark:bg-gray-700 px-1.5 py-0.5 rounded">
                                {{ $methodBreakdown['cash']['count'] ?? 0 }} rcpt
                            </span>
                        </div>
                        <div class="text-base font-bold text-gray-900 dark:text-white mt-1">
                            ৳ {{ number_format($totalCash, 2) }}
                        </div>
                    </div>

                    {{-- Digital / MFS --}}
                    <div class="zone-dashboard-metric rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/40">
                        <div class="flex items-center justify-between text-xs font-medium text-gray-600 dark:text-gray-300">
                            <span>📱 MFS & Digital</span>
                            <span class="text-[10px] font-bold bg-pink-100 text-pink-700 dark:bg-pink-900 dark:text-pink-200 px-1.5 py-0.5 rounded">
                                bKash / Nagad
                            </span>
                        </div>
                        <div class="text-base font-bold text-gray-900 dark:text-white mt-1">
                            ৳ {{ number_format($totalDigital, 2) }}
                        </div>
                    </div>
                </div>

                {{-- Breakdown Table --}}
                <div class="rounded-lg border border-gray-200 dark:border-gray-800 overflow-x-auto text-xs">
                    <table class="w-full text-left">
                        <thead class="bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300 font-semibold border-b border-gray-200 dark:border-gray-700">
                            <tr>
                                <th class="py-2 px-3">Method</th>
                                <th class="py-2 px-3 text-center">Receipts</th>
                                <th class="py-2 px-3 text-right">Amount (৳)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800 text-gray-700 dark:text-gray-300">
                            @forelse ($methodBreakdown as $method => $data)
                                <tr>
                                    <td class="py-2 px-3 font-medium uppercase">{{ $method }}</td>
                                    <td class="py-2 px-3 text-center">{{ $data['count'] }}</td>
                                    <td class="py-2 px-3 text-right font-bold text-emerald-600 dark:text-emerald-400">
                                        ৳ {{ number_format($data['amount'], 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-3 px-3 text-center text-gray-400 italic">
                                        No customer payments recorded yet for this month.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </x-filament::section>
    <div id="zone-outstanding-dues" class="zone-dashboard-anchor"></div>
</x-filament-widgets::widget>
