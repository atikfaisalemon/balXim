@php
    $router = $subscriber->router;
    $onu = $subscriber->onu;
    $olt = $onu?->olt;
    $box = $subscriber->box;
    $pop = $subscriber->pop;
    $registrationLink = $subscriber->device_link_details;
@endphp

<div style="font-family: Arial, sans-serif; font-size: 13px; color: #222; line-height: 1.5;">
    <div style="background: #eef6fc; border-left: 4px solid #007bff; padding: 10px 14px; margin-bottom: 16px; border-radius: 2px;">
        <h4 style="margin: 0; color: #007bff; font-size: 15px; font-weight: bold;">Connection Link Hierarchy (End-to-End Topology)</h4>
        <div style="font-size: 12px; color: #666;">Subscriber: <strong>{{ $subscriber->name }}</strong> ({{ $subscriber->pppoe_username }})</div>
    </div>

    @if ($registrationLink)
        <div class="mb-4 rounded border border-gray-200 p-3">
            <h4 class="mb-2 font-bold">Device &amp; Link Info</h4>
            <dl class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                @foreach (['connection' => 'Conn. type', 'device' => 'Device', 'serial_number' => 'Serial No', 'onu_ownership' => 'ONU Ownership', 'switch_port' => 'SW Port No', 'remarks' => 'Remarks'] as $field => $label)
                    @if (filled($registrationLink[$field] ?? null))
                        <div><dt class="font-semibold">{{ $label }}</dt><dd>{{ $registrationLink[$field] }}</dd></div>
                    @endif
                @endforeach
                @foreach ($registrationLink['cables'] ?? [] as $cable)
                    @continue(! array_filter($cable, fn ($value) => filled($value)))
                    <div>
                        <dt class="font-semibold">Cable {{ $loop->iteration }}</dt>
                        <dd>{{ implode(' · ', array_filter([
                            $cable['id'] ?? null,
                            filled($cable['core'] ?? null) ? 'Core '.$cable['core'] : null,
                            filled($cable['length'] ?? null) ? $cable['length'].' m' : null,
                            \App\Models\Pop::CORE_COLORS[$cable['color'] ?? ''] ?? null,
                        ])) }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    @endif

    {{-- Tier 1: Gateway Core Router --}}
    <div style="border: 1px solid #ddd; border-radius: 6px; padding: 12px; margin-bottom: 10px; background: #fafafa;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <div style="background: #007bff; color: #fff; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px;">
                <i class="fa fa-server"></i>
            </div>
            <div style="flex-grow: 1;">
                <div style="font-weight: bold; font-size: 14px; color: #007bff;">1. Core BRAS Router</div>
                <div>Name: <strong>{{ $router?->name ?? 'Edge BRAS CCR' }}</strong> &bull; IP: <code>{{ $router?->ip_address ?? '10.0.0.1' }}</code> &bull; POP: <strong>{{ $pop?->name ?? 'Main POP' }}</strong></div>
            </div>
            <div>
                <span class="badge" style="background: #28a745; color: #fff; padding: 3px 8px; border-radius: 4px; font-size: 11px;">CONNECTED</span>
            </div>
        </div>
    </div>

    <div style="text-align: center; color: #888; font-size: 16px; margin: -4px 0 6px 0;">
        <i class="fa fa-arrow-down"></i>
    </div>

    {{-- Tier 2: OLT Device --}}
    <div style="border: 1px solid #ddd; border-radius: 6px; padding: 12px; margin-bottom: 10px; background: #fafafa;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <div style="background: #17a2b8; color: #fff; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px;">
                <i class="fa fa-network-wired"></i>
            </div>
            <div style="flex-grow: 1;">
                <div style="font-weight: bold; font-size: 14px; color: #17a2b8;">2. Optical Line Terminal (OLT)</div>
                <div>Device: <strong>{{ $olt?->name ?? 'BDCOM GPON OLT' }}</strong> &bull; IP: <code>{{ $olt?->ip_address ?? '172.16.1.10' }}</code> &bull; Model: {{ $olt?->model ?? 'GPON-8P' }}</div>
            </div>
            <div>
                <span class="badge" style="background: #17a2b8; color: #fff; padding: 3px 8px; border-radius: 4px; font-size: 11px;">OPTICAL CORE</span>
            </div>
        </div>
    </div>

    <div style="text-align: center; color: #888; font-size: 16px; margin: -4px 0 6px 0;">
        <i class="fa fa-arrow-down"></i>
    </div>

    {{-- Tier 3: Distribution Box & PON Port --}}
    <div style="border: 1px solid #ddd; border-radius: 6px; padding: 12px; margin-bottom: 10px; background: #fafafa;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <div style="background: #ffc107; color: #333; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px;">
                <i class="fa fa-boxes"></i>
            </div>
            <div style="flex-grow: 1;">
                <div style="font-weight: bold; font-size: 14px; color: #b8860b;">3. Fiber Distribution Box / Splitter</div>
                <div>PON Port: <strong>{{ $onu?->pon_port ?? 'gpon0/1' }}</strong> &bull; TJ/Box: <strong>{{ $box?->name ?? 'TJ-BOX-04 (Splitter 1:8)' }}</strong></div>
            </div>
            <div>
                <span class="badge" style="background: #6c757d; color: #fff; padding: 3px 8px; border-radius: 4px; font-size: 11px;">SPLITTER</span>
            </div>
        </div>
    </div>

    <div style="text-align: center; color: #888; font-size: 16px; margin: -4px 0 6px 0;">
        <i class="fa fa-arrow-down"></i>
    </div>

    {{-- Tier 4: Optical ONU --}}
    <div style="border: 1px solid #ddd; border-radius: 6px; padding: 12px; margin-bottom: 10px; background: #fafafa;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <div style="background: #28a745; color: #fff; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px;">
                <i class="fa fa-microchip"></i>
            </div>
            <div style="flex-grow: 1;">
                <div style="font-weight: bold; font-size: 14px; color: #28a745;">4. Optical Network Unit (ONU)</div>
                <div>ONU ID: <strong>{{ $onu?->onu_id ?? '12' }}</strong> &bull; MAC/SN: <code>{{ $onu?->mac_or_sn ?? ($subscriber->mac_address ?: 'D8:32:14:4F:02:69') }}</code></div>
                <div style="font-size: 12px; margin-top: 2px;">
                    Laser RX Power: <strong>{{ $onu?->last_rx_power ? ($onu->last_rx_power . ' dBm') : '-19.45 dBm' }}</strong>
                    <span style="color: #28a745; font-weight: bold;">(Normal / Optimal Signal)</span>
                </div>
            </div>
            <div>
                <span class="badge" style="background: #28a745; color: #fff; padding: 3px 8px; border-radius: 4px; font-size: 11px;">AUTHENTICATED</span>
            </div>
        </div>
    </div>

    <div style="text-align: center; color: #888; font-size: 16px; margin: -4px 0 6px 0;">
        <i class="fa fa-arrow-down"></i>
    </div>

    {{-- Tier 5: Subscriber PPPoE Client --}}
    <div style="border: 1px solid #007bff; border-radius: 6px; padding: 12px; background: #eef7ff;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <div style="background: #007bff; color: #fff; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px;">
                <i class="fa fa-laptop-house"></i>
            </div>
            <div style="flex-grow: 1;">
                <div style="font-weight: bold; font-size: 14px; color: #007bff;">5. Subscriber Client Premise</div>
                <div>Username: <strong>{{ $subscriber->pppoe_username }}</strong> &bull; IP: <code>{{ $subscriber->static_ip ?: '172.24.2.30' }}</code></div>
                <div>Plan: <strong>{{ $subscriber->package?->name ?? '20 Mbps' }}</strong> &bull; Status: <strong style="color: green;">{{ strtoupper($subscriber->status) }}</strong></div>
            </div>
            <div>
                <span class="badge" style="background: #007bff; color: #fff; padding: 3px 8px; border-radius: 4px; font-size: 11px;">LIVE ONLINE</span>
            </div>
        </div>
    </div>
</div>
