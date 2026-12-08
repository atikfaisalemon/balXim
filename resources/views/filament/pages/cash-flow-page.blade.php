<x-filament-panels::page>
    <div class="cash-flow-report space-y-6">
        <!-- Date and POP Filter -->
        <div class="cash-flow-filters bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 flex flex-wrap gap-4 items-end">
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

        @php $cf = $this->cashFlowData; @endphp

        <!-- Cash Flow Table replicating maXim cashflow -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="overflow-x-auto">
                <table role="table" class="mobile-card-table w-full text-left text-sm">
                    <thead role="rowgroup" class="bg-gray-50 dark:bg-gray-900 text-xs uppercase font-bold text-gray-700 dark:text-gray-300 border-b border-gray-200 dark:border-gray-700">
                        <tr role="row">
                            <th role="columnheader" class="py-3.5 px-4">Name</th>
                            <th role="columnheader" class="py-3.5 px-4 text-right">Opening Balance(OB)</th>
                            <th role="columnheader" class="py-3.5 px-4 text-right text-emerald-600">Inflow</th>
                            <th role="columnheader" class="py-3.5 px-4 text-right text-blue-600">bank2bank in</th>
                            <th role="columnheader" class="py-3.5 px-4 text-right text-amber-600">Outflow</th>
                            <th role="columnheader" class="py-3.5 px-4 text-right text-purple-600">bank2bank out</th>
                            <th role="columnheader" class="py-3.5 px-4 text-right text-rose-600">Expense</th>
                            <th role="columnheader" class="py-3.5 px-4 text-right font-black">Closing Balance(CB)</th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup" class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($cf['rows'] as $row)
                            <tr role="row" class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                <td role="cell" class="py-3 px-4 font-bold text-gray-900 dark:text-white">{{ $row['name'] }}</td>
                                <td role="cell" data-mobile-label="Opening balance" class="py-3 px-4 text-right text-gray-700 dark:text-gray-300">৳{{ number_format($row['ob'], 2) }}</td>
                                <td role="cell" data-mobile-label="Inflow" class="py-3 px-4 text-right font-semibold text-emerald-600">৳{{ number_format($row['inflow'], 2) }}</td>
                                <td role="cell" data-mobile-label="Bank-to-bank in" class="py-3 px-4 text-right font-semibold text-blue-600">৳{{ number_format($row['b2b_in'], 2) }}</td>
                                <td role="cell" data-mobile-label="Outflow" class="py-3 px-4 text-right font-semibold text-amber-600">৳{{ number_format($row['outflow'], 2) }}</td>
                                <td role="cell" data-mobile-label="Bank-to-bank out" class="py-3 px-4 text-right font-semibold text-purple-600">৳{{ number_format($row['b2b_out'], 2) }}</td>
                                <td role="cell" data-mobile-label="Expense" class="py-3 px-4 text-right font-semibold text-rose-600">৳{{ number_format($row['expense'], 2) }}</td>
                                <td role="cell" data-mobile-label="Closing balance" class="py-3 px-4 text-right font-black text-gray-900 dark:text-white">৳{{ number_format($row['cb'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot role="rowgroup" class="bg-gray-100 dark:bg-gray-900 font-bold text-sm text-gray-900 dark:text-white border-t-2 border-gray-300 dark:border-gray-700">
                        <tr role="row">
                            <td role="cell" class="py-3.5 px-4 uppercase">Total</td>
                            <td role="cell" data-mobile-label="Opening balance" class="py-3.5 px-4 text-right">৳{{ number_format($cf['totals']['ob'], 2) }}</td>
                            <td role="cell" data-mobile-label="Inflow" class="py-3.5 px-4 text-right text-emerald-600">৳{{ number_format($cf['totals']['inflow'], 2) }}</td>
                            <td role="cell" data-mobile-label="Bank-to-bank in" class="py-3.5 px-4 text-right text-blue-600">৳{{ number_format($cf['totals']['b2b_in'], 2) }}</td>
                            <td role="cell" data-mobile-label="Outflow" class="py-3.5 px-4 text-right text-amber-600">৳{{ number_format($cf['totals']['outflow'], 2) }}</td>
                            <td role="cell" data-mobile-label="Bank-to-bank out" class="py-3.5 px-4 text-right text-purple-600">৳{{ number_format($cf['totals']['b2b_out'], 2) }}</td>
                            <td role="cell" data-mobile-label="Expense" class="py-3.5 px-4 text-right text-rose-600">৳{{ number_format($cf['totals']['expense'], 2) }}</td>
                            <td role="cell" data-mobile-label="Closing balance" class="py-3.5 px-4 text-right font-black text-primary-600 dark:text-primary-400">৳{{ number_format($cf['totals']['cb'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="p-3 bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-900 rounded-lg text-xs text-blue-700 dark:text-blue-300">
            <span class="font-bold">Formula:</span> Closing Balance (CB) = Opening Balance (OB) + Inflow + bank2bank in - Outflow - bank2bank out - Expense
        </div>
    </div>
</x-filament-panels::page>
