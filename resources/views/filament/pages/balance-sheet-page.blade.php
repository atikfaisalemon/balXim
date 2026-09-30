<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Date Pickers -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 flex flex-wrap gap-4 items-end">
            <div>
                <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 block mb-1">Start Date</label>
                <input type="date" wire:model.live="startDate" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm py-1.5 px-3">
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 block mb-1">End Date</label>
                <input type="date" wire:model.live="endDate" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm py-1.5 px-3">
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

        @php $bs = $this->balanceSheetData; @endphp

        <!-- Replicated Balance Sheet Table from maXim bsheet -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="p-4 bg-gray-50 dark:bg-gray-900/80 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center">
                <h3 class="font-bold text-base text-gray-800 dark:text-gray-200 uppercase tracking-wide">
                    Balance Sheet on {{ $bs['date1'] }} and {{ $bs['date2'] }}
                </h3>
                <span class="text-xs text-gray-500">Currency: BDT (৳)</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-100/70 dark:bg-gray-900/40 text-xs uppercase font-bold text-gray-600 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="py-3 px-5">Account</th>
                            <th class="py-3 px-5 text-right">On {{ $bs['date1'] }}</th>
                            <th class="py-3 px-5 text-right">On {{ $bs['date2'] }}</th>
                            <th class="py-3 px-5 text-right">Changes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 font-medium">
                        <!-- 1. ASSET -->
                        <tr class="bg-primary-50/40 dark:bg-primary-950/20 font-bold text-gray-900 dark:text-white">
                            <td class="py-3 px-5 flex items-center gap-2">
                                <span class="text-primary-600">[ • ]</span> Asset
                            </td>
                            <td class="py-3 px-5 text-right">৳{{ number_format($bs['assets']['d1'], 2) }}</td>
                            <td class="py-3 px-5 text-right">৳{{ number_format($bs['assets']['d2'], 2) }}</td>
                            <td class="py-3 px-5 text-right {{ $bs['assets']['change'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                ৳{{ number_format($bs['assets']['change'], 2) }}
                            </td>
                        </tr>
                        <tr class="text-gray-600 dark:text-gray-300">
                            <td class="py-2.5 px-8 font-normal text-xs uppercase tracking-wider">└── Current Asset (Cash, Bank & Receivables)</td>
                            <td class="py-2.5 px-5 text-right text-xs">৳{{ number_format($bs['assets']['d1'], 2) }}</td>
                            <td class="py-2.5 px-5 text-right text-xs">৳{{ number_format($bs['assets']['d2'], 2) }}</td>
                            <td class="py-2.5 px-5 text-right text-xs {{ $bs['assets']['change'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                ৳{{ number_format($bs['assets']['change'], 2) }}
                            </td>
                        </tr>

                        <!-- 2. LIABILITY -->
                        <tr class="bg-amber-50/40 dark:bg-amber-950/20 font-bold text-gray-900 dark:text-white">
                            <td class="py-3 px-5 flex items-center gap-2">
                                <span class="text-amber-600">[ • ]</span> Liability
                            </td>
                            <td class="py-3 px-5 text-right">৳{{ number_format($bs['liabilities']['d1'], 2) }}</td>
                            <td class="py-3 px-5 text-right">৳{{ number_format($bs['liabilities']['d2'], 2) }}</td>
                            <td class="py-3 px-5 text-right {{ $bs['liabilities']['change'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                ৳{{ number_format($bs['liabilities']['change'], 2) }}
                            </td>
                        </tr>
                        <tr class="text-gray-600 dark:text-gray-300">
                            <td class="py-2.5 px-8 font-normal text-xs uppercase tracking-wider">└── Current Liability (Payables & Customer Overdrafts)</td>
                            <td class="py-2.5 px-5 text-right text-xs">৳{{ number_format($bs['liabilities']['d1'], 2) }}</td>
                            <td class="py-2.5 px-5 text-right text-xs">৳{{ number_format($bs['liabilities']['d2'], 2) }}</td>
                            <td class="py-2.5 px-5 text-right text-xs {{ $bs['liabilities']['change'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                ৳{{ number_format($bs['liabilities']['change'], 2) }}
                            </td>
                        </tr>

                        <!-- 3. EQUITY -->
                        <tr class="bg-blue-50/40 dark:bg-blue-950/20 font-bold text-gray-900 dark:text-white">
                            <td class="py-3 px-5 flex items-center gap-2">
                                <span class="text-blue-600">[ • ]</span> Equity
                            </td>
                            <td class="py-3 px-5 text-right">৳{{ number_format($bs['equity']['d1'], 2) }}</td>
                            <td class="py-3 px-5 text-right">৳{{ number_format($bs['equity']['d2'], 2) }}</td>
                            <td class="py-3 px-5 text-right {{ $bs['equity']['change'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                ৳{{ number_format($bs['equity']['change'], 2) }}
                            </td>
                        </tr>

                        <!-- 4. PROFIT / LOSS -->
                        <tr class="bg-emerald-50/40 dark:bg-emerald-950/20 font-bold text-gray-900 dark:text-white">
                            <td class="py-3 px-5 flex items-center gap-2">
                                <span class="text-emerald-600">[ • ]</span> Profit / Loss
                            </td>
                            <td class="py-3 px-5 text-right">৳{{ number_format($bs['pnl']['d1'], 2) }}</td>
                            <td class="py-3 px-5 text-right">৳{{ number_format($bs['pnl']['d2'], 2) }}</td>
                            <td class="py-3 px-5 text-right font-black {{ $bs['pnl']['change'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                ৳{{ number_format($bs['pnl']['change'], 2) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="p-3 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg text-xs text-gray-600 dark:text-gray-400">
            <span class="font-bold">Accounting Equation:</span> Total Assets = Total Liabilities + Total Equity + Retained Profit/Loss
        </div>
    </div>
</x-filament-panels::page>
