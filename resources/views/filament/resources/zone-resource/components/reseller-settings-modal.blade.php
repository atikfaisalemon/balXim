@php
    use App\Support\ResellerSettings;
@endphp

<section aria-label="Settings for {{ $zone->name }}">
    <header class="border-b border-gray-200 px-5 py-4 dark:border-gray-700">
        <h2 class="text-lg font-semibold">Settings</h2>
        <p class="text-sm text-gray-600 dark:text-gray-300">{{ $zone->name }}</p>
    </header>

    <div class="max-h-[70vh] divide-y divide-gray-200 overflow-y-auto px-5 dark:divide-gray-700">
        @foreach (ResellerSettings::rows() as $row => $keys)
            @continue($row === 'bkash_ledger_id' && $resellerSettingsForm['bkash_type'] !== 'YES')
            <form
                wire:key="reseller-setting-{{ $zone->id }}-{{ $row }}"
                wire:submit="saveResellerSetting('{{ $row }}')"
                class="flex items-start gap-3 py-2.5"
            >
                <div class="min-w-0 flex-1 space-y-2">
                    @foreach ($keys as $key)
                        @php
                            $field = ResellerSettings::FIELDS[$key];
                            $id = 'reseller-setting-'.$key;
                            $options = $key === 'bkash_ledger_id'
                                ? ['' => ''] + ResellerSettings::ledgerOptions($zone)
                                : ($field['options'] ?? null);
                        @endphp

                        <div class="grid min-w-0 gap-1 sm:grid-cols-2 sm:items-center sm:gap-3">
                            <label for="{{ $id }}" class="text-sm font-medium">{{ $field['label'] }}</label>
                            <div>
                                <x-filament::input.wrapper :valid="! $errors->has('resellerSettingsForm.'.$key)">
                                    @if ($options !== null)
                                        <x-filament::input.select id="{{ $id }}" wire:model="resellerSettingsForm.{{ $key }}">
                                            @if ($key === 'sms_sync_mode')
                                                <option value="" disabled></option>
                                            @endif
                                            @foreach ($options as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </x-filament::input.select>
                                    @else
                                        <x-filament::input id="{{ $id }}" type="{{ $field['type'] }}"
                                            :min="$field['min'] ?? null" :max="$field['max'] ?? null"
                                            wire:model="resellerSettingsForm.{{ $key }}" />
                                    @endif
                                </x-filament::input.wrapper>
                                @error('resellerSettingsForm.'.$key)
                                    <p class="mt-1 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endforeach
                </div>

                <x-filament::button type="submit" size="sm" wire:loading.attr="disabled"
                    aria-label="Save {{ ResellerSettings::FIELDS[$row]['label'] }}">
                    Save
                </x-filament::button>
            </form>
        @endforeach
    </div>

    <footer class="flex justify-end border-t border-gray-200 px-5 py-3 dark:border-gray-700">
        <x-filament::button type="button" color="gray" wire:click="closeModal">Close</x-filament::button>
    </footer>
</section>
