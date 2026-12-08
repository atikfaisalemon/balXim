<x-filament-panels::page class="pop-management-page">
    <div class="pop-management-content flex min-w-0 flex-col gap-4">
        @if ($this->zone)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200 bg-white px-4 py-3 dark:border-white/10 dark:bg-gray-900">
                <div class="text-sm">
                    <span class="text-gray-500 dark:text-gray-400">POP Owner</span>
                    <span class="ms-2 font-semibold">{{ $this->zone->name }}</span>
                </div>
                <x-filament::link :href="\App\Filament\Resources\ZoneResource::getUrl('index')" icon="heroicon-m-arrow-left">
                    Zone List
                </x-filament::link>
            </div>
        @endif

        {{ $this->table }}

        @if ($this->canCreatePop())
            @include('filament.resources.pop-resource.components.create-form', [
                'form' => $this->creationForm,
                'submit' => 'createPop',
            ])
        @endif
    </div>
</x-filament-panels::page>

@pushOnce('styles')
    <style>
        .pop-management-page .fi-header-heading {
            font-size: 1.5rem !important;
            letter-spacing: -.025em !important;
        }

        .pop-management-content .fi-ta-ctn {
            border-radius: .75rem !important;
            box-shadow: none !important;
        }

        .pop-management-content .fi-ta-filters-above-content-ctn,
        .pop-management-content .fi-ta-pagination {
            background: #f4f7fb;
        }

        .pop-management-content .fi-ta-header-toolbar {
            flex-wrap: wrap;
            gap: .625rem 1rem;
        }

        .pop-management-content :is(.fi-ta-header-cell, .fi-ta-actions-header-cell) {
            background: #e8eff7 !important;
            border: 0 !important;
            border-bottom: 1px solid #ccd8e7 !important;
            padding: .625rem .75rem !important;
            text-transform: none !important;
            letter-spacing: 0 !important;
        }

        .pop-management-content .fi-ta-header-cell :is(span, button, svg) {
            color: #263b55 !important;
            stroke: currentColor !important;
        }

        .pop-management-content .fi-ta-cell {
            padding: 0 !important;
        }

        .pop-management-content .fi-ta-text,
        .pop-management-content .fi-ta-actions-cell > div {
            padding-block: .5rem;
        }

        .dark .pop-management-page .fi-header-heading,
        .dark .pop-management-content .fi-ta-header-cell :is(span, button, svg) {
            color: #e2e8f0 !important;
        }

        .dark .pop-management-content .fi-ta-ctn,
        .dark .pop-management-content .fi-ta-row:nth-child(even) {
            background: #111827 !important;
            border-color: #334155 !important;
        }

        .dark .pop-management-content .fi-ta-filters-above-content-ctn,
        .dark .pop-management-content .fi-ta-pagination,
        .dark .pop-management-content :is(.fi-ta-header-cell, .fi-ta-actions-header-cell),
        .dark .pop-management-content .fi-ta-row:hover {
            background: #1e293b !important;
            border-color: #334155 !important;
        }

        .dark .pop-management-content .fi-ta-cell {
            border-color: #334155 !important;
            color: #e2e8f0 !important;
        }
    </style>
@endPushOnce
