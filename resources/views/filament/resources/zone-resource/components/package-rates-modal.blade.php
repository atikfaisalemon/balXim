<div class="w-full overflow-hidden bg-white text-xs dark:bg-gray-900">
    <div class="bg-cyan-600 px-4 py-2.5 text-sm font-bold text-white">
        Package &amp; Rates &mdash; {{ $zone->name }}
    </div>

    <div class="max-h-[75vh] space-y-5 overflow-y-auto p-3">
        @if ($this->ratePackage)
            <form wire:submit="savePackageRate" class="border border-gray-300 p-3 dark:border-gray-700" x-data="{
                amount() { return Number($wire.rateForm.custom_price) || 0 },
                base() { return Math.round(this.amount() / (1 + Math.max(0, Number($wire.rateForm.vat_percent) || 0) / 100) * 100) / 100 },
            }">
                <h3 class="mb-2 text-center text-sm font-bold">Zone Rate &mdash; {{ $this->ratePackage->name }}</h3>
                <div class="grid grid-cols-2 items-end gap-2 sm:grid-cols-5">
                    <label class="grid gap-1">
                        Total Monthly Bill
                        <input type="number" min="0" step="0.01" wire:model="rateForm.custom_price" class="w-full rounded border-gray-300 text-xs dark:bg-gray-800" required>
                    </label>
                    <label class="grid gap-1">
                        VAT (%)
                        <input type="number" min="0" max="100" step="0.01" wire:model="rateForm.vat_percent" class="w-full rounded border-gray-300 text-xs dark:bg-gray-800" required>
                    </label>
                    <label class="grid gap-1">
                        VAT Amount
                        <output class="px-2 py-2" x-text="(amount() - base()).toFixed(2)"></output>
                    </label>
                    <label class="grid gap-1">
                        Base Amount
                        <output class="px-2 py-2" x-text="base().toFixed(2)"></output>
                    </label>
                    <label class="grid gap-1">
                        OTC
                        <input type="number" min="0" step="0.01" wire:model="rateForm.one_time_charge" class="w-full rounded border-gray-300 text-xs dark:bg-gray-800" required>
                    </label>
                </div>
                @foreach ($errors->get('rateForm.*') as $messages)
                    @foreach ($messages as $message)
                        <p class="mt-1 text-red-700 dark:text-red-400">{{ $message }}</p>
                    @endforeach
                @endforeach
                <div class="mt-3 flex justify-center gap-2">
                    <x-filament::button type="submit" size="xs">Save</x-filament::button>
                    <x-filament::button type="button" color="gray" size="xs" wire:click="cancelPackageRate">Cancel</x-filament::button>
                </div>
            </form>
        @endif

        <section aria-labelledby="assigned-rates-heading" class="overflow-x-auto">
            <h3 id="assigned-rates-heading" class="bg-gray-100 p-2 text-center text-sm font-bold dark:bg-gray-800">Rate List For {{ $zone->name }}</h3>
            <table class="maxim-table reseller-rate-table">
                <thead>
                    <tr><th>Plan Name</th><th>Rate</th><th>VAT</th><th>Total</th><th>OTC</th><th>Profile</th>@if ($canManage)<th>Actions</th>@endif</tr>
                </thead>
                <tbody>
                    @forelse ($this->assignedRates as $rate)
                        <tr wire:key="assigned-rate-{{ $rate->id }}">
                            <td class="font-semibold">{{ $rate->package->name }}</td>
                            <td>{{ number_format($rate->baseAmount(), 2) }}</td>
                            <td>{{ number_format($rate->vatAmount(), 2) }}</td>
                            <td>{{ number_format((float) $rate->custom_price, 2) }}</td>
                            <td>{{ number_format((float) $rate->one_time_charge, 2) }}</td>
                            <td>{{ $rate->package->mikrotik_profile ?: '—' }}</td>
                            @if ($canManage)
                                <td class="whitespace-nowrap">
                                    <x-filament::button type="button" size="xs" color="gray" wire:click="editPackageRate({{ $rate->package_id }})">Edit Rate</x-filament::button>
                                    <x-filament::icon-button type="button" icon="heroicon-o-trash" color="danger" label="Remove access to {{ $rate->package->name }}" wire:click="revokePackageRate({{ $rate->package_id }})" wire:confirm="Remove this package from the reseller’s allowed list?" />
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canManage ? 7 : 6 }}" class="text-center">No package rates assigned.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        @if ($canManage)
            <section aria-labelledby="available-plans-heading" class="overflow-x-auto">
                <h3 id="available-plans-heading" class="bg-gray-100 p-2 text-center text-sm font-bold dark:bg-gray-800">Available Plans</h3>
                <table class="maxim-table reseller-available-table">
                    <thead><tr><th>Plan Name</th><th>Profile</th><th>Actions</th></tr></thead>
                    <tbody>
                        @forelse ($this->availableRatePackages as $package)
                            <tr wire:key="available-rate-{{ $package->id }}">
                                <td>{{ $package->name }}</td>
                                <td>{{ $package->mikrotik_profile ?: '—' }}</td>
                                <td><x-filament::button type="button" size="xs" color="gray" wire:click="editPackageRate({{ $package->id }})">Allow to {{ $zone->name }}</x-filament::button></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center">No available plans.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        @endif
    </div>
</div>
