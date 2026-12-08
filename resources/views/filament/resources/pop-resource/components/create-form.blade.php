<x-filament::section id="create-pop" class="pop-create-form" icon="heroicon-o-plus-circle">
    <x-slot name="heading">Create POP</x-slot>

    <x-filament-panels::form wire:submit="{{ $submit }}">
        {{ $form }}

        <div class="flex justify-end border-t border-gray-200 pt-4 dark:border-white/10">
            <x-filament::button type="submit" wire:target="{{ $submit }}" icon="heroicon-m-arrow-right" icon-position="after">
                Next
            </x-filament::button>
        </div>
    </x-filament-panels::form>
</x-filament::section>

@pushOnce('styles')
    <style>
        .pop-create-form.fi-section {
            border-radius: .75rem !important;
            box-shadow: none !important;
            scroll-margin-top: 5rem;
        }

        .pop-create-form .fi-section-header {
            background: #e8eff7;
        }

        .pop-create-form .fi-fo-component-ctn {
            row-gap: .75rem;
        }

        .pop-create-form .fi-fo-field-wrp > div {
            align-items: baseline;
        }

        .dark .pop-create-form.fi-section {
            background: #111827 !important;
            border-color: #334155 !important;
        }

        .dark .pop-create-form .fi-section-header {
            background: #1e293b;
        }

        .dark .pop-create-form .fi-section-header-title {
            color: #e2e8f0 !important;
        }
    </style>
@endPushOnce
