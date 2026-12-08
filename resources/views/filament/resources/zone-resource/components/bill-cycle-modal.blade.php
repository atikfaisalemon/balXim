@php
    $allowedDays = $zone->allowedBillingCycleDays();
    $cycleNames = $this->billingCycleNames;
@endphp

<div class="w-full overflow-hidden bg-white text-xs dark:bg-gray-900">
    <div class="bg-cyan-600 px-4 py-2.5 text-sm font-bold text-white">Bill Cycle List For {{ $zone->name }}</div>

    <div class="max-h-[75vh] space-y-5 overflow-y-auto p-3">
        <form wire:submit="saveBillCyclePolicy" class="flex flex-wrap items-end justify-center gap-3 bg-gray-100 p-3 dark:bg-gray-800">
            <label class="grid gap-1">
                Regular Billing Date
                <input type="date" wire:model="billCycleForm.billing_date" class="rounded border-gray-300 text-xs dark:bg-gray-900">
            </label>
            <label class="flex items-center gap-2 py-2">
                <input type="checkbox" wire:model="billCycleForm.billing_cycle_change_allowed">
                Allow Billing Cycle Change
            </label>
            <x-filament::button type="submit" color="gray" size="xs">Save</x-filament::button>

            @error('billCycleForm.billing_date')
                <p class="w-full text-red-700 dark:text-red-400">{{ $message }}</p>
            @enderror
        </form>

        @foreach (['Allowed Bill Cycles' => $allowedDays, 'Available Bill Cycles' => array_diff(range(1, 31), $allowedDays)] as $heading => $days)
            <section wire:key="bill-cycle-list-{{ $loop->index }}" class="overflow-x-auto">
                <h3 class="bg-gray-100 p-2 text-center text-sm font-bold dark:bg-gray-800">{{ $heading }}</h3>
                <table @class(['maxim-table', 'reseller-rate-table' => $loop->first, 'reseller-available-table' => ! $loop->first]) aria-label="{{ $heading }}">
                    <thead><tr><th>Name</th><th>Day Of Month</th><th>Actions</th></tr></thead>
                    <tbody>
                        @forelse ($days as $day)
                            @php
                                $allowed = in_array($day, $allowedDays, true);
                            @endphp
                            <tr wire:key="billing-cycle-day-{{ $day }}">
                                <td>{{ $cycleNames[$day] ?? "Day {$day}" }}</td>
                                <td>{{ $day }}</td>
                                <td>
                                    @if ($allowed)
                                        <x-filament::icon-button type="button" icon="heroicon-o-trash" color="danger" label="Remove day {{ $day }}" wire:click="setBillingCycleAvailability({{ $day }}, false)" wire:confirm="Remove this billing day from the reseller’s allowed list?" />
                                    @else
                                        <x-filament::button type="button" size="xs" color="gray" wire:click="setBillingCycleAvailability({{ $day }}, true)">Allow to {{ $zone->name }}</x-filament::button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center">No billing days in this list.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        @endforeach
    </div>
</div>
