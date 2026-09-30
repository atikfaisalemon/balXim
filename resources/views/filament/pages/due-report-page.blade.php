<x-filament-panels::page>
    <div class="space-y-6">
        @php
            $totalDueCustomers = \App\Models\Subscriber::where('balance', '<', 0)->count();
            $totalDueAmount = abs(\App\Models\Subscriber::where('balance', '<', 0)->sum('balance'));
            $overdueCount = \App\Models\Subscriber::where('balance', '<', 0)->where('expiry_date', '<', now())->count();
        @endphp

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="fi-ta-header p-4 rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Due Subscribers</span>
                <p class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ number_format($totalDueCustomers) }}</p>
                <span class="text-xs text-danger-600 dark:text-danger-400 font-medium">Pending collection</span>
            </div>

            <div class="fi-ta-header p-4 rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Outstanding Amount</span>
                <p class="text-2xl font-bold text-danger-600 dark:text-danger-400 mt-1">৳{{ number_format($totalDueAmount, 2) }}</p>
                <span class="text-xs text-gray-500 dark:text-gray-400">Uncollected receivables</span>
            </div>

            <div class="fi-ta-header p-4 rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Expired & Overdue</span>
                <p class="text-2xl font-bold text-warning-600 dark:text-warning-400 mt-1">{{ number_format($overdueCount) }}</p>
                <span class="text-xs text-warning-600 dark:text-warning-400">Service interrupted or pending cutoff</span>
            </div>
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
