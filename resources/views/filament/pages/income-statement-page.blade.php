<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Date and POP Filter Bar -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 flex flex-wrap gap-4 items-end">
            <div>
                <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 block mb-1">From Date</label>
                <input type="date" wire:model.live="fromDate" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm py-1.5 px-3">
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 block mb-1">To Date</label>
                <input type="date" wire:model.live="toDate" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm py-1.5 px-3">
            </div>
            @if(auth()->user()?->isMainPop())
                <div>
                    <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 block mb-1">Filter POP</label>
                    <select wire:model.live="popId" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm py-1.5 px-3">
                        <option value="">All POPs</option>
                        @foreach($this->pops as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>

        @php $pnl = $this->incomeStatementData; @endphp

        <!-- Replicated Income Statement Table from maXim instat -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="p-4 bg-gray-50 dark:bg-gray-900/80 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center">
                <h3 class="font-bold text-base text-gray-800 dark:text-gray-200 uppercase tracking-wide">
                    Income Statement: From {{ $pnl['from_date'] }} to {{ $pnl['to_date'] }}
                </h3>
                <span class="text-xs text-gray-500">Currency: BDT (৳)</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-100/70 dark:bg-gray-900/40 text-xs uppercase font-bold text-gray-600 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="py-3 px-5">Account Head</th>
                            <th class="py-3 px-5 text-right">Balance [BDT]</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 font-medium">
                        <!-- REVENUE -->
                        <tr class="bg-emerald-50/40 dark:bg-emerald-950/20 font-bold text-gray-900 dark:text-white">
                            <td class="py-3 px-5 flex items-center gap-2 text-emerald-700 dark:text-emerald-300">
                                <span>[ + ]</span> REVENUE (Retail, Corporate, Zone & OTC)
                            </td>
                            <td class="py-3 px-5 text-right text-emerald-600 dark:text-emerald-400 font-black">
                                ৳{{ number_format($pnl['revenue'], 2) }}
                            </td>
                        </tr>

                        <!-- COGS -->
                        <tr class="text-gray-700 dark:text-gray-300">
                            <td class="py-3 px-5 flex items-center gap-2">
                                <span class="text-amber-500">[ - ]</span> COGS (Bandwidth Upstream & Fiber Rent)
                            </td>
                            <td class="py-3 px-5 text-right font-semibold text-amber-600">
                                ৳{{ number_format($pnl['cogs'], 2) }}
                            </td>
                        </tr>

                        <!-- GROSS PROFIT -->
                        <tr class="bg-gray-50 dark:bg-gray-900 font-black text-gray-900 dark:text-white border-t border-b border-gray-200 dark:border-gray-700">
                            <td class="py-3.5 px-5 uppercase tracking-wider">GROSS PROFIT / LOSS</td>
                            <td class="py-3.5 px-5 text-right text-base {{ $pnl['gross_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                ৳{{ number_format($pnl['gross_profit'], 2) }}
                            </td>
                        </tr>

                        <!-- OPERATING EXPENSES -->
                        <tr class="text-gray-700 dark:text-gray-300">
                            <td class="py-2.5 px-8 flex items-center gap-2 text-xs uppercase tracking-wider">
                                <span>[ - ]</span> Operating Expense
                            </td>
                            <td class="py-2.5 px-5 text-right font-semibold text-rose-500 text-xs">
                                ৳{{ number_format($pnl['operating_expense'], 2) }}
                            </td>
                        </tr>

                        <tr class="text-gray-700 dark:text-gray-300">
                            <td class="py-2.5 px-8 flex items-center gap-2 text-xs uppercase tracking-wider">
                                <span>[ - ]</span> Overhead
                            </td>
                            <td class="py-2.5 px-5 text-right font-semibold text-gray-500 text-xs">
                                ৳{{ number_format($pnl['overhead'], 2) }}
                            </td>
                        </tr>

                        <tr class="text-gray-700 dark:text-gray-300">
                            <td class="py-2.5 px-8 flex items-center gap-2 text-xs uppercase tracking-wider">
                                <span>[ - ]</span> Interest Expense
                            </td>
                            <td class="py-2.5 px-5 text-right font-semibold text-gray-500 text-xs">
                                ৳{{ number_format($pnl['interest_expense'], 2) }}
                            </td>
                        </tr>

                        <tr class="text-gray-700 dark:text-gray-300">
                            <td class="py-2.5 px-8 flex items-center gap-2 text-xs uppercase tracking-wider">
                                <span>[ - ]</span> Non Operating Expense
                            </td>
                            <td class="py-2.5 px-5 text-right font-semibold text-gray-500 text-xs">
                                ৳{{ number_format($pnl['non_operating_expense'], 2) }}
                            </td>
                        </tr>

                        <!-- TOTAL EXPENSE -->
                        <tr class="bg-rose-50/40 dark:bg-rose-950/20 font-bold text-rose-800 dark:text-rose-300 border-t border-rose-100 dark:border-rose-900">
                            <td class="py-3 px-5 uppercase">TOTAL EXPENSE</td>
                            <td class="py-3 px-5 text-right font-black text-rose-600">
                                ৳{{ number_format($pnl['total_expense'], 2) }}
                            </td>
                        </tr>

                        <!-- NET PROFIT -->
                        <tr class="bg-primary-50 dark:bg-primary-950/40 font-black text-base border-t-2 border-primary-300 dark:border-primary-700">
                            <td class="py-4 px-5 uppercase tracking-wider text-gray-900 dark:text-white">NET PROFIT / LOSS</td>
                            <td class="py-4 px-5 text-right text-lg {{ $pnl['net_profit'] >= 0 ? 'text-primary-600 dark:text-primary-400' : 'text-rose-600' }}">
                                ৳{{ number_format($pnl['net_profit'], 2) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="p-3 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg text-xs text-gray-600 dark:text-gray-400">
            <span class="font-bold">Summary:</span> Net Profit = Revenue - Cost of Goods Sold (COGS) - Total Operating Expenses
        </div>
    </div>
</x-filament-panels::page>
