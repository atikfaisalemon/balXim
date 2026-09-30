<x-filament-panels::page>
    <div class="space-y-6">
        <div class="bg-pink-50 dark:bg-gray-800 border-l-4 border-pink-500 p-4 rounded-r-lg flex items-center justify-between">
            <div>
                <h4 class="font-bold text-pink-900 dark:text-pink-200">Mobile Banking Live Feeds (bKash, Nagad, Shurjopay)</h4>
                <p class="text-xs text-pink-700 dark:text-pink-300">Synchronized PGW and Paybill webhook events with auto-subscriber balance crediting.</p>
            </div>
            <span class="text-xs bg-white dark:bg-gray-700 px-3 py-1.5 rounded-full border border-pink-200 font-mono font-bold text-pink-700 dark:text-pink-300">
                Auto-Listener Active
            </span>
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
