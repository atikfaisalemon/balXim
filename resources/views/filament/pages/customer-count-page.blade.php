<x-filament-panels::page>
    <x-filament::section>
        <form wire:submit="applyFilters" class="flex flex-wrap items-end gap-4">
            @if ($report !== 'active')
                @foreach (['startDate' => 'Start date', 'endDate' => 'End date'] as $field => $label)
                    <div class="flex flex-col gap-1">
                        <label for="customer-count-{{ $field }}" class="text-sm font-medium">{{ $label }}</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="date" id="customer-count-{{ $field }}" wire:model="{{ $field }}" required />
                        </x-filament::input.wrapper>
                        @error($field)
                            <p class="text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            @endif

            @if ($owners)
                <div class="flex flex-col gap-1">
                    <label for="customer-count-zone" class="text-sm font-medium">Zone</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select id="customer-count-zone" wire:model="zoneId">
                            <option value="">All visible owners</option>
                            @foreach ($owners as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                    @error('zoneId')
                        <p class="text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <div class="flex flex-col gap-1">
                <label for="customer-count-search" class="text-sm font-medium">Search results</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="search" id="customer-count-search" wire:model="search" maxlength="100" />
                </x-filament::input.wrapper>
                @error('search')
                    <p class="text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                @enderror
            </div>

            <x-filament::button type="submit">Apply filters</x-filament::button>
        </form>

        @if ($report === 'inactive')
            <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">Inactive customers are grouped by expiry date.</p>
        @endif
    </x-filament::section>

    @if (auth()->user()->hasActionPermission('export_cust_info'))
        <div class="flex justify-end">
            <x-filament::button color="gray" icon="heroicon-o-arrow-down-tray" wire:click="exportCsv">Download CSV</x-filament::button>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        @foreach ($tables as $heading => $table)
            <x-filament::section>
                <x-slot name="heading">{{ $heading }}</x-slot>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                @foreach ($table['headings'] as $column)
                                    <th scope="col" class="px-3 py-2">{{ $column }}</th>
                                @endforeach
                                <th scope="col" class="px-3 py-2 text-right">Customers</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($table['rows'] as $row)
                                <tr>
                                    @foreach ($row['labels'] as $label)
                                        <td class="px-3 py-2">{{ $label }}</td>
                                    @endforeach
                                    <td class="px-3 py-2 text-right tabular-nums">{{ number_format($row['total']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($table['headings']) + 1 }}" class="px-3 py-4 text-center text-gray-500 dark:text-gray-400">No customers match these filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endforeach
    </div>

    @script
        <script>
            $wire.on('customer-count-download', ({ name, csv }) => {
                const url = URL.createObjectURL(new Blob(['\uFEFF', csv], { type: 'text/csv;charset=utf-8' }));
                const link = document.createElement('a');
                link.href = url;
                link.download = name;
                document.body.append(link);
                link.click();
                link.remove();
                setTimeout(() => URL.revokeObjectURL(url), 1000);
            });
        </script>
    @endscript
</x-filament-panels::page>
