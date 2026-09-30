<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Alphabet Quick Bar (maXim style: _ 0 1 2 ... A B C ... Z) -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-3 shadow-sm border border-gray-100 dark:border-gray-700 overflow-x-auto">
            <div class="flex items-center gap-1 text-xs font-semibold">
                <span class="text-gray-400 mr-2 uppercase">Alphabet:</span>
                @foreach(array_merge(['_'], range(0, 9), range('A', 'Z')) as $char)
                    <button 
                        type="button" 
                        wire:click="setAlphabet('{{ $char }}')" 
                        class="px-2 py-1 rounded transition-colors {{ ($alphabetFilter === $char || ($char === '_' && empty($alphabetFilter))) ? 'bg-primary-600 text-white font-bold' : 'hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300' }}">
                        {{ $char }}
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Filter and Account Selection Controls -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm border border-gray-100 dark:border-gray-700 grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <div>
                <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 block mb-1">Select Cash / Bank Account</label>
                <select wire:change="selectAccount('cash_account', $event.target.value)" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm py-1.5 px-3">
                    <option value="">-- Cash/Bank Drawers --</option>
                    @foreach($this->accountsList['cash_accounts'] as $ca)
                        <option value="{{ $ca->id }}" {{ ($selectedType === 'cash_account' && $selectedId == $ca->id) ? 'selected' : '' }}>
                            {{ $ca->name }} (৳{{ number_format($ca->current_balance, 2) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 block mb-1">Select Chart of Account Head</label>
                <select wire:change="selectAccount('account_head', $event.target.value)" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm py-1.5 px-3">
                    <option value="">-- Account Heads --</option>
                    @foreach($this->accountsList['heads'] as $head)
                        <option value="{{ $head->id }}" {{ ($selectedType === 'account_head' && $selectedId == $head->id) ? 'selected' : '' }}>
                            [{{ $head->code }}] {{ $head->name }} ({{ strtoupper($head->type) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-2">
                <div>
                    <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 block mb-1">From Date</label>
                    <input type="date" wire:model.live="fromDate" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm py-1.5 px-3">
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 block mb-1">To Date</label>
                    <input type="date" wire:model.live="toDate" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm py-1.5 px-3">
                </div>
            </div>

            <div>
                <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 block mb-1">Voucher Type</label>
                <select wire:model.live="voucherType" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm py-1.5 px-3">
                    <option value="all">Any Types</option>
                    <option value="receipt">RECEIPT</option>
                    <option value="payment">PAYMENT</option>
                    <option value="contra">CONTRA</option>
                    <option value="expense">EXPENSE</option>
                    <option value="journal">JOURNAL</option>
                </select>
            </div>
        </div>

        @php $report = $this->reportData; @endphp

        <!-- Ledger Header Statement -->
        <div class="bg-primary-50 dark:bg-primary-950/40 p-4 rounded-xl border border-primary-100 dark:border-primary-900 flex justify-between items-center">
            <div>
                <span class="text-xs uppercase tracking-wider text-primary-600 dark:text-primary-400 font-semibold">Ledger Account</span>
                <h3 class="text-xl font-bold text-gray-900 dark:text-white">{{ $report['account_name'] }}</h3>
                <span class="text-xs text-gray-500">Period: {{ $fromDate }} to {{ $toDate }}</span>
            </div>
            <div class="text-right">
                <span class="text-xs text-gray-500 uppercase">Current Ledger Balance</span>
                <p class="text-2xl font-black text-primary-700 dark:text-primary-300">৳{{ number_format($report['closing_balance'], 2) }}</p>
            </div>
        </div>

        <!-- Ledger Transactions Table -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-900/50 text-xs uppercase font-bold text-gray-600 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="py-3 px-4">Voucher No</th>
                            <th class="py-3 px-4">Date</th>
                            <th class="py-3 px-4">Entry By</th>
                            <th class="py-3 px-4">Description / Particulars</th>
                            <th class="py-3 px-4 text-right">Debit [BDT]</th>
                            <th class="py-3 px-4 text-right">Credit [BDT]</th>
                            <th class="py-3 px-4 text-right">Balance [BDT]</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <!-- Opening Balance Row -->
                        <tr class="bg-gray-50/70 dark:bg-gray-900/30 font-semibold text-gray-700 dark:text-gray-300">
                            <td class="py-2.5 px-4 italic" colspan="4">Opening Balance (as of {{ $fromDate }})</td>
                            <td class="py-2.5 px-4 text-right">-</td>
                            <td class="py-2.5 px-4 text-right">-</td>
                            <td class="py-2.5 px-4 text-right font-bold text-gray-900 dark:text-white">৳{{ number_format($report['opening_balance'], 2) }}</td>
                        </tr>

                        @forelse($report['entries'] as $entry)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                <td class="py-2.5 px-4 font-mono font-medium text-primary-600 dark:text-primary-400">{{ $entry['voucher_no'] }}</td>
                                <td class="py-2.5 px-4 text-gray-500 whitespace-nowrap">{{ $entry['date'] }}</td>
                                <td class="py-2.5 px-4 text-gray-600 dark:text-gray-300">{{ $entry['entry_by'] }}</td>
                                <td class="py-2.5 px-4 text-gray-800 dark:text-gray-200">{{ $entry['description'] }}</td>
                                <td class="py-2.5 px-4 text-right font-medium {{ $entry['debit'] > 0 ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-gray-400' }}">
                                    {{ $entry['debit'] > 0 ? number_format($entry['debit'], 2) : '0.00' }}
                                </td>
                                <td class="py-2.5 px-4 text-right font-medium {{ $entry['credit'] > 0 ? 'text-rose-600 dark:text-rose-400 font-bold' : 'text-gray-400' }}">
                                    {{ $entry['credit'] > 0 ? number_format($entry['credit'], 2) : '0.00' }}
                                </td>
                                <td class="py-2.5 px-4 text-right font-bold text-gray-900 dark:text-white">
                                    ৳{{ number_format($entry['balance'], 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-gray-400 italic">No ledger transactions found for this account in the selected date range.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-gray-50 dark:bg-gray-900 font-bold text-sm text-gray-900 dark:text-white border-t-2 border-gray-300 dark:border-gray-700">
                        <tr>
                            <td class="py-3 px-4 uppercase" colspan="4">Total</td>
                            <td class="py-3 px-4 text-right text-emerald-600 dark:text-emerald-400">৳{{ number_format($report['total_debit'], 2) }}</td>
                            <td class="py-3 px-4 text-right text-rose-600 dark:text-rose-400">৳{{ number_format($report['total_credit'], 2) }}</td>
                            <td class="py-3 px-4 text-right text-primary-600 dark:text-primary-400">৳{{ number_format($report['closing_balance'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
