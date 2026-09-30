<x-filament-panels::page>
    <div class="space-y-6">
        <div class="bg-emerald-50 dark:bg-gray-800 border-l-4 border-emerald-500 p-4 rounded-r-lg">
            <h4 class="font-bold text-emerald-900 dark:text-emerald-200">Upstream Vendor Payment Disbursements</h4>
            <p class="text-xs text-emerald-700 dark:text-emerald-300 mt-0.5">Historical log of bandwidth transit payments to IIG, NTTN, and fiber lease providers.</p>
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
