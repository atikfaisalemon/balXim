<x-filament-panels::page>
    <div class="space-y-6">
        <div class="bg-blue-50 dark:bg-gray-800 border-l-4 border-blue-500 p-4 rounded-r-lg">
            <h4 class="font-bold text-blue-900 dark:text-blue-200">Automated Customer Scheduled Actions</h4>
            <p class="text-xs text-blue-700 dark:text-blue-300 mt-0.5">Automated queue for future subscriber disconnects, package migrations, and discount triggers executed by daily cron.</p>
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
