<x-filament-panels::page>
    <div style="background: #ffffff; border: 1px solid #dee2e6; border-radius: 4px; padding: 16px; font-size: 13px; color: #212529;">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; border-bottom: 1px solid #dee2e6; padding-bottom: 12px; margin-bottom: 14px;">
            <div>
                <h2 style="margin: 0; font-size: 17px; font-weight: 700; color: #212529;">
                    <i class="fas fa-shield-alt" style="color: #d97706; margin-right: 6px;"></i>
                    System Security Check &amp; Access Audit
                </h2>
                <div style="font-size: 12px; color: #6c757d; margin-top: 2px;">
                    2FA enrollment status, IP restrictions, and recent 3-day security activity across employees &amp; zones.
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 8px;">
                <label style="font-weight: 600; font-size: 12px; color: #495057;">Filter:</label>
                <select wire:model.live="filterStatus" style="padding: 4px 10px; border: 1px solid #ced4da; border-radius: 3px; font-size: 12px; background: #fff;">
                    <option value="all">All Staff ({{ $totalStaff }})</option>
                    <option value="2fa_enabled">2FA Enabled ({{ $twoFactorEnabled }})</option>
                    <option value="2fa_pending">2FA Not Setup ({{ $twoFactorPending }})</option>
                    <option value="ip_restricted">IP Restricted ({{ $ipRestricted }})</option>
                </select>
            </div>
        </div>

        {{-- maXim-style KPI Summary Cards --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 16px;">
            <div style="background: #17a2b8; color: #fff; border-radius: 4px; padding: 12px 14px;">
                <div style="font-size: 11px; text-transform: uppercase; opacity: 0.9;">Total Staff &amp; Operators</div>
                <div style="font-size: 22px; font-weight: 700; margin-top: 2px;">{{ $totalStaff }}</div>
            </div>
            <div style="background: #28a745; color: #fff; border-radius: 4px; padding: 12px 14px;">
                <div style="font-size: 11px; text-transform: uppercase; opacity: 0.9;">2FA Enabled</div>
                <div style="font-size: 22px; font-weight: 700; margin-top: 2px;">{{ $twoFactorEnabled }}</div>
            </div>
            <div style="background: {{ $twoFactorPending > 0 ? '#dc3545' : '#6c757d' }}; color: #fff; border-radius: 4px; padding: 12px 14px;">
                <div style="font-size: 11px; text-transform: uppercase; opacity: 0.9;">2FA Pending (Alert)</div>
                <div style="font-size: 22px; font-weight: 700; margin-top: 2px;">{{ $twoFactorPending }}</div>
            </div>
            <div style="background: #343a40; color: #fff; border-radius: 4px; padding: 12px 14px;">
                <div style="font-size: 11px; text-transform: uppercase; opacity: 0.9;">IP Restricted Accounts</div>
                <div style="font-size: 22px; font-weight: 700; margin-top: 2px;">{{ $ipRestricted }}</div>
            </div>
        </div>

        {{-- Staff 2FA & IP Restrictions Table --}}
        <h3 style="font-size: 14px; font-weight: 700; margin: 0 0 8px; color: #212529;">Employee &amp; Zone 2FA / IP Restriction Status</h3>
        <div style="width: 100%; overflow-x: auto; border: 1px solid #dee2e6; border-radius: 3px; margin-bottom: 20px;">
            <table style="width: 100%; border-collapse: collapse; font-size: 12px; text-align: left;">
                <thead>
                    <tr style="background: #17a2b8; color: #ffffff;">
                        <th style="padding: 7px 10px; border: 1px solid #138496; width: 45px; text-align: center;">SL</th>
                        <th style="padding: 7px 10px; border: 1px solid #138496;">Username</th>
                        <th style="padding: 7px 10px; border: 1px solid #138496;">Full Name</th>
                        <th style="padding: 7px 10px; border: 1px solid #138496;">Role</th>
                        <th style="padding: 7px 10px; border: 1px solid #138496;">POP / Zone</th>
                        <th style="padding: 7px 10px; border: 1px solid #138496; text-align: center;">2-FA Status</th>
                        <th style="padding: 7px 10px; border: 1px solid #138496; text-align: center;">Allowed IP</th>
                        <th style="padding: 7px 10px; border: 1px solid #138496; text-align: center;">Account Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($staff as $index => $member)
                        <tr style="border-bottom: 1px solid #dee2e6; background: {{ $index % 2 === 0 ? '#ffffff' : '#f8f9fa' }};">
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6; text-align: center;">{{ $index + 1 }}</td>
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6; font-family: monospace; font-weight: 600;">{{ $member->username ?: $member->email }}</td>
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6; font-weight: 600;">{{ $member->name }}</td>
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6;">{{ $member->role ?? 'Staff' }}</td>
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6;">{{ $member->managedZone?->name ?? $member->pop?->name ?? 'Main POP' }}</td>
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6; text-align: center;">
                                @if ($member->usesTwoFactorAuthentication())
                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 3px; background: #d4edda; color: #155724; font-weight: 700; font-size: 11px;">ENABLED</span>
                                @else
                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 3px; background: #f8d7da; color: #721c24; font-weight: 700; font-size: 11px;">NOT SETUP</span>
                                @endif
                            </td>
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6; text-align: center; font-family: monospace;">
                                {{ $member->allowed_ip ?: 'Any IP' }}
                            </td>
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6; text-align: center;">
                                <span style="display: inline-block; padding: 2px 8px; border-radius: 3px; font-weight: 700; font-size: 11px; {{ ($member->status ?? 'active') === 'active' ? 'background:#d4edda;color:#155724;' : 'background:#e2e8f0;color:#475569;' }}">
                                    {{ strtoupper($member->status ?? 'active') }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="padding: 14px; text-align: center; color: #6c757d;">No staff records match this filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Recent Login / Security History (Last 3 Days) --}}
        <h3 style="font-size: 14px; font-weight: 700; margin: 0 0 8px; color: #212529;">Recent Security &amp; Activity History (Last 3 Days)</h3>
        <div style="width: 100%; overflow-x: auto; border: 1px solid #dee2e6; border-radius: 3px;">
            <table style="width: 100%; border-collapse: collapse; font-size: 12px; text-align: left;">
                <thead>
                    <tr style="background: #343a40; color: #ffffff;">
                        <th style="padding: 7px 10px; border: 1px solid #495057;">Time</th>
                        <th style="padding: 7px 10px; border: 1px solid #495057;">Actor</th>
                        <th style="padding: 7px 10px; border: 1px solid #495057;">Action</th>
                        <th style="padding: 7px 10px; border: 1px solid #495057;">Module</th>
                        <th style="padding: 7px 10px; border: 1px solid #495057;">Remarks</th>
                        <th style="padding: 7px 10px; border: 1px solid #495057; text-align: center;">IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentLogs as $log)
                        <tr style="border-bottom: 1px solid #dee2e6;">
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6; white-space: nowrap;">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6; font-weight: 600;">{{ $log->user?->name ?? 'System' }}</td>
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6;">{{ $log->action }}</td>
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6;">{{ $log->module ?? '-' }}</td>
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6;">{{ $log->remarks ?? '-' }}</td>
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6; text-align: center; font-family: monospace;">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding: 14px; text-align: center; color: #6c757d;">No security activity recorded in the last 3 days.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
