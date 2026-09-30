<x-filament-panels::page>
    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Switch & OLT Hierarchy Tree</h3>
            <p class="text-xs text-gray-500 mb-6">Complete distribution tree of active OLTs, PON splitters, and customer terminations.</p>

            <div class="space-y-6">
                @foreach($olts as $olt)
                    <div class="border border-gray-200 dark:border-gray-700 rounded-xl p-5 bg-gray-50 dark:bg-gray-900">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span class="px-2.5 py-1 rounded bg-indigo-600 text-white font-mono font-bold text-xs">OLT-SWITCH</span>
                                <h4 class="font-bold text-gray-900 dark:text-white">{{ $olt->name }}</h4>
                                <span class="text-xs font-mono text-gray-500">({{ $olt->ip_address }})</span>
                            </div>
                            <span class="text-xs font-bold text-emerald-600 bg-emerald-100 dark:bg-gray-800 px-2.5 py-0.5 rounded-full">
                                {{ $olt->onus->count() }} ONUs Online
                            </span>
                        </div>

                        <div class="mt-4 ml-6 pl-4 border-l-2 border-indigo-200 dark:border-gray-700 space-y-3">
                            @foreach($olt->onus->groupBy('pon_port') as $port => $portOnus)
                                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border text-xs">
                                    <div class="flex justify-between items-center mb-2 font-semibold">
                                        <span class="font-mono text-indigo-700 dark:text-indigo-400">Port {{ $port }}</span>
                                        <span class="text-gray-500">{{ $portOnus->count() }} Customers Connected</span>
                                    </div>
                                    <div class="space-y-1">
                                        @foreach($portOnus as $onu)
                                            <div class="flex justify-between items-center pl-2 text-gray-600 dark:text-gray-300">
                                                <span>{{ $onu->name }} @if($onu->subscriber) &mdash; <strong class="text-gray-900 dark:text-white">{{ $onu->subscriber->name }}</strong> ({{ $onu->subscriber->pppoe_username }}) @endif</span>
                                                <span class="font-mono {{ $onu->last_rx_power < -24 ? 'text-amber-600 font-bold' : 'text-emerald-600' }}">{{ $onu->last_rx_power }} dBm</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-filament-panels::page>
