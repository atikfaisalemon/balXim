<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Date & Category Filter Bar -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 flex flex-wrap gap-4 items-end">
            <div>
                <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 block mb-1">From Date</label>
                <input type="date" wire:model.live="startDate" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm py-1.5 px-3">
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 block mb-1">To Date</label>
                <input type="date" wire:model.live="endDate" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm py-1.5 px-3">
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 block mb-1">Category</label>
                <select wire:model.live="category" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm py-1.5 px-3">
                    <option value="all">ALL CATEGORIES</option>
                    <option value="inflow">IN FLOW</option>
                    <option value="outflow">OUT FLOW</option>
                    <option value="expense">EXPENSE</option>
                    <option value="internal">INTERNAL TRANSFER</option>
                </select>
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 block mb-1">Audit Status</label>
                <select wire:model.live="status" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm py-1.5 px-3">
                    <option value="all">ALL STATUSES</option>
                    <option value="raw">Raw</option>
                    <option value="checked">Checked</option>
                    <option value="approved">Approved</option>
                </select>
            </div>
        </div>

        <!-- Metric Cards -->
        @php $m = $this->metrics; @endphp
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-gray-800 p-4 rounded-xl border border-emerald-100 dark:border-emerald-900 shadow-sm">
                <span class="text-xs font-medium text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">Total Inflow</span>
                <p class="text-2xl font-bold text-emerald-700 dark:text-emerald-300 mt-1">৳{{ number_format($m['inflow'], 2) }}</p>
            </div>
            <div class="bg-white dark:bg-gray-800 p-4 rounded-xl border border-amber-100 dark:border-amber-900 shadow-sm">
                <span class="text-xs font-medium text-amber-600 dark:text-amber-400 uppercase tracking-wider">Total Outflow</span>
                <p class="text-2xl font-bold text-amber-700 dark:text-amber-300 mt-1">৳{{ number_format($m['outflow'], 2) }}</p>
            </div>
            <div class="bg-white dark:bg-gray-800 p-4 rounded-xl border border-rose-100 dark:border-rose-900 shadow-sm">
                <span class="text-xs font-medium text-rose-600 dark:text-rose-400 uppercase tracking-wider">Total Expense</span>
                <p class="text-2xl font-bold text-rose-700 dark:text-rose-300 mt-1">৳{{ number_format($m['expense'], 2) }}</p>
            </div>
            <div class="bg-white dark:bg-gray-800 p-4 rounded-xl border border-blue-100 dark:border-blue-900 shadow-sm">
                <span class="text-xs font-medium text-blue-600 dark:text-blue-400 uppercase tracking-wider">Net Movement</span>
                <p class="text-2xl font-bold {{ $m['net'] >= 0 ? 'text-blue-700 dark:text-blue-300' : 'text-rose-700 dark:text-rose-300' }} mt-1">
                    ৳{{ number_format($m['net'], 2) }}
                </p>
            </div>
        </div>

        <!-- Table -->
        {{ $this->table }}
    </div>
</x-filament-panels::page>
