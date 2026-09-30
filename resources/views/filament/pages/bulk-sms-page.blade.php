<x-filament-panels::page>
    <form wire:submit="sendCampaign" class="space-y-6">
        <div class="bg-amber-50 dark:bg-gray-800 border-l-4 border-amber-500 p-4 rounded-r-lg flex items-center justify-between">
            <div>
                <h4 class="font-bold text-amber-900 dark:text-amber-200">Bulk Dispatch Engine</h4>
                <p class="text-sm text-amber-700 dark:text-amber-400">
                    Estimated Recipients: <strong class="text-lg">{{ $estimatedRecipients }}</strong> mobile numbers.
                </p>
            </div>
            <x-filament::button type="submit" color="primary" icon="heroicon-o-paper-airplane">
                Dispatch Broadcast Now
            </x-filament::button>
        </div>

        {{ $this->form }}
    </form>
</x-filament-panels::page>
