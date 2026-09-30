<x-filament-panels::page>
    <form wire:submit="create">
        {{ $this->form }}

        <div class="mt-6 flex justify-end gap-x-3">
            <x-filament::button type="submit" size="lg" icon="heroicon-o-check">
                Register Customer & Sync MikroTik
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
