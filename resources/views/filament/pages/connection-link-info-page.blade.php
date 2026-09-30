<x-filament-panels::page>
    <div class="space-y-6">
        <div class="bg-teal-50 dark:bg-gray-800 border-l-4 border-teal-500 p-4 rounded-r-lg">
            <h4 class="font-bold text-teal-900 dark:text-teal-200">Subscriber Physical & Optical Connection Link Info</h4>
            <p class="text-xs text-teal-700 dark:text-teal-300 mt-0.5">Comprehensive audit of drop cable cores, optical loss (LS), distribution splitters, and customer CPE equipment.</p>
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
