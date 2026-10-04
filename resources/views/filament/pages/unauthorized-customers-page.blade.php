<x-filament-panels::page>
    <style>
        .maxim-unauth-container {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }
        .stats-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            grid-gap: 15px;
            margin-bottom: 15px;
        }
        .grid-full {
            grid-column: 1 / span 2;
        }
        .maxim-card {
            border: 1px solid #d2d6de;
            border-radius: 4px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            padding: 15px;
            margin-bottom: 0;
            background-color: #fff;
        }
        .dark .maxim-card {
            background-color: #1e293b;
            border-color: #334155;
            color: #f1f5f9;
        }
        .maxim-card-header {
            background-color: #f8f9fa;
            padding: 10px 15px;
            margin: -15px -15px 15px;
            border-bottom: 1px solid #d2d6de;
            font-weight: 700;
            font-size: 15px;
            color: #333;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .dark .maxim-card-header {
            background-color: #0f172a;
            border-color: #334155;
            color: #e2e8f0;
        }
        .date-filter-container {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 5px;
            border: 1px solid #e9ecef;
            flex-wrap: wrap;
        }
        .dark .date-filter-container {
            background-color: #0f172a;
            border-color: #334155;
        }
        .date-filter-container label {
            margin-bottom: 0;
            font-weight: 600;
            color: #495057;
            white-space: nowrap;
            font-size: 13.5px;
        }
        .dark .date-filter-container label {
            color: #cbd5e1;
        }
        .date-filter-container input[type="date"],
        .date-filter-container select,
        .date-filter-container input[type="search"] {
            border: 1px solid #ced4da;
            border-radius: 4px;
            padding: 0.35rem 0.65rem;
            font-size: 0.85rem;
            background-color: #fff;
        }
        .dark .date-filter-container input[type="date"],
        .dark .date-filter-container select,
        .dark .date-filter-container input[type="search"] {
            background-color: #1e293b;
            border-color: #475569;
            color: #f1f5f9;
        }
        .btn-maxim-primary {
            padding: 0.35rem 0.75rem;
            background-color: #007bff;
            border: 1px solid #007bff;
            color: white;
            font-weight: 500;
            font-size: 13px;
            border-radius: 4px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.15s ease-in-out;
        }
        .btn-maxim-primary:hover {
            background-color: #0069d9;
            border-color: #0062cc;
        }
        .btn-maxim-secondary {
            padding: 0.35rem 0.75rem;
            background-color: #fff;
            border: 1px solid #6c757d;
            color: #495057;
            font-weight: 500;
            font-size: 13px;
            border-radius: 4px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .dark .btn-maxim-secondary {
            background-color: #334155;
            color: #e2e8f0;
            border-color: #475569;
        }
        .maxim-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .maxim-table th {
            background-color: #17a2b8;
            color: #ffffff;
            font-weight: 600;
            padding: 7px 10px;
            border: 1px solid #dee2e6;
            text-align: left;
            font-size: 13px;
        }
        .maxim-table td {
            padding: 8px 10px;
            border: 1px solid #dee2e6;
            vertical-align: middle;
        }
        .dark .maxim-table th {
            background-color: #0e7490;
            border-color: #334155;
        }
        .dark .maxim-table td {
            border-color: #334155;
            color: #cbd5e1;
        }
        .maxim-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        .dark .maxim-table tr:nth-child(even) {
            background-color: #1e293b;
        }
        .maxim-table tr:hover {
            background-color: #f1f3f5;
        }
        .dark .maxim-table tr:hover {
            background-color: #334155;
        }
        .table-btn-export {
            font-size: 0.75rem;
            padding: 2px 8px;
            height: 24px;
            line-height: 1.4;
            background: #fff;
            border: 1px solid #ccc;
            border-radius: 3px;
            cursor: pointer;
            margin-right: 4px;
        }
        .dark .table-btn-export {
            background: #334155;
            border-color: #475569;
            color: #f1f5f9;
        }
        @media (max-width: 992px) {
            .stats-container {
                grid-template-columns: 1fr;
            }
            .grid-full {
                grid-column: 1;
            }
        }
    </style>

    <div class="maxim-unauth-container space-y-4">
        <!-- Top Toolbar & Status -->
        <div class="flex flex-col md:flex-row items-center justify-between gap-3 p-3 bg-white dark:bg-gray-800 rounded shadow-sm border border-gray-200 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <span class="text-base font-bold text-gray-800 dark:text-gray-100 flex items-center gap-2">
                    <svg class="w-5 h-5 text-danger-600" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 1.944A11.954 11.954 0 012.166 5C2.056 5.649 2 6.319 2 7c0 5.225 3.34 9.67 8 11.317C14.66 16.67 18 12.225 18 7c0-.682-.057-1.35-.166-2.001A11.954 11.954 0 0110 1.944zM11 14a1 1 0 11-2 0 1 1 0 012 0zm0-7a1 1 0 10-2 0v3a1 1 0 102 0V7z" clip-rule="evenodd" />
                    </svg>
                    Unauthorized Users in Mikrotik
                </span>
                <span class="bg-red-100 text-red-800 text-xs font-semibold px-2.5 py-0.5 rounded dark:bg-red-900/30 dark:text-red-300">
                    {{ $totalCount }} Detected
                </span>
            </div>

            <div class="flex items-center gap-2 w-full md:w-auto">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Filter Router:</label>
                <select wire:model.live="selectedRouterId" class="text-xs border-gray-300 rounded shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100">
                    <option value="">-- All Routers --</option>
                    @foreach($routers as $r)
                        <option value="{{ $r->id }}">{{ $r->name }} [{{ $r->ip_address }}]</option>
                    @endforeach
                </select>

                <button wire:click="scanMikrotik" type="button" class="btn-maxim-primary" style="background-color: #28a745; border-color: #28a745;">
                    <svg wire:loading.remove wire:target="scanMikrotik" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <svg wire:loading wire:target="scanMikrotik" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                    Scan MikroTik Now
                </button>
            </div>
        </div>

        <div class="stats-container">
            <!-- 1. Summary Card: Unauthorized Users Count per Mikrotik -->
            <div class="maxim-card">
                <div class="maxim-card-header">
                    <span>Unauthorized Users Count per Mikrotik</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="maxim-table">
                        <thead>
                            <tr>
                                <th>NAS Name</th>
                                <th style="text-align: center; width: 180px;">UnAuthorized User Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($summaryData as $row)
                                <tr>
                                    <td class="font-semibold text-gray-800 dark:text-gray-200">{{ $row['name'] }}</td>
                                    <td style="text-align: center;" class="font-bold text-red-600 dark:text-red-400">{{ $row['count'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="text-center py-4 text-gray-500">No routers found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="font-bold bg-gray-100 dark:bg-gray-800">
                                <td>Total</td>
                                <td style="text-align: center;" class="text-red-700 dark:text-red-400 font-extrabold">{{ $totalCount }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- 2. Chart Card: UnAuthorized User Summary -->
            <div class="maxim-card">
                <div class="maxim-card-header">
                    <span>UnAuthorized User Summary</span>
                </div>
                <div class="p-2 flex flex-col justify-center items-center h-48">
                    @if($totalCount > 0)
                        <div class="w-full space-y-3">
                            @foreach($summaryData as $item)
                                <div>
                                    <div class="flex justify-between text-xs font-semibold mb-1">
                                        <span>{{ $item['name'] }}</span>
                                        <span>{{ $item['count'] }} users ({{ $totalCount > 0 ? round(($item['count'] / $totalCount) * 100) : 0 }}%)</span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-3 dark:bg-gray-700 overflow-hidden">
                                        <div class="bg-danger-600 h-3 rounded-full transition-all duration-500" style="width: {{ $totalCount > 0 ? max(5, round(($item['count'] / $totalCount) * 100)) : 0 }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center text-gray-400 text-sm">
                            <p>All MikroTik secrets are authorized in subscriber list!</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- 3. Full Grid: Unauthorized Users Details in Mikrotik -->
            <div class="grid-full maxim-card">
                <div class="maxim-card-header">
                    <span>Unauthorized Users Details in Mikrotik</span>
                    <span class="text-xs font-normal text-gray-500 dark:text-gray-400">Total Records: {{ $detailRecords->total() }}</span>
                </div>

                <!-- Date Filter Bar inside the card -->
                <div class="date-filter-container">
                    <div class="flex items-center gap-2">
                        <label for="startDate">
                            <svg class="w-4 h-4 inline-block text-gray-500 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            From:
                        </label>
                        <input type="date" id="startDate" wire:model="startDate" />
                    </div>

                    <div class="flex items-center gap-2">
                        <label for="endDate">
                            <svg class="w-4 h-4 inline-block text-gray-500 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            To:
                        </label>
                        <input type="date" id="endDate" wire:model="endDate" />
                    </div>

                    <button type="button" wire:click="$refresh" class="btn-maxim-primary">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                        Apply Filter
                    </button>

                    <button type="button" wire:click="resetFilter" class="btn-maxim-secondary">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        Reset
                    </button>
                </div>

                <!-- DataTable Controls: Export Buttons + Show entries + Filter Search -->
                <div class="flex flex-col md:flex-row items-center justify-between gap-3 mb-3">
                    <div class="flex items-center gap-1">
                        <button type="button" wire:click="exportCsv" class="table-btn-export font-semibold text-gray-700 dark:text-gray-200">
                            Excel
                        </button>
                        <button type="button" wire:click="exportCsv" class="table-btn-export font-semibold text-gray-700 dark:text-gray-200">
                            CSV
                        </button>
                    </div>

                    <div class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
                        <span>Show</span>
                        <select wire:model.live="perPage" class="border border-gray-300 rounded px-2 py-1 text-xs dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span>entries</span>
                    </div>

                    <div class="flex items-center gap-2">
                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Filter:</label>
                        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search login ID, IP, profile..." class="border border-gray-300 rounded px-2 py-1 text-xs w-48 md:w-60 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100" />
                    </div>
                </div>

                <!-- Main Data Table -->
                <div class="overflow-x-auto">
                    <table class="maxim-table">
                        <thead>
                            <tr>
                                <th>NAS Name</th>
                                <th>NAS IP</th>
                                <th>Login ID</th>
                                <th>Connected IP</th>
                                <th>Detected On</th>
                                <th>Last Seen Online</th>
                                <th style="text-align: center; width: 140px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($detailRecords as $record)
                                <tr>
                                    <td>{{ $record->router?->name ?? 'SIGNAL-ICON-Access' }}</td>
                                    <td class="font-mono text-xs">{{ $record->router?->ip_address ?? '10.248.0.112' }}</td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            @if($record->is_online)
                                                <span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse" title="Online Active Session"></span>
                                            @else
                                                <span class="inline-block w-2.5 h-2.5 rounded-full bg-gray-400" title="Offline"></span>
                                            @endif

                                            <span class="font-bold text-gray-900 dark:text-gray-100">
                                                {{ $record->username }}
                                            </span>

                                            <!-- Check User in Mikrotik search icon (authentic maXim search trigger) -->
                                            <button
                                                type="button"
                                                wire:click="checkUserInMikrotik({{ $record->id }})"
                                                title="Check User in Mikrotik"
                                                class="text-blue-600 hover:text-blue-800 dark:text-blue-400 p-0.5 rounded hover:bg-blue-50 dark:hover:bg-blue-900/40"
                                            >
                                                <svg class="w-4 h-4 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                            </button>

                                            @if($record->is_disabled)
                                                <span class="text-[10px] bg-red-100 text-red-700 px-1.5 py-0.5 rounded font-bold">DISABLED</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="font-mono text-xs">
                                        {{ $record->connected_ip ?: '-' }}
                                    </td>
                                    <td class="text-xs text-gray-600 dark:text-gray-300">
                                        {{ $record->detected_on ? $record->detected_on->format('Y-m-d H:i:s') : '-' }}
                                    </td>
                                    <td class="text-xs text-gray-600 dark:text-gray-300">
                                        {{ $record->last_seen_online ? $record->last_seen_online->format('Y-m-d H:i:s') : '-' }}
                                    </td>
                                    <td style="text-align: center;">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <!-- Register Customer Button -->
                                            <button
                                                type="button"
                                                wire:click="openRegisterModal({{ $record->id }})"
                                                title="Create in Subscriber List"
                                                class="px-2 py-0.5 text-xs font-semibold rounded bg-emerald-600 hover:bg-emerald-700 text-white flex items-center gap-1"
                                            >
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                                                Add
                                            </button>

                                            <!-- Toggle Disable/Enable -->
                                            <button
                                                type="button"
                                                wire:click="toggleDisabled({{ $record->id }})"
                                                title="{{ $record->is_disabled ? 'Enable Secret' : 'Disable & Kick' }}"
                                                class="px-1.5 py-0.5 text-xs font-medium rounded {{ $record->is_disabled ? 'bg-amber-500 hover:bg-amber-600 text-white' : 'bg-gray-200 hover:bg-gray-300 text-gray-800 dark:bg-gray-700 dark:text-gray-200' }}"
                                            >
                                                {{ $record->is_disabled ? 'Enable' : 'Disable' }}
                                            </button>

                                            <!-- Delete Secret -->
                                            <button
                                                type="button"
                                                wire:click="deleteSecret({{ $record->id }})"
                                                wire:confirm="Are you sure you want to delete secret '{{ $record->username }}' from MikroTik?"
                                                title="Delete Secret from MikroTik"
                                                class="p-1 text-xs text-red-600 hover:text-red-800 rounded hover:bg-red-50 dark:hover:bg-red-900/40"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-8 text-gray-500 dark:text-gray-400">
                                        No unauthorized customers found in this date range.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="mt-4">
                    {{ $detailRecords->links() }}
                </div>
            </div>
        </div>
    </div>

    <!-- Authentic maXim Modal: User details in Mikrotik (uinfoModal) -->
    @if($showDetailModal && $selectedDetailUser)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-black/60 flex items-center justify-center p-4">
            <div class="bg-gray-200 dark:bg-gray-800 rounded-lg max-w-lg w-full shadow-2xl border border-gray-400 dark:border-gray-600 overflow-hidden animate-in fade-in zoom-in duration-150">
                <div class="flex items-center justify-between px-4 py-3 bg-gray-300 dark:bg-gray-700 border-b border-gray-400 dark:border-gray-600">
                    <h5 class="text-base font-bold text-gray-800 dark:text-gray-100 flex items-center gap-2">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        User details in Mikrotik
                    </h5>
                    <button type="button" wire:click="closeDetailModal" class="text-gray-600 hover:text-gray-900 dark:text-gray-300 text-xl font-bold leading-none">&times;</button>
                </div>

                <div class="p-4">
                    <!-- Authentic terminal-style black console box from maXim -->
                    <div class="bg-black text-gray-200 p-4 rounded font-mono text-xs leading-relaxed shadow-inner overflow-x-auto select-text border border-gray-900">
                        <div>Name= <span class="text-green-400 font-bold">{{ $selectedDetailUser['username'] }}</span></div>
                        <div>profile= <span class="text-yellow-300">{{ $selectedDetailUser['profile'] }}</span></div>
                        <div>pass= <span class="text-red-400 font-bold">{{ $selectedDetailUser['password'] }}</span></div>
                        <div>remoteaddr= <span class="text-cyan-300">{{ $selectedDetailUser['remoteaddr'] }}</span></div>
                        <div>disabled= <span class="{{ $selectedDetailUser['disabled'] === 'true' ? 'text-red-400 font-bold' : 'text-green-400' }}">{{ $selectedDetailUser['disabled'] }}</span></div>
                        <div>MAC= {{ $selectedDetailUser['mac'] }}</div>
                        <div>last logout= {{ $selectedDetailUser['last_logout'] }}</div>
                        <div>last disconnect reason= {{ $selectedDetailUser['disconnect_reason'] }}</div>
                        <div>comment= {{ $selectedDetailUser['comment'] }}</div>
                        <div>RTR= <span class="text-blue-300">{{ $selectedDetailUser['rtr_name'] }} ({{ $selectedDetailUser['rtr_ip'] }})</span></div>
                        @if($selectedDetailUser['is_online'])
                            <div class="mt-2 text-emerald-400 font-bold flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                                Live Active Session Uptime: {{ $selectedDetailUser['uptime'] ?: 'Active' }}
                            </div>
                        @endif
                    </div>
                </div>

                <div class="flex items-center justify-between px-4 py-3 bg-gray-100 dark:bg-gray-700/50 border-t border-gray-300 dark:border-gray-600">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            wire:click="openRegisterModal({{ $selectedDetailUser['id'] }})"
                            class="px-3 py-1.5 text-xs font-semibold rounded bg-emerald-600 hover:bg-emerald-700 text-white flex items-center gap-1 shadow"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                            Create in Subscriber List
                        </button>

                        @if($selectedDetailUser['is_online'])
                            <button
                                type="button"
                                wire:click="kickSession({{ $selectedDetailUser['id'] }})"
                                class="px-2.5 py-1.5 text-xs font-semibold rounded bg-red-600 hover:bg-red-700 text-white"
                            >
                                Kick Session
                            </button>
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            wire:click="deleteSecret({{ $selectedDetailUser['id'] }})"
                            wire:confirm="Permanently delete secret from MikroTik?"
                            class="px-2.5 py-1.5 text-xs font-medium rounded text-red-600 hover:bg-red-50 dark:hover:bg-red-900/30"
                        >
                            Delete Secret
                        </button>

                        <button
                            type="button"
                            wire:click="closeDetailModal"
                            class="px-3 py-1.5 text-xs font-medium rounded bg-gray-400 hover:bg-gray-500 text-white dark:bg-gray-600"
                        >
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Registration Modal: Quick Create Subscriber from Secret -->
    @if($showRegisterModal)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-black/60 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-800 rounded-lg max-w-lg w-full shadow-2xl border border-gray-300 dark:border-gray-700 overflow-hidden animate-in fade-in zoom-in duration-150">
                <div class="flex items-center justify-between px-4 py-3 bg-emerald-600 text-white">
                    <h5 class="text-base font-bold flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                        Create Subscriber from Secret
                    </h5>
                    <button type="button" wire:click="closeRegisterModal" class="text-white hover:opacity-80 text-xl font-bold">&times;</button>
                </div>

                <form wire:submit="saveSubscriber" class="p-4 space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Full Customer Name *</label>
                            <input type="text" wire:model="registerForm.name" required class="w-full text-xs rounded border-gray-300 dark:bg-gray-700 dark:border-gray-600 dark:text-white" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Phone Number *</label>
                            <input type="text" wire:model="registerForm.phone" required class="w-full text-xs rounded border-gray-300 dark:bg-gray-700 dark:border-gray-600 dark:text-white" />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">PPPoE Username</label>
                            <input type="text" wire:model="registerForm.username" readonly class="w-full text-xs rounded bg-gray-100 font-bold border-gray-300 dark:bg-gray-900 dark:border-gray-700 dark:text-white cursor-not-allowed" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">PPPoE Password *</label>
                            <input type="text" wire:model="registerForm.password" required class="w-full text-xs rounded border-gray-300 dark:bg-gray-700 dark:border-gray-600 dark:text-white font-mono" />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Package *</label>
                            <select wire:model.live="registerForm.package_id" wire:change="onPackageChanged" required class="w-full text-xs rounded border-gray-300 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                @foreach($packages as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }} ({{ number_format($p->price, 0) }} BDT)</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Monthly Bill (BDT)</label>
                            <input type="number" step="0.01" wire:model="registerForm.price" class="w-full text-xs rounded border-gray-300 dark:bg-gray-700 dark:border-gray-600 dark:text-white" />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">POP / Branch *</label>
                            <select wire:model="registerForm.pop_id" required class="w-full text-xs rounded border-gray-300 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                @foreach($pops as $pop)
                                    <option value="{{ $pop->id }}">{{ $pop->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Connection Type</label>
                            <select wire:model="registerForm.connection_type" class="w-full text-xs rounded border-gray-300 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <option value="home_pppoe">Home (PPPoE)</option>
                                <option value="office_pppoe">Office (PPPoE)</option>
                                <option value="mess_pppoe">Mess (PPPoE)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Remarks / Comment</label>
                        <input type="text" wire:model="registerForm.comment" class="w-full text-xs rounded border-gray-300 dark:bg-gray-700 dark:border-gray-600 dark:text-white" />
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-200 dark:border-gray-700">
                        <button type="button" wire:click="closeRegisterModal" class="btn-maxim-secondary">Cancel</button>
                        <button type="submit" class="btn-maxim-primary" style="background-color: #28a745; border-color: #28a745;">
                            Authorize & Save Subscriber
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-filament-panels::page>
