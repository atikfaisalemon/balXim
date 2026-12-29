<x-filament-panels::page>
    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Signal Icon FTTH Network Topology Tree</h3>
            <p class="text-xs text-gray-500 mb-6">Visual tree representation matching Maxim ISP Billing switch hierarchy.</p>

            <div class="space-y-8">
                @foreach($routers as $r)
                    <div class="border border-indigo-200 dark:border-gray-700 rounded-xl p-5 bg-indigo-50/30 dark:bg-gray-900">
                        <!-- Router Core Node -->
                        <div class="flex items-center gap-3">
                            <span style="padding: 6px 10px; border-radius: 6px; background-color: #17a2b8; color: #ffffff; font-weight: 700; font-size: 11px; text-transform: uppercase;">BRAS ROUTER</span>
                            <div>
                                <h4 class="font-bold text-gray-900 dark:text-white">{{ $r->name }}</h4>
                                <span class="text-xs text-gray-500 font-mono">{{ $r->ip_address }} | Identity: {{ $r->identity }}</span>
                            </div>
                        </div>

                        <!-- Child OLT Nodes -->
                        <div class="mt-6 ml-6 pl-6 border-l-2 border-dashed border-indigo-300 dark:border-gray-700 space-y-6">
                            @foreach($olts as $olt)
                                <div class="border border-emerald-200 dark:border-gray-700 rounded-xl p-4 bg-emerald-50/40 dark:bg-gray-800/80">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-3">
                                            <span style="padding: 5px 9px; border-radius: 6px; background-color: #28a745; color: #ffffff; font-weight: 700; font-size: 11px; text-transform: uppercase;">EPON/GPON OLT</span>
                                            <div>
                                                <h5 class="font-bold text-gray-900 dark:text-white">{{ $olt->name }}</h5>
                                                <span class="text-xs text-gray-500 font-mono">Brand: {{ strtoupper($olt->brand) }} | IP: {{ $olt->ip_address }}</span>
                                            </div>
                                        </div>
                                        <span class="text-xs font-mono bg-emerald-100 dark:bg-gray-700 text-emerald-800 px-2 py-0.5 rounded font-semibold">
                                            {{ $olt->onus->count() }} Active ONUs
                                        </span>
                                    </div>

                                    <!-- Connected ONUs / Customers -->
                                    <div class="mt-4 ml-6 pl-4 border-l-2 border-emerald-300 dark:border-gray-700 space-y-2">
                                        @foreach($olt->onus as $onu)
                                            <div class="flex items-center justify-between p-2 rounded bg-white dark:bg-gray-900 border text-xs">
                                                <div class="flex items-center gap-2">
                                                    <span class="w-2 h-2 rounded-full {{ $onu->status === 'online' ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                                    <strong class="text-gray-900 dark:text-white">{{ $onu->name }}</strong>
                                                    <span class="text-gray-400 font-mono">({{ $onu->mac_or_sn }})</span>
                                                    @if($onu->subscriber)
                                                        <span class="text-indigo-600 font-semibold">&rarr; {{ $onu->subscriber->name }}</span>
                                                    @endif
                                                </div>
                                                <div class="flex items-center gap-3 font-mono">
                                                    <span>Port: {{ $onu->pon_port }}</span>
                                                    <span class="font-bold {{ $onu->last_rx_power < -24 ? 'text-amber-600' : 'text-emerald-600' }}">
                                                        {{ $onu->last_rx_power }} dBm
                                                    </span>
                                                </div>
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
