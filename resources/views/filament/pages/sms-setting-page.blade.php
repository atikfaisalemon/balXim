<x-filament-panels::page>
    <form wire:submit="submit" class="space-y-6">
        <div class="bg-blue-50 dark:bg-gray-800 border-l-4 border-blue-500 p-4 rounded-r-lg">
            <h4 class="font-semibold text-blue-800 dark:text-blue-300">Supported SMS Placeholders:</h4>
            <div class="mt-2 flex flex-wrap gap-2 text-xs">
                <code class="bg-white dark:bg-gray-700 px-2 py-1 rounded border border-blue-200">#CUSTOMER_ID#</code>
                <code class="bg-white dark:bg-gray-700 px-2 py-1 rounded border border-blue-200">#USERNAME#</code>
                <code class="bg-white dark:bg-gray-700 px-2 py-1 rounded border border-blue-200">#NAME#</code>
                <code class="bg-white dark:bg-gray-700 px-2 py-1 rounded border border-blue-200">#EXPIRY_DATE#</code>
                <code class="bg-white dark:bg-gray-700 px-2 py-1 rounded border border-blue-200">#EXPIRY_DATE-1#</code>
                <code class="bg-white dark:bg-gray-700 px-2 py-1 rounded border border-blue-200">#AMOUNT#</code>
                <code class="bg-white dark:bg-gray-700 px-2 py-1 rounded border border-blue-200">#BALANCE#</code>
                <code class="bg-white dark:bg-gray-700 px-2 py-1 rounded border border-blue-200">#DUE+RATE#</code>
                <code class="bg-white dark:bg-gray-700 px-2 py-1 rounded border border-blue-200">#PACKAGE#</code>
            </div>
        </div>

        <fieldset @disabled(! $this::canSave())>
            {{ $this->form }}
        </fieldset>

        @if ($this::canSave())
            <div class="flex justify-end">
                <x-filament::button type="submit" icon="heroicon-o-check">
                    Save SMS Settings
                </x-filament::button>
            </div>
        @endif
    </form>
</x-filament-panels::page>
