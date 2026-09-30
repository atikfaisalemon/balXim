<x-filament-panels::page>
    <div class="space-y-6">
        <div class="flex flex-col md:flex-row items-center justify-between gap-4 p-4 rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="flex items-center gap-x-4 w-full md:w-auto">
                <label class="text-sm font-semibold text-gray-700 dark:text-gray-300 whitespace-nowrap">MikroTik Router:</label>
                <select wire:model.live="selectedRouterId" class="fi-select-input block w-full md:w-64 rounded-lg border-gray-300 shadow-sm text-sm dark:bg-gray-800 dark:border-gray-700">
                    @foreach(\App\Models\Router::where('is_active', true)->get() as $r)
                        <option value="{{ $r->id }}">{{ $r->name }} [{{ $r->ip_address }}]</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-x-3">
                <span class="text-xs px-2.5 py-1 rounded-full {{ $isConnected ? 'bg-success-100 text-success-700 dark:bg-success-900/30 dark:text-success-400' : 'bg-warning-100 text-warning-700 dark:bg-warning-900/30 dark:text-warning-400' }}">
                    {{ $isConnected ? '● Connected' : '○ Standby / Test Mode' }}
                </span>
                <x-filament::button wire:click="loadSessions" size="sm" icon="heroicon-o-arrow-path" color="gray">
                    Refresh Sessions
                </x-filament::button>
            </div>
        </div>

        @if($connectionMessage)
            <div class="text-xs text-gray-500 dark:text-gray-400 px-1">
                {{ $connectionMessage }}
            </div>
        @endif

        <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <table class="w-full text-left text-sm divide-y divide-gray-200 dark:divide-gray-800">
                <thead class="bg-gray-50 dark:bg-gray-800/50">
                    <tr>
                        <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300">PPPoE Username</th>
                        <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300">Assigned IP</th>
                        <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300">Caller ID / MAC</th>
                        <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300">Session Uptime</th>
                        <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300">Service</th>
                        <th class="px-4 py-3 font-semibold text-gray-700 dark:text-gray-300 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($sessions as $session)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                            <td class="px-4 py-3 font-bold text-primary-600 dark:text-primary-400">
                                {{ $session['username'] }}
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300 font-mono text-xs">
                                {{ $session['ip_address'] }}
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300 font-mono text-xs">
                                {{ $session['caller_id'] }}
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200">
                                    {{ $session['uptime'] }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-500 uppercase text-xs">
                                {{ $session['service'] }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <x-filament::button
                                    wire:click="kickSession('{{ $session['username'] }}')"
                                    size="xs"
                                    color="danger"
                                    icon="heroicon-o-power"
                                >
                                    Kick
                                </x-filament::button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                No active PPPoE sessions found on this router.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
