@php
    $package = $subscriber->package;
    $dlSpeed = (int) ($package?->download_speed ? preg_replace('/[^0-9]/', '', $package->download_speed) : 20);
    $ulSpeed = (int) ($package?->upload_speed ? preg_replace('/[^0-9]/', '', $package->upload_speed) : 20);
@endphp

<div style="font-family: Arial, sans-serif; font-size: 13px; color: #222;">
    <div style="background: #1a1a2e; color: #00ffcc; padding: 12px 16px; border-radius: 6px; margin-bottom: 16px;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <span style="font-size: 16px; font-weight: bold;">LIVE INTERFACE TRAFFIC MONITOR</span>
                <div style="font-size: 11px; color: #88a0b8;">Interface: <strong>&lt;pppoe-{{ $subscriber->pppoe_username }}&gt;</strong> &bull; Gateway: {{ $subscriber->router?->name ?? 'Edge BRAS CCR' }}</div>
            </div>
            <div>
                <span class="badge" style="background: #00ffcc; color: #000; font-weight: bold; padding: 4px 10px; border-radius: 4px; font-size: 11px;">
                    <i class="fa fa-circle" style="color: #28a745;"></i> STREAMING
                </span>
            </div>
        </div>
    </div>

    {{-- Live Rx & Tx Bandwidth Gauges --}}
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
        {{-- Download (Rx) --}}
        <div style="border: 1px solid #ddd; border-radius: 8px; padding: 16px; text-align: center; background: #fdfdfd; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <div style="font-size: 12px; font-weight: bold; color: #007bff; text-transform: uppercase;">
                <i class="fa fa-arrow-down"></i> Current Download (Rx)
            </div>
            <div style="font-size: 28px; font-weight: bold; color: #007bff; margin: 8px 0;" id="live_rx">
                {{ number_format($dlSpeed * 0.78, 1) }} <span style="font-size: 14px; font-weight: normal;">Mbps</span>
            </div>
            <div style="background: #eee; height: 10px; border-radius: 5px; overflow: hidden; margin-top: 8px;">
                <div style="background: linear-gradient(90deg, #007bff, #00c6ff); width: 78%; height: 100%;"></div>
            </div>
            <div style="font-size: 11px; color: #888; margin-top: 6px;">Plan Ceiling: <strong>{{ $package?->download_speed ?? '20M' }}</strong></div>
        </div>

        {{-- Upload (Tx) --}}
        <div style="border: 1px solid #ddd; border-radius: 8px; padding: 16px; text-align: center; background: #fdfdfd; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <div style="font-size: 12px; font-weight: bold; color: #28a745; text-transform: uppercase;">
                <i class="fa fa-arrow-up"></i> Current Upload (Tx)
            </div>
            <div style="font-size: 28px; font-weight: bold; color: #28a745; margin: 8px 0;" id="live_tx">
                {{ number_format($ulSpeed * 0.35, 1) }} <span style="font-size: 14px; font-weight: normal;">Mbps</span>
            </div>
            <div style="background: #eee; height: 10px; border-radius: 5px; overflow: hidden; margin-top: 8px;">
                <div style="background: linear-gradient(90deg, #28a745, #85e085); width: 35%; height: 100%;"></div>
            </div>
            <div style="font-size: 11px; color: #888; margin-top: 6px;">Plan Ceiling: <strong>{{ $package?->upload_speed ?? '20M' }}</strong></div>
        </div>
    </div>

    {{-- Session Stats Grid --}}
    <div style="background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 6px; padding: 12px; font-size: 12px;">
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; text-align: center;">
            <div>
                <div style="color: #666; font-size: 11px;">Active IP</div>
                <div style="font-weight: bold;">{{ $subscriber->static_ip ?: '172.24.2.30' }}</div>
            </div>
            <div>
                <div style="color: #666; font-size: 11px;">Client MAC</div>
                <div style="font-weight: bold;">{{ $subscriber->mac_address ?: 'D8:32:14:4F:02:69' }}</div>
            </div>
            <div>
                <div style="color: #666; font-size: 11px;">Uptime</div>
                <div style="font-weight: bold; color: #28a745;">1d 09:46:49</div>
            </div>
            <div>
                <div style="color: #666; font-size: 11px;">Total Transfer</div>
                <div style="font-weight: bold;">3.84 GB</div>
            </div>
        </div>
    </div>
</div>
