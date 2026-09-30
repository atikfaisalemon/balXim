<x-filament-panels::page>
    <div class="space-y-6">
        <div class="bg-indigo-50 dark:bg-gray-800 border-l-4 border-indigo-500 p-4 rounded-r-lg">
            <h4 class="font-bold text-indigo-900 dark:text-indigo-200">Online Payment Gateway (PGW) Reconciliation</h4>
            <p class="text-xs text-indigo-700 dark:text-indigo-300 mt-0.5">Summary of all online digital checkouts (bKash Checkout, Nagad PGW, SSLCommerz) with settled fees.</p>
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
