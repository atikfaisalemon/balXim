<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Hotspot Overview Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <span class="text-xs font-bold uppercase text-gray-500">Active Hotspot Zones</span>
                <p class="text-3xl font-black text-indigo-600 mt-1">4 Zones</p>
                <span class="text-xs text-gray-400 mt-1 block">MikroTik Captive Portals</span>
            </div>
            <div class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <span class="text-xs font-bold uppercase text-gray-500">Active Voucher Inventory</span>
                <p class="text-3xl font-black text-emerald-600 mt-1">{{ count($vouchers) }} Cards</p>
                <span class="text-xs text-gray-400 mt-1 block">Ready for issuance</span>
            </div>
            <div class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <span class="text-xs font-bold uppercase text-gray-500">Hotspot Daily Collections</span>
                <p class="text-3xl font-black text-amber-500 mt-1">৳ 1,480.00</p>
                <span class="text-xs text-gray-400 mt-1 block">Direct bKash + Cash cards</span>
            </div>
        </div>

        <!-- Voucher Generator Form -->
        <form wire:submit="generateVouchers" class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Batch Hotspot Voucher Generator</h3>
            {{ $this->form }}
            <div class="flex justify-end">
                <x-filament::button type="submit" icon="heroicon-o-ticket">
                    Generate Hotspot Cards
                </x-filament::button>
            </div>
        </form>

        <!-- Voucher List Cards -->
        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
            <h3 class="text-base font-bold text-gray-900 dark:text-white mb-4">Latest Generated Hotspot Vouchers</h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach(array_slice($vouchers, -8) as $v)
                    <div class="border border-dashed border-indigo-300 dark:border-gray-600 rounded-lg p-3 bg-indigo-50/40 dark:bg-gray-900 flex flex-col justify-between">
                        <div>
                            <span class="text-xs text-gray-500 block">{{ $v['plan'] }}</span>
                            <span class="font-mono text-base font-black text-indigo-700 dark:text-indigo-400 block mt-1 tracking-wider">{{ $v['code'] }}</span>
                        </div>
                        <div class="mt-2 pt-2 border-t flex justify-between items-center text-xs">
                            <span class="font-bold text-emerald-600">৳ {{ number_format($v['price'], 2) }}</span>
                            <span class="text-xs px-1.5 py-0.5 rounded {{ $v['status'] === 'Active' ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' }}">{{ $v['status'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Hotspot Payment Receipts Table -->
        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
            <h3 class="text-base font-bold text-gray-900 dark:text-white mb-4">Hotspot Online & Cash Payments</h3>
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
