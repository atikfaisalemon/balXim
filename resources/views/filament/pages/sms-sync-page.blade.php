<x-filament-panels::page>
    <div class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($this->providers as $prov)
                <div class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-gray-500">{{ $prov->provider_type }} Gateway</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $prov->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            {{ $prov->is_active ? 'Connected' : 'Offline' }}
                        </span>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mt-1">{{ $prov->name }}</h3>
                    <div class="mt-3 flex items-baseline justify-between">
                        <span class="text-2xl font-black text-indigo-600 dark:text-indigo-400">৳ {{ number_format($prov->balance, 2) }}</span>
                        <span class="text-xs text-gray-400">Rate: ৳{{ number_format($prov->rate_per_sms, 4) }}/SMS</span>
                    </div>
                </div>
            @endforeach
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
