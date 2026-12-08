<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Date and POP Filters -->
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

        @php $d = $this->detailData; @endphp

        <!-- 3 Replicated Tables Matching maXim cashflowsumm -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- 1. Home User Table -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden flex flex-col justify-between">
                <div>
                    <div class="p-3 bg-emerald-50 dark:bg-emerald-950/40 border-b border-emerald-100 dark:border-emerald-900">
                        <h4 class="font-bold text-sm text-emerald-800 dark:text-emerald-300 uppercase tracking-wider">Home User Collections</h4>
                    </div>
                    <table class="w-full text-left text-xs">
                        <thead class="bg-gray-50 dark:bg-gray-900/50 uppercase font-semibold text-gray-500 border-b border-gray-200 dark:border-gray-700">
                            <tr>
                                <th class="py-2.5 px-3">Action Type</th>
                                <th class="py-2.5 px-3 text-center">Trnx</th>
                                <th class="py-2.5 px-3 text-center">Users</th>
                                <th class="py-2.5 px-3 text-right">Rcv Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr>
                                <td class="py-2.5 px-3 font-medium">{{ $d['home_user']['action_type'] }}</td>
                                <td class="py-2.5 px-3 text-center">{{ $d['home_user']['trnx_count'] }}</td>
                                <td class="py-2.5 px-3 text-center">{{ $d['home_user']['user_count'] }}</td>
                                <td class="py-2.5 px-3 text-right font-bold text-emerald-600">৳{{ number_format($d['home_user']['received_amount'], 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="p-3 bg-gray-50 dark:bg-gray-900 border-t border-gray-200 dark:border-gray-700 flex justify-between font-bold text-xs">
                    <span>Total Home Collections:</span>
                    <span class="text-emerald-600">৳{{ number_format($d['home_user']['received_amount'], 2) }}</span>
                </div>
            </div>

            <!-- 2. Corporate User Table -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden flex flex-col justify-between">
                <div>
                    <div class="p-3 bg-blue-50 dark:bg-blue-950/40 border-b border-blue-100 dark:border-blue-900">
                        <h4 class="font-bold text-sm text-blue-800 dark:text-blue-300 uppercase tracking-wider">Corporate Collections</h4>
                    </div>
                    <table class="w-full text-left text-xs">
                        <thead class="bg-gray-50 dark:bg-gray-900/50 uppercase font-semibold text-gray-500 border-b border-gray-200 dark:border-gray-700">
                            <tr>
                                <th class="py-2.5 px-3">Action Type</th>
                                <th class="py-2.5 px-3 text-center">Total Trnx</th>
                                <th class="py-2.5 px-3 text-right">Rcv Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr>
                                <td class="py-2.5 px-3 font-medium">{{ $d['corporate_user']['action_type'] }}</td>
                                <td class="py-2.5 px-3 text-center">{{ $d['corporate_user']['trnx_count'] }}</td>
                                <td class="py-2.5 px-3 text-right font-bold text-blue-600">৳{{ number_format($d['corporate_user']['received_amount'], 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="p-3 bg-gray-50 dark:bg-gray-900 border-t border-gray-200 dark:border-gray-700 flex justify-between font-bold text-xs">
                    <span>Total Corporate:</span>
                    <span class="text-blue-600">৳{{ number_format($d['corporate_user']['received_amount'], 2) }}</span>
                </div>
            </div>

            <!-- 3. SDT / ZONE Table -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden flex flex-col justify-between">
                <div>
                    <div class="p-3 bg-amber-50 dark:bg-amber-950/40 border-b border-amber-100 dark:border-amber-900">
                        <h4 class="font-bold text-sm text-amber-800 dark:text-amber-300 uppercase tracking-wider">SDT / ZONE Collections</h4>
                    </div>
                    <table class="w-full text-left text-xs">
                        <thead class="bg-gray-50 dark:bg-gray-900/50 uppercase font-semibold text-gray-500 border-b border-gray-200 dark:border-gray-700">
                            <tr>
                                <th class="py-2.5 px-3">Action Type</th>
                                <th class="py-2.5 px-3 text-center">Total Trnx</th>
                                <th class="py-2.5 px-3 text-right">Received Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr>
                                <td class="py-2.5 px-3 font-medium">Settlement to Main Panel</td>
                                <td class="py-2.5 px-3 text-center">{{ $d['zone']['trnx_count'] }}</td>
                                <td class="py-2.5 px-3 text-right font-bold text-amber-600">৳{{ number_format($d['zone']['bill_amount'], 2) }}</td>
                            </tr>
                            <tr>
                                <td class="py-2.5 px-3 font-medium">Reseller Customer Payments</td>
                                <td class="py-2.5 px-3 text-center">{{ $d['zone']['customer_payment_count'] }}</td>
                                <td class="py-2.5 px-3 text-right font-bold text-amber-600">৳{{ number_format($d['zone']['customer_payment_amount'], 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="p-3 bg-gray-50 dark:bg-gray-900 border-t border-gray-200 dark:border-gray-700 flex justify-between font-bold text-xs">
                    <span>Settlements to Main Panel</span>
                    <span class="text-amber-600">৳{{ number_format($d['zone']['bill_amount'], 2) }}</span>
                </div>
            </div>
        </div>

        <!-- Cash Flow Summary Section Matching maXim bottom table -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="p-3.5 bg-gray-50 dark:bg-gray-900/80 border-b border-gray-200 dark:border-gray-700">
                <h4 class="font-bold text-sm text-gray-800 dark:text-gray-200 uppercase tracking-wider">Cash Flow Summary</h4>
            </div>
            <table class="w-full text-left text-sm">
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800 font-medium">
                    <tr>
                        <td class="py-3 px-5 text-gray-700 dark:text-gray-300">Opening Balance</td>
                        <td class="py-3 px-5 text-right font-bold text-gray-900 dark:text-white">৳{{ number_format($d['summary']['ob'], 2) }}</td>
                    </tr>
                    <tr>
                        <td class="py-3 px-5 text-emerald-600 font-semibold">Total Inflow</td>
                        <td class="py-3 px-5 text-right font-bold text-emerald-600">৳{{ number_format($d['summary']['inflow'], 2) }}</td>
                    </tr>
                    <tr>
                        <td class="py-3 px-5 text-amber-600 font-semibold">Total Outflow</td>
                        <td class="py-3 px-5 text-right font-bold text-amber-600">৳{{ number_format($d['summary']['outflow'], 2) }}</td>
                    </tr>
                    <tr>
                        <td class="py-3 px-5 text-blue-600 font-semibold">Total Internal Transfer</td>
                        <td class="py-3 px-5 text-right font-bold text-blue-600">৳{{ number_format($d['summary']['internal'], 2) }}</td>
                    </tr>
                    <tr>
                        <td class="py-3 px-5 text-rose-600 font-semibold">Total Expense</td>
                        <td class="py-3 px-5 text-right font-bold text-rose-600">৳{{ number_format($d['summary']['expense'], 2) }}</td>
                    </tr>
                    <tr class="bg-gray-50 dark:bg-gray-900/80 text-base font-bold">
                        <td class="py-4 px-5 uppercase">Closing Balance</td>
                        <td class="py-4 px-5 text-right font-black text-primary-600 dark:text-primary-400">৳{{ number_format($d['summary']['cb'], 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
