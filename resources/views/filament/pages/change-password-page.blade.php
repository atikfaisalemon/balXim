<x-filament-panels::page>
    <div class="max-w-2xl">
        <form wire:submit="submit" class="space-y-6">
            {{ $this->form }}

            <div class="flex justify-end">
                <x-filament::button type="submit" icon="heroicon-o-lock-closed">
                    Update Password
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
