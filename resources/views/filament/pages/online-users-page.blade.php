<x-filament-panels::page>
<div x-data="{ search: '' }" class="w-full bg-white dark:bg-gray-900 rounded-lg p-4 shadow-sm border border-gray-200 dark:border-gray-800 font-sans text-xs">

    <!-- Header Titles -->
    <div style="text-align: center; margin-bottom: 12px;">
        <div style="font-size: 16px; font-weight: bold; color: #222;">
            ONLINE USERS &nbsp; for <span style="font-size: 18px; color: #229954;">{{ Auth::user()?->isMainPop() ? 'Signal Icon' : (Auth::user()?->pop?->name ?? 'Zone') }}</span>
        </div>
        <div style="color: #229954; font-size: 14px; font-weight: bold; margin-top: 2px;">
            Current Time: &nbsp;{{ $currentTime }}
        </div>
    </div>

    <!-- Filter Form -->
    <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; padding: 10px 14px; margin-bottom: 14px;">
        <div style="display: flex; flex-wrap: wrap; gap: 16px; align-items: center; justify-content: space-between;">
            <div style="display: flex; flex-wrap: wrap; gap: 16px; align-items: center;">
                
                <!-- Owner Dropdown -->
                <div style="display: flex; align-items: center; gap: 6px;">
                    <label style="font-weight: bold; color: #333;">Owner:</label>
                    <select wire:model.live="selectedOwner" style="padding: 4px 8px; border: 1px solid #ccc; border-radius: 4px; font-size: 12px; background: #fff;">
                        <option value="">Signal Icon (All)</option>
                        @foreach($owners as $owner)
                            <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Router Dropdown -->
                <div style="display: flex; align-items: center; gap: 6px;">
                    <label style="font-weight: bold; color: #333;">Router:</label>
                    <select wire:model.live="selectedRouter" style="padding: 4px 8px; border: 1px solid #ccc; border-radius: 4px; font-size: 12px; background: #fff;">
                        <option value="">All Routers</option>
                        @foreach($routers as $router)
                            <option value="{{ $router->id }}">{{ $router->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Checkboxes: Expired, Locked, Disabled -->
                <div style="display: flex; align-items: center; gap: 12px;">
                    <label style="display: flex; align-items: center; gap: 4px; cursor: pointer; color: #333;">
                        <input type="checkbox" wire:model.live="filterExpired"> Expired
                    </label>
                    <label style="display: flex; align-items: center; gap: 4px; cursor: pointer; color: #333;">
                        <input type="checkbox" wire:model.live="filterLocked"> Locked
                    </label>
                    <label style="display: flex; align-items: center; gap: 4px; cursor: pointer; color: #333;">
                        <input type="checkbox" wire:model.live="filterDisabled"> Disabled
                    </label>
                </div>
            </div>

            <!-- In-Table Search Input -->
            <div style="display: flex; align-items: center; gap: 6px;">
                <label style="font-weight: 500; color: #333;">Search:</label>
                <input type="text" x-model="search" placeholder="Username, IP, MAC..." style="padding: 4px 8px; border: 1px solid #aaa; border-radius: 4px; font-size: 12px; width: 180px; background: #fff;">
            </div>
        </div>
    </div>

    <!-- Action Bar: Buttons -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
        <div style="display: inline-flex; border: 1px solid #ccc; border-radius: 3px; overflow: hidden; background: #fff;">
            <button type="button" wire:click="syncFromMikrotik" style="background: #17a2b8; border: none; border-right: 1px solid #ccc; padding: 4px 12px; font-size: 12px; cursor: pointer; color: #fff; font-weight: 600;">🔄 Sync MikroTik</button>
            <button type="button" onclick="onlineUsersCopyTable()" style="background: #fdfdfd; border: none; border-right: 1px solid #ccc; padding: 4px 12px; font-size: 12px; cursor: pointer; color: #333; font-weight: 500;">Copy</button>
            <button type="button" onclick="onlineUsersExportCsv()" style="background: #fdfdfd; border: none; border-right: 1px solid #ccc; padding: 4px 12px; font-size: 12px; cursor: pointer; color: #333; font-weight: 500;">Excel</button>
            <button type="button" onclick="onlineUsersExportCsv()" style="background: #fdfdfd; border: none; border-right: 1px solid #ccc; padding: 4px 12px; font-size: 12px; cursor: pointer; color: #333; font-weight: 500;">CSV</button>
            <button type="button" onclick="window.print()" style="background: #fdfdfd; border: none; padding: 4px 12px; font-size: 12px; cursor: pointer; color: #333; font-weight: 500;">PDF</button>
        </div>
        <div style="font-size: 12px; color: #64748b;">
            Total Active Sessions: <strong>{{ $totalCount }}</strong>
        </div>
    </div>

    <!-- Table -->
    <div style="width: 100%; overflow-x: auto; border: 1px solid #dee2e6; border-radius: 3px;">
        <table id="online_users_table" style="width: 100%; border-collapse: collapse; min-width: 1100px; text-align: left; font-size: 11px;">
            <thead>
                <tr style="background-color: #EEEEEE; color: #333; font-weight: bold; border-bottom: 1px solid #ccc; height: 32px;">
                    <th style="padding: 6px 8px; text-align: center; border: 1px solid #ddd; width: 40px;">SL</th>
                    <th style="padding: 6px 8px; text-align: center; border: 1px solid #ddd; width: 60px;">ST</th>
                    <th style="padding: 6px 8px; border: 1px solid #ddd;">USERNAME</th>
                    <th style="padding: 6px 8px; text-align: center; border: 1px solid #ddd;">LOGIN TIME</th>
                    <th style="padding: 6px 8px; text-align: center; border: 1px solid #ddd;">ONLINE</th>
                    <th style="padding: 6px 8px; text-align: center; border: 1px solid #ddd;">UL/DL</th>
                    <th style="padding: 6px 8px; text-align: center; border: 1px solid #ddd;">IP</th>
                    @unless ($hidePool)
                        <th style="padding: 6px 8px; text-align: center; border: 1px solid #ddd;">POOL</th>
                    @endunless
                    <th style="padding: 6px 8px; text-align: center; border: 1px solid #ddd;">Port/VLAN</th>
                    <th style="padding: 6px 8px; border: 1px solid #ddd;">ADDRESS</th>
                    <th style="padding: 6px 8px; text-align: center; border: 1px solid #ddd;">MAC ADDRESS</th>
                    <th style="padding: 6px 8px; text-align: center; border: 1px solid #ddd;">DEVICE</th>
                    <th style="padding: 6px 8px; text-align: center; border: 1px solid #ddd;">ROUTER</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr x-show="!search || {{ json_encode(strtolower($row['username'].' '.$row['name'].' '.$row['ip'].' '.$row['mac'])) }}.includes(search.toLowerCase())"
                        style="background-color: #ffffff; border-bottom: 1px solid #eee;">
                        <td style="padding: 6px 8px; text-align: center; border: 1px solid #dee2e6; color: #555;">{{ $row['sl'] }}</td>
                        
                        <!-- ST: Lightbulb + Kick Session Action -->
                        <td style="padding: 6px 8px; text-align: center; border: 1px solid #dee2e6; white-space: nowrap;">
                            <span title="Online Active" style="color: #f59e0b; margin-right: 6px;">💡</span>
                            <button type="button" 
                                    wire:click="kickUser('{{ $row['username'] }}', {{ $row['router_id'] ?? 'null' }})"
                                    wire:confirm="Are you sure you want to disconnect {{ $row['username'] }}?"
                                    title="Disconnect Session"
                                    style="background: none; border: none; cursor: pointer; color: #dc2626; font-size: 13px; padding: 0;">
                                ✖
                            </button>
                        </td>

                        <!-- Username Link to Customer Details -->
                        <td style="padding: 6px 8px; border: 1px solid #dee2e6; font-weight: bold;">
                            <a href="/admin/subscribers/{{ $row['id'] }}" target="_blank" style="color: #0044cc; text-decoration: underline;">
                                {{ $row['username'] }}
                            </a>
                        </td>

                        <td style="padding: 6px 8px; text-align: center; border: 1px solid #dee2e6; color: #444;">{{ $row['login_time'] }}</td>
                        <td style="padding: 6px 8px; text-align: center; border: 1px solid #dee2e6; font-weight: 600; color: #15803d;">{{ $row['uptime'] }}</td>
                        <td style="padding: 6px 8px; text-align: center; border: 1px solid #dee2e6; color: #444;">{{ $row['rate'] }}</td>
                        <td style="padding: 6px 8px; text-align: center; border: 1px solid #dee2e6; font-family: monospace; color: #0369a1;">{{ $row['ip'] }}</td>
                        @unless ($hidePool)
                            <td style="padding: 6px 8px; text-align: center; border: 1px solid #dee2e6; color: #555;">{{ $row['pool'] }}</td>
                        @endunless
                        <td style="padding: 6px 8px; text-align: center; border: 1px solid #dee2e6; font-family: monospace; color: #475569;">{{ $row['port'] }}</td>
                        <td style="padding: 6px 8px; border: 1px solid #dee2e6; color: #444;">{{ $row['address'] }}</td>
                        <td style="padding: 6px 8px; text-align: center; border: 1px solid #dee2e6; font-family: monospace; color: #64748b;">{{ $row['mac'] }}</td>
                        <td style="padding: 6px 8px; text-align: center; border: 1px solid #dee2e6; color: #475569;">{{ $row['device'] }}</td>
                        <td style="padding: 6px 8px; text-align: center; border: 1px solid #dee2e6; color: #334155;">{{ $row['router_name'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $hidePool ? 12 : 13 }}" style="padding: 16px; text-align: center; color: #64748b;">
                            No active online users match the current filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Status Text -->
    <div style="margin-top: 10px; font-size: 12px; color: #64748b;">
        Showing {{ $totalCount > 0 ? 1 : 0 }} to {{ $totalCount }} of {{ $totalCount }} entries
    </div>
</div>
<script>
    function onlineUsersCopyTable() {
        const el = document.getElementById('online_users_table');
        if (!el) return;
        let text = '';
        for (let row of el.rows) {
            let rowText = [];
            for (let cell of row.cells) {
                rowText.push(cell.innerText.trim().replace(/\n/g, ' '));
            }
            text += rowText.join('\t') + '\n';
        }
        navigator.clipboard.writeText(text).then(() => {
            alert('Online Users table copied to clipboard!');
        });
    }

    function onlineUsersExportCsv() {
        const el = document.getElementById('online_users_table');
        if (!el) return;
        let csv = [];
        for (let row of el.rows) {
            let rowData = [];
            for (let cell of row.cells) {
                let cellText = cell.innerText.trim().replace(/\n/g, ' ').replace(/"/g, '""');
                rowData.push('"' + cellText + '"');
            }
            csv.push(rowData.join(','));
        }
        let csvContent = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv.join('\n'));
        let link = document.createElement('a');
        link.setAttribute('href', csvContent);
        link.setAttribute('download', 'online_users.csv');
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
</script>
</x-filament-panels::page>
