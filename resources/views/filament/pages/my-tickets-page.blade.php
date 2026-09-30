<x-filament-panels::page>
    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-800 p-4 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 flex items-center justify-between">
            <div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">My Active & Assigned Tickets</h3>
                <p class="text-sm text-gray-500">Tickets currently assigned to you or opened by you requiring attention.</p>
            </div>
            <x-filament::button href="/admin/create-ticket-page" tag="a" icon="heroicon-o-plus">
                Create New Ticket
            </x-filament::button>
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
