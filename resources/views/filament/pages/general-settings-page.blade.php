<x-filament-panels::page>
    <form wire:submit="submit" class="space-y-6">
        {{ $this->form }}

        <div class="flex justify-end">
            <x-filament::button type="submit" icon="heroicon-o-check">
                Save System Settings
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
