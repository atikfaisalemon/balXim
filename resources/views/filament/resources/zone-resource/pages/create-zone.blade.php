<x-filament-panels::page class="fi-resource-create-record-page fi-resource-zones">
    <section class="zone-create mx-auto w-full rounded-xl border border-gray-200 bg-white dark:border-white/10 dark:bg-gray-900" aria-labelledby="zone-create-heading">
        <header class="border-b border-gray-200 px-4 py-4 dark:border-white/10 sm:px-6">
            <h1 id="zone-create-heading" class="text-lg font-semibold">Create SDT/Zone</h1>
        </header>

        <x-filament-panels::form
            id="form"
            :wire:key="$this->getId() . '.forms.' . $this->getFormStatePath()"
            wire:submit="create"
        >
            <div class="zone-create-fields px-4 pt-4 sm:px-6">
                {{ $this->form }}
            </div>

            <div class="zone-create-actions border-t border-gray-200 px-4 py-4 dark:border-white/10 sm:px-6">
                <x-filament-panels::form.actions :actions="$this->getCachedFormActions()" :full-width="false" />
            </div>
        </x-filament-panels::form>
    </section>

    <style>
        .zone-create {
            max-width: 64rem;
        }

        .zone-create-fields .fi-fo-component-ctn {
            row-gap: .5rem;
        }

        .zone-create-fields .fi-fo-field-wrp-label sup {
            display: none;
        }

        .zone-create-fields .fi-fo-field-wrp-label {
            white-space: normal;
        }

        .zone-create-fields .fi-fo-field-wrp-helper-text {
            font-size: .75rem;
            font-style: italic;
        }

        .zone-create-fields .maxim-sdt-input .fi-input-wrp {
            background-color: rgb(148 163 184 / .12);
        }

        .zone-create-actions .fi-form-actions,
        .zone-create-actions .fi-ac {
            justify-content: center;
        }

        .zone-create-actions button {
            min-width: 9rem;
        }

        @media (min-width: 640px) {
            .zone-create-fields .fi-fo-field-wrp > .grid {
                grid-template-columns: minmax(10rem, 1fr) minmax(0, 2fr);
                align-items: start;
                column-gap: 1rem;
            }

            .zone-create-fields .fi-fo-field-wrp > .grid > :first-child {
                justify-content: flex-end;
                flex-wrap: wrap;
                text-align: right;
                padding-top: .45rem;
            }

            .zone-create-fields .fi-fo-field-wrp > .grid > :last-child {
                grid-column: auto;
                row-gap: .25rem;
            }
        }
    </style>
</x-filament-panels::page>
