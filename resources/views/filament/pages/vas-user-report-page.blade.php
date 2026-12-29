<x-filament-panels::page>
    <div style="background: #ffffff; border: 1px solid #dee2e6; border-radius: 4px; padding: 16px; font-size: 12px; color: #212529;">
        <div style="text-align: center; margin-bottom: 12px;">
            <div style="font-size: 16px; font-weight: 700; color: #212529;">VAS USER REPORT</div>
            <div style="font-size: 12px; color: #6c757d;">Value-Added Services (Static IP, VIP Priority, CableTV &amp; Special Add-on Subscribers)</div>
        </div>

        {{-- maXim Filter Bar --}}
        <div style="background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 3px; padding: 10px 12px; margin-bottom: 12px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;">
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 12px;">
                <div style="display: flex; align-items: center; gap: 6px;">
                    <label style="font-weight: 700;">POP:</label>
                    <select wire:model.live="selectedPopId" style="padding: 4px 10px; border: 1px solid #ced4da; border-radius: 3px; font-size: 12px; background: #fff;">
                        <option value="">All POPs</option>
                        @foreach ($pops as $pop)
                            <option value="{{ $pop->id }}">{{ $pop->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <label style="font-weight: 700;">Status:</label>
                    <select wire:model.live="selectedStatus" style="padding: 4px 10px; border: 1px solid #ced4da; border-radius: 3px; font-size: 12px; background: #fff;">
                        <option value="all">ALL</option>
                        <option value="active">Active</option>
                        <option value="expired">Expired</option>
                        <option value="disabled">Disabled</option>
                    </select>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 6px;">
                <label style="font-weight: 700;">Search:</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Name, Username, IP, Mobile..." style="padding: 4px 10px; border: 1px solid #ced4da; border-radius: 3px; font-size: 12px; width: 200px; background: #fff;">
            </div>
        </div>

        {{-- Export Bar --}}
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
            <div style="display: inline-flex; border: 1px solid #ced4da; border-radius: 3px; overflow: hidden;">
                <button type="button" onclick="vasExportCsv()" style="background: #f8f9fa; border: none; border-right: 1px solid #ced4da; padding: 4px 12px; font-size: 12px; cursor: pointer; color: #212529; font-weight: 600;">Excel / CSV</button>
                <button type="button" onclick="window.print()" style="background: #f8f9fa; border: none; padding: 4px 12px; font-size: 12px; cursor: pointer; color: #212529; font-weight: 600;">PDF / Print</button>
            </div>
            <div style="color: #495057;">
                Total VAS Users: <strong>{{ $rows->count() }}</strong> | Monthly Billing: <strong>৳{{ number_format($totalBill, 2) }}</strong>
            </div>
        </div>

        <div style="width: 100%; overflow-x: auto; border: 1px solid #dee2e6; border-radius: 3px;">
            <table id="vas_user_report_table" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12px;">
                <thead>
                    <tr style="background: #17a2b8; color: #ffffff;">
                        <th style="padding: 7px 8px; border: 1px solid #138496; text-align: center; width: 40px;">SL</th>
                        <th style="padding: 7px 8px; border: 1px solid #138496;">Cust ID</th>
                        <th style="padding: 7px 8px; border: 1px solid #138496;">Username</th>
                        <th style="padding: 7px 8px; border: 1px solid #138496;">Customer Name</th>
                        <th style="padding: 7px 8px; border: 1px solid #138496;">Mobile</th>
                        <th style="padding: 7px 8px; border: 1px solid #138496;">POP / Zone</th>
                        <th style="padding: 7px 8px; border: 1px solid #138496;">Package</th>
                        <th style="padding: 7px 8px; border: 1px solid #138496;">VAS Type / IP</th>
                        <th style="padding: 7px 8px; border: 1px solid #138496; text-align: right;">Monthly Bill</th>
                        <th style="padding: 7px 8px; border: 1px solid #138496; text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $index => $sub)
                        <tr style="border-bottom: 1px solid #dee2e6; background: {{ $index % 2 === 0 ? '#ffffff' : '#f8f9fa' }};">
                            <td style="padding: 6px 8px; border: 1px solid #dee2e6; text-align: center;">{{ $index + 1 }}</td>
                            <td style="padding: 6px 8px; border: 1px solid #dee2e6; font-family: monospace;">{{ $sub->customer_id }}</td>
                            <td style="padding: 6px 8px; border: 1px solid #dee2e6; font-weight: 700;">
                                <a href="/admin/subscribers/{{ $sub->id }}" style="color: #0056b3; text-decoration: underline;">{{ $sub->pppoe_username }}</a>
                            </td>
                            <td style="padding: 6px 8px; border: 1px solid #dee2e6;">{{ $sub->name }}</td>
                            <td style="padding: 6px 8px; border: 1px solid #dee2e6;">{{ $sub->phone ?: '-' }}</td>
                            <td style="padding: 6px 8px; border: 1px solid #dee2e6;">{{ $sub->zone?->name ?? $sub->pop?->name ?? 'Main POP' }}</td>
                            <td style="padding: 6px 8px; border: 1px solid #dee2e6;">{{ $sub->package?->name ?? '-' }}</td>
                            <td style="padding: 6px 8px; border: 1px solid #dee2e6; font-family: monospace;">
                                @if ($sub->is_vip)
                                    <span style="background: #fff3cd; color: #856404; padding: 1px 6px; border-radius: 3px; font-weight: 700; font-size: 11px;">VIP</span>
                                @endif
                                @if (filter_var((string) $sub->static_ip, FILTER_VALIDATE_IP))
                                    <span style="color: #0e6877; font-weight: 700;">Static IP: {{ $sub->static_ip }}</span>
                                @elseif (! $sub->is_vip)
                                    <span>{{ strtoupper((string) ($sub->connection_type ?? 'VAS')) }}</span>
                                @endif
                            </td>
                            <td style="padding: 6px 8px; border: 1px solid #dee2e6; text-align: right; font-weight: 700;">
                                ৳{{ number_format((float) ($sub->monthly_bill ?? $sub->package?->price ?? 0), 2) }}
                            </td>
                            <td style="padding: 6px 8px; border: 1px solid #dee2e6; text-align: center;">
                                <span style="padding: 2px 7px; border-radius: 3px; font-size: 11px; font-weight: 700; {{ $sub->status === 'active' ? 'background:#d4edda;color:#155724;' : 'background:#f8d7da;color:#721c24;' }}">
                                    {{ strtoupper($sub->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" style="padding: 16px; text-align: center; color: #6c757d;">No VAS subscribers found matching your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function vasExportCsv() {
            const el = document.getElementById('vas_user_report_table');
            if (!el) return;
            const csv = [];
            for (const row of el.rows) {
                const rowData = [];
                for (const cell of row.cells) {
                    const text = cell.innerText.trim().replace(/\n/g, ' ').replace(/"/g, '""');
                    rowData.push('"' + text + '"');
                }
                csv.push(rowData.join(','));
            }
            const link = document.createElement('a');
            link.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv.join('\n'));
            link.download = 'vas_user_report.csv';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    </script>
</x-filament-panels::page>
