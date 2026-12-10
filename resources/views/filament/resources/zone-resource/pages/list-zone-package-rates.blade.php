@php
    use App\Filament\Resources\ZoneResource;
@endphp

<x-filament-panels::page>
    <div class="space-y-6 bg-white p-4 text-sm dark:bg-gray-900 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-xl font-semibold">Rate List For {{ $zone->name }}</h1>
            <x-filament::button tag="a" :href="ZoneResource::getUrl('index')" color="gray" size="sm">
                List ZONE
            </x-filament::button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead class="bg-amber-200 text-gray-950 dark:bg-amber-900 dark:text-white">
                    <tr>
                        @foreach (['Plan Name', 'Rate', 'VAT', 'Total', 'OTC', 'Profile'] as $column)
                            <th scope="col" class="border border-gray-300 px-3 py-2 dark:border-gray-700">{{ $column }}</th>
                        @endforeach
                        @if ($canManage)
                            <th scope="col" class="border border-gray-300 px-3 py-2 dark:border-gray-700">Edit</th>
                            <th scope="col" class="border border-gray-300 px-3 py-2 dark:border-gray-700">Delete</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="[&_td]:border [&_td]:border-gray-300 [&_td]:px-3 [&_td]:py-2 dark:[&_td]:border-gray-700">
                    @forelse ($assignedRates as $rate)
                        <tr wire:key="assigned-rate-{{ $rate->id }}">
                            <td class="font-semibold">{{ $rate->package->name }}</td>
                            <td>{{ number_format($rate->baseAmount(), 2) }}</td>
                            <td>{{ number_format($rate->vatAmount(), 2) }}</td>
                            <td>{{ number_format((float) $rate->custom_price, 2) }}</td>
                            <td>{{ number_format((float) $rate->one_time_charge, 2) }}</td>
                            <td>{{ $rate->package->mikrotik_profile ?: '—' }}</td>
                            @if ($canManage)
                                <td class="whitespace-nowrap">
                                    <x-filament::button tag="a" size="xs" color="gray"
                                        :href="ZoneResource::getUrl('package-rate', ['record' => $zone, 'package' => $rate->package_id])">
                                        Edit Rate
                                    </x-filament::button>
                                </td>
                                <td>
                                    <x-filament::icon-button type="button" icon="heroicon-o-trash" color="danger"
                                        :label="'Remove access to '.$rate->package->name"
                                        wire:click="revokePackageRate({{ $rate->package_id }})"
                                        wire:confirm="Remove this package from the reseller’s allowed list?" />
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canManage ? 8 : 6 }}" class="text-center">No package rates assigned.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($canManage)
            <section aria-labelledby="available-plans-heading" class="space-y-2">
                <h2 id="available-plans-heading" class="text-base font-semibold">Available Plans</h2>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead class="bg-gray-200 dark:bg-gray-700">
                            <tr>
                                @foreach (['Plan Name', 'Profile', 'Action'] as $column)
                                    <th scope="col" class="border border-gray-300 px-3 py-2 dark:border-gray-700">{{ $column }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="[&_td]:border [&_td]:border-gray-300 [&_td]:px-3 [&_td]:py-2 dark:[&_td]:border-gray-700">
                            @forelse ($availablePackages as $package)
                                <tr wire:key="available-rate-{{ $package->id }}">
                                    <td>{{ $package->name }}</td>
                                    <td>{{ $package->mikrotik_profile ?: '—' }}</td>
                                    <td class="whitespace-nowrap">
                                        <x-filament::button tag="a" size="xs" color="gray"
                                            :href="ZoneResource::getUrl('package-rate', ['record' => $zone, 'package' => $package])">
                                            Allow to {{ $zone->name }}
                                        </x-filament::button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center">No available plans.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</x-filament-panels::page>
