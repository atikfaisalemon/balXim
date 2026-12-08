@php($pop = $getRecord())

<div class="fi-ta-text flex flex-wrap items-center gap-x-2 gap-y-1 px-3 py-2 text-sm">
    <span>{{ $pop->router_label }}</span>

    @if (\App\Filament\Resources\PopResource::canCreate())
        <x-filament::link
            tag="button"
            size="sm"
            wire:click="mountTableAction('assign_router', {{ $pop->getKey() }})"
            :aria-label="($pop->router ? 'Edit router for ' : 'Attach router to ') . $pop->name"
        >
            {{ $pop->router ? 'Edit' : 'Attach Router' }}
        </x-filament::link>
    @endif
</div>
