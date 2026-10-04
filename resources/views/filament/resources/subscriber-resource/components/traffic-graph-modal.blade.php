@php
    $package = $subscriber->package;
    $router = $subscriber->router;
    $traffic = $initialTraffic ?? [
        'success' => true,
        'online' => (bool) $subscriber->is_online,
        'error' => null,
        'router_name' => $router?->name ?? 'Edge BRAS CCR',
        'interface' => '<pppoe-' . $subscriber->pppoe_username . '>',
        'download_bps' => 0,
        'upload_bps' => 0,
        'download_mbps' => 0.0,
        'upload_mbps' => 0.0,
        'download_formatted' => '0 bps',
        'upload_formatted' => '0 bps',
        'download_percent' => 0.0,
        'upload_percent' => 0.0,
        'active_ip' => $subscriber->static_ip ?: 'Offline',
        'client_mac' => $subscriber->mac_address ?: 'Offline',
        'uptime' => $subscriber->uptime ?: 'Offline',
        'total_transfer' => '0 B',
        'total_download' => '0 B',
        'total_upload' => '0 B',
        'plan_ceiling_download' => $package?->download_speed ?? '20M',
        'plan_ceiling_upload' => $package?->upload_speed ?? '20M',
        'plan_ceiling_download_mbps' => 20.0,
        'plan_ceiling_upload_mbps' => 20.0,
        'timestamp' => now()->format('H:i:s'),
    ];
@endphp

<div
    x-data="{
        endpoint: '{{ route('subscribers.live-traffic', $subscriber) }}',
        online: {{ $traffic['online'] ? 'true' : 'false' }},
        isPaused: false,
        isFetching: false,
        lastUpdated: '{{ $traffic['timestamp'] }}',
        error: {{ json_encode($traffic['error']) }},

        // Live Rate Metrics
        rxMbps: {{ (float) $traffic['download_mbps'] }},
        txMbps: {{ (float) $traffic['upload_mbps'] }},
        rxBps: {{ (int) $traffic['download_bps'] }},
        txBps: {{ (int) $traffic['upload_bps'] }},
        rxFormatted: '{{ $traffic['download_formatted'] }}',
        txFormatted: '{{ $traffic['upload_formatted'] }}',
        rxPercent: {{ (float) $traffic['download_percent'] }},
        txPercent: {{ (float) $traffic['upload_percent'] }},

        // Plan Speeds
        planCeilingDl: '{{ $traffic['plan_ceiling_download'] }}',
        planCeilingUl: '{{ $traffic['plan_ceiling_upload'] }}',
        planDlMbps: {{ (float) $traffic['plan_ceiling_download_mbps'] }},
        planUlMbps: {{ (float) $traffic['plan_ceiling_upload_mbps'] }},

        // Session Stats
        activeIp: '{{ $traffic['active_ip'] }}',
        clientMac: '{{ $traffic['client_mac'] }}',
        uptime: '{{ $traffic['uptime'] }}',
        totalTransfer: '{{ $traffic['total_transfer'] }}',
        totalDownload: '{{ $traffic['total_download'] }}',
        totalUpload: '{{ $traffic['total_upload'] }}',
        interfaceName: '{{ $traffic['interface'] }}',
        routerName: '{{ $traffic['router_name'] }}',

        // Peak History
        peakRx: {{ (float) $traffic['download_mbps'] }},
        peakTx: {{ (float) $traffic['upload_mbps'] }},
        history: [],
        pollTimer: null,

        init() {
            // Push initial data point
            this.history.push({
                time: this.lastUpdated,
                rx: this.rxMbps,
                tx: this.txMbps,
            });

            this.$nextTick(() => {
                this.drawChart();
            });

            // Start polling every 2 seconds
            this.pollTimer = setInterval(() => {
                this.fetchTraffic();
            }, 2000);

            // Cleanup when modal unmounts
            this.$cleanup(() => {
                if (this.pollTimer) {
                    clearInterval(this.pollTimer);
                    this.pollTimer = null;
                }
            });

            // Redraw on window resize
            window.addEventListener('resize', () => {
                this.drawChart();
            });
        },

        async fetchTraffic() {
            if (this.isPaused || this.isFetching) {
                return;
            }

            if (!document.body.contains(this.$el)) {
                if (this.pollTimer) {
                    clearInterval(this.pollTimer);
                    this.pollTimer = null;
                }
                return;
            }

            this.isFetching = true;

            try {
                const response = await fetch(this.endpoint, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                const data = await response.json();

                this.online = Boolean(data.online);
                this.error = data.error || null;
                this.rxMbps = Number(data.download_mbps || 0);
                this.txMbps = Number(data.upload_mbps || 0);
                this.rxBps = Number(data.download_bps || 0);
                this.txBps = Number(data.upload_bps || 0);
                this.rxFormatted = data.download_formatted || '0 bps';
                this.txFormatted = data.upload_formatted || '0 bps';
                this.rxPercent = Number(data.download_percent || 0);
                this.txPercent = Number(data.upload_percent || 0);

                this.activeIp = data.active_ip || 'Offline';
                this.clientMac = data.client_mac || 'Offline';
                this.uptime = data.uptime || 'Offline';
                this.totalTransfer = data.total_transfer || '0 B';
                this.totalDownload = data.total_download || '0 B';
                this.totalUpload = data.total_upload || '0 B';
                this.lastUpdated = data.timestamp || new Date().toLocaleTimeString();

                if (data.interface) this.interfaceName = data.interface;
                if (data.router_name) this.routerName = data.router_name;

                this.peakRx = Math.max(this.peakRx, this.rxMbps);
                this.peakTx = Math.max(this.peakTx, this.txMbps);

                this.history.push({
                    time: this.lastUpdated,
                    rx: this.rxMbps,
                    tx: this.txMbps,
                });

                if (this.history.length > 30) {
                    this.history.shift();
                }

                this.drawChart();
            } catch (err) {
                this.error = 'Live link standby: ' + err.message;
            } finally {
                this.isFetching = false;
            }
        },

        togglePause() {
            this.isPaused = !this.isPaused;
            if (!this.isPaused) {
                this.fetchTraffic();
            }
        },

        drawChart() {
            const canvas = this.$refs.trafficCanvas;
            if (!canvas) return;

            const rect = canvas.getBoundingClientRect();
            if (rect.width === 0) return;

            const dpr = window.devicePixelRatio || 1;
            canvas.width = rect.width * dpr;
            canvas.height = 160 * dpr;

            const ctx = canvas.getContext('2d');
            ctx.resetTransform();
            ctx.scale(dpr, dpr);

            const W = rect.width;
            const H = 160;
            const padL = 45;
            const padR = 15;
            const padT = 20;
            const padB = 25;
            const chartW = W - padL - padR;
            const chartH = H - padT - padB;

            // Background
            ctx.fillStyle = '#0f172a';
            ctx.fillRect(0, 0, W, H);

            // Calculate scale ceiling
            let maxVal = Math.max(
                this.planDlMbps || 10,
                this.peakRx,
                this.peakTx,
                ...this.history.map(h => Math.max(h.rx, h.tx)),
                2.0
            );
            maxVal = Math.ceil(maxVal * 1.15 * 10) / 10;

            // Draw Grid Lines & Y-axis labels
            ctx.lineWidth = 1;
            ctx.strokeStyle = '#1e293b';
            ctx.fillStyle = '#64748b';
            ctx.font = '10px monospace';
            ctx.textAlign = 'right';

            const steps = 4;
            for (let i = 0; i <= steps; i++) {
                const y = padT + (chartH / steps) * i;
                const val = maxVal - (maxVal / steps) * i;

                ctx.beginPath();
                ctx.moveTo(padL, y);
                ctx.lineTo(W - padR, y);
                ctx.stroke();

                ctx.fillText(val >= 10 ? val.toFixed(0) + 'M' : val.toFixed(1) + 'M', padL - 8, y + 3);
            }

            if (this.history.length === 0) return;

            const totalPoints = 30;
            const stepX = chartW / (totalPoints - 1);
            const startIdx = totalPoints - this.history.length;

            const getX = (idx) => padL + (startIdx + idx) * stepX;
            const getY = (val) => padT + chartH - (Math.min(val, maxVal) / maxVal) * chartH;

            // 1. Draw Download (Rx) - Cyan / Blue Area & Line
            ctx.beginPath();
            const firstX = getX(0);
            ctx.moveTo(firstX, padT + chartH);

            for (let i = 0; i < this.history.length; i++) {
                const x = getX(i);
                const y = getY(this.history[i].rx);
                if (i === 0) ctx.lineTo(x, y);
                else ctx.lineTo(x, y);
            }
            const lastX = getX(this.history.length - 1);
            ctx.lineTo(lastX, padT + chartH);
            ctx.closePath();

            const rxGrad = ctx.createLinearGradient(0, padT, 0, padT + chartH);
            rxGrad.addColorStop(0, 'rgba(0, 198, 255, 0.35)');
            rxGrad.addColorStop(1, 'rgba(0, 198, 255, 0.02)');
            ctx.fillStyle = rxGrad;
            ctx.fill();

            // Rx Stroke line
            ctx.beginPath();
            for (let i = 0; i < this.history.length; i++) {
                const x = getX(i);
                const y = getY(this.history[i].rx);
                if (i === 0) ctx.moveTo(x, y);
                else ctx.lineTo(x, y);
            }
            ctx.strokeStyle = '#00c6ff';
            ctx.lineWidth = 2;
            ctx.stroke();

            // 2. Draw Upload (Tx) - Emerald Green Area & Line
            ctx.beginPath();
            ctx.moveTo(firstX, padT + chartH);

            for (let i = 0; i < this.history.length; i++) {
                const x = getX(i);
                const y = getY(this.history[i].tx);
                if (i === 0) ctx.lineTo(x, y);
                else ctx.lineTo(x, y);
            }
            ctx.lineTo(lastX, padT + chartH);
            ctx.closePath();

            const txGrad = ctx.createLinearGradient(0, padT, 0, padT + chartH);
            txGrad.addColorStop(0, 'rgba(40, 167, 69, 0.35)');
            txGrad.addColorStop(1, 'rgba(40, 167, 69, 0.02)');
            ctx.fillStyle = txGrad;
            ctx.fill();

            // Tx Stroke line
            ctx.beginPath();
            for (let i = 0; i < this.history.length; i++) {
                const x = getX(i);
                const y = getY(this.history[i].tx);
                if (i === 0) ctx.moveTo(x, y);
                else ctx.lineTo(x, y);
            }
            ctx.strokeStyle = '#28a745';
            ctx.lineWidth = 2;
            ctx.stroke();

            // Active pulse dots on current values
            const currRxY = getY(this.rxMbps);
            const currTxY = getY(this.txMbps);

            ctx.fillStyle = '#00c6ff';
            ctx.beginPath();
            ctx.arc(lastX, currRxY, 4, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = '#28a745';
            ctx.beginPath();
            ctx.arc(lastX, currTxY, 4, 0, Math.PI * 2);
            ctx.fill();

            // Time axis labels
            ctx.fillStyle = '#64748b';
            ctx.textAlign = 'center';
            ctx.font = '9px monospace';
            ctx.fillText('-60s', padL, H - 8);
            ctx.fillText('-30s', padL + chartW / 2, H - 8);
            ctx.fillText('Live (Now)', W - padR - 15, H - 8);
        }
    }"
    style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-size: 13px; color: #1e293b;"
>
    <style>
        @keyframes pulse-dot {
            0% { transform: scale(0.95); opacity: 0.8; }
            50% { transform: scale(1.3); opacity: 1; }
            100% { transform: scale(0.95); opacity: 0.8; }
        }
        .pulse-live-indicator {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #28a745;
            animation: pulse-dot 1.5s infinite;
        }
    </style>

    {{-- Header Banner --}}
    <div style="background: #1a1a2e; color: #00ffcc; padding: 12px 18px; border-radius: 8px; margin-bottom: 16px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
            <div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 16px; font-weight: bold; letter-spacing: 0.5px;">LIVE INTERFACE TRAFFIC MONITOR</span>
                </div>
                <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">
                    Interface: <strong style="color: #cbd5e1;" x-text="interfaceName">&lt;pppoe-{{ $subscriber->pppoe_username }}&gt;</strong>
                    &bull; Gateway: <strong style="color: #cbd5e1;" x-text="routerName">{{ $subscriber->router?->name ?? 'HS-Cloud-MTK' }}</strong>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 8px;">
                {{-- Status Pill --}}
                <template x-if="online && !isPaused">
                    <span style="background: #00ffcc; color: #000; font-weight: bold; padding: 4px 10px; border-radius: 6px; font-size: 11px; display: inline-flex; align-items: center; gap: 6px;">
                        <span class="pulse-live-indicator"></span> STREAMING
                    </span>
                </template>
                <template x-if="online && isPaused">
                    <span style="background: #f59e0b; color: #000; font-weight: bold; padding: 4px 10px; border-radius: 6px; font-size: 11px; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fa fa-pause"></i> PAUSED
                    </span>
                </template>
                <template x-if="!online">
                    <span style="background: #475569; color: #f1f5f9; font-weight: bold; padding: 4px 10px; border-radius: 6px; font-size: 11px; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fa fa-circle" style="color: #94a3b8;"></i> OFFLINE
                    </span>
                </template>

                {{-- Action Controls --}}
                <button
                    type="button"
                    x-on:click="togglePause()"
                    x-bind:title="isPaused ? 'Resume live streaming' : 'Pause streaming'"
                    style="background: #2d3748; color: #cbd5e1; border: 1px solid #4a5568; padding: 4px 8px; border-radius: 4px; font-size: 11px; cursor: pointer; transition: background 0.15s;"
                >
                    <i class="fa" x-bind:class="isPaused ? 'fa-play' : 'fa-pause'"></i>
                    <span x-text="isPaused ? 'Resume' : 'Pause'" style="margin-left: 2px;"></span>
                </button>

                <button
                    type="button"
                    x-on:click="fetchTraffic()"
                    title="Poll router immediately"
                    style="background: #2d3748; color: #cbd5e1; border: 1px solid #4a5568; padding: 4px 8px; border-radius: 4px; font-size: 11px; cursor: pointer; transition: background 0.15s;"
                >
                    <i class="fa fa-sync" x-bind:class="{ 'fa-spin': isFetching }"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- Offline or Connection Warning --}}
    <template x-if="!online">
        <div style="background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; font-size: 12px; display: flex; align-items: center; gap: 8px;">
            <i class="fa fa-exclamation-triangle" style="font-size: 16px;"></i>
            <span><strong>Subscriber is currently offline:</strong> No active PPPoE session found on the gateway router. Traffic counters will resume streaming once client reconnects.</span>
        </div>
    </template>

    <template x-if="error && online">
        <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 8px 12px; border-radius: 6px; margin-bottom: 16px; font-size: 11px;">
            <i class="fa fa-info-circle"></i> <span x-text="error"></span>
        </div>
    </template>

    {{-- Live Rx & Tx Bandwidth Gauges --}}
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
        {{-- Download (Rx) --}}
        <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; text-align: center; background: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                <div style="font-size: 12px; font-weight: bold; color: #007bff; text-transform: uppercase; display: flex; align-items: center; gap: 4px;">
                    <i class="fa fa-arrow-down"></i> Current Download (Rx)
                </div>
                <div style="font-size: 10px; color: #64748b;" x-text="'Peak: ' + peakRx.toFixed(2) + ' Mbps'"></div>
            </div>

            <div style="font-size: 28px; font-weight: bold; color: #007bff; margin: 6px 0;" id="live_rx">
                <span x-text="rxMbps >= 1.0 ? rxMbps.toFixed(1) : (rxBps > 0 ? (rxBps >= 1000 ? (rxBps/1000).toFixed(1) : rxBps) : '0.0')">
                    {{ $traffic['download_mbps'] >= 1.0 ? number_format($traffic['download_mbps'], 1) : ($traffic['download_bps'] > 0 ? number_format($traffic['download_bps'] / 1000, 1) : '0.0') }}
                </span>
                <span style="font-size: 14px; font-weight: normal;" x-text="rxMbps >= 1.0 ? 'Mbps' : (rxBps >= 1000 ? 'Kbps' : (rxBps > 0 ? 'bps' : 'Mbps'))">
                    {{ $traffic['download_mbps'] >= 1.0 ? 'Mbps' : ($traffic['download_bps'] >= 1000 ? 'Kbps' : 'Mbps') }}
                </span>
            </div>

            <div style="background: #f1f5f9; height: 10px; border-radius: 5px; overflow: hidden; margin-top: 8px; position: relative;">
                <div
                    style="background: linear-gradient(90deg, #007bff, #00c6ff); height: 100%; transition: width 0.4s ease-in-out;"
                    x-bind:style="'width: ' + rxPercent + '%;'"
                ></div>
            </div>

            <div style="display: flex; justify-content: space-between; font-size: 11px; color: #64748b; margin-top: 6px;">
                <span>Plan Ceiling: <strong style="color: #334155;" x-text="planCeilingDl">{{ $traffic['plan_ceiling_download'] }}</strong></span>
                <span style="font-family: monospace;" x-text="rxFormatted + ' (' + rxBps.toLocaleString() + ' bps)'">{{ $traffic['download_formatted'] }}</span>
            </div>
        </div>

        {{-- Upload (Tx) --}}
        <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; text-align: center; background: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                <div style="font-size: 12px; font-weight: bold; color: #28a745; text-transform: uppercase; display: flex; align-items: center; gap: 4px;">
                    <i class="fa fa-arrow-up"></i> Current Upload (Tx)
                </div>
                <div style="font-size: 10px; color: #64748b;" x-text="'Peak: ' + peakTx.toFixed(2) + ' Mbps'"></div>
            </div>

            <div style="font-size: 28px; font-weight: bold; color: #28a745; margin: 6px 0;" id="live_tx">
                <span x-text="txMbps >= 1.0 ? txMbps.toFixed(1) : (txBps > 0 ? (txBps >= 1000 ? (txBps/1000).toFixed(1) : txBps) : '0.0')">
                    {{ $traffic['upload_mbps'] >= 1.0 ? number_format($traffic['upload_mbps'], 1) : ($traffic['upload_bps'] > 0 ? number_format($traffic['upload_bps'] / 1000, 1) : '0.0') }}
                </span>
                <span style="font-size: 14px; font-weight: normal;" x-text="txMbps >= 1.0 ? 'Mbps' : (txBps >= 1000 ? 'Kbps' : (txBps > 0 ? 'bps' : 'Mbps'))">
                    {{ $traffic['upload_mbps'] >= 1.0 ? 'Mbps' : ($traffic['upload_bps'] >= 1000 ? 'Kbps' : 'Mbps') }}
                </span>
            </div>

            <div style="background: #f1f5f9; height: 10px; border-radius: 5px; overflow: hidden; margin-top: 8px; position: relative;">
                <div
                    style="background: linear-gradient(90deg, #28a745, #85e085); height: 100%; transition: width 0.4s ease-in-out;"
                    x-bind:style="'width: ' + txPercent + '%;'"
                ></div>
            </div>

            <div style="display: flex; justify-content: space-between; font-size: 11px; color: #64748b; margin-top: 6px;">
                <span>Plan Ceiling: <strong style="color: #334155;" x-text="planCeilingUl">{{ $traffic['plan_ceiling_upload'] }}</strong></span>
                <span style="font-family: monospace;" x-text="txFormatted + ' (' + txBps.toLocaleString() + ' bps)'">{{ $traffic['upload_formatted'] }}</span>
            </div>
        </div>
    </div>

    {{-- Live Bandwidth Traffic Graph Canvas --}}
    <div style="background: #0f172a; border: 1px solid #1e293b; border-radius: 8px; padding: 12px; margin-bottom: 16px; box-shadow: inset 0 2px 4px rgba(0,0,0,0.3);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid #1e293b;">
            <div style="color: #94a3b8; font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px;">
                <i class="fa fa-chart-area" style="color: #38bdf8; margin-right: 4px;"></i> Live Bandwidth History (Last 60 Seconds)
            </div>
            <div style="display: flex; align-items: center; gap: 14px; font-size: 11px;">
                <div style="display: flex; align-items: center; gap: 6px;">
                    <span style="display: inline-block; width: 10px; height: 10px; background: #00c6ff; border-radius: 2px;"></span>
                    <span style="color: #94a3b8;">Rx (Download):</span>
                    <strong style="color: #00c6ff;" x-text="rxFormatted">{{ $traffic['download_formatted'] }}</strong>
                </div>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <span style="display: inline-block; width: 10px; height: 10px; background: #28a745; border-radius: 2px;"></span>
                    <span style="color: #94a3b8;">Tx (Upload):</span>
                    <strong style="color: #28a745;" x-text="txFormatted">{{ $traffic['upload_formatted'] }}</strong>
                </div>
            </div>
        </div>

        <div style="width: 100%; height: 160px; position: relative;">
            <canvas x-ref="trafficCanvas" style="width: 100%; height: 160px; display: block; border-radius: 4px;"></canvas>
        </div>
    </div>

    {{-- Session Stats Grid --}}
    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; font-size: 12px; margin-bottom: 12px;">
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; text-align: center;">
            <div style="border-right: 1px solid #e2e8f0; padding-right: 8px;">
                <div style="color: #64748b; font-size: 11px; margin-bottom: 2px; text-transform: uppercase;">Active IP</div>
                <div style="font-weight: bold; font-family: monospace; font-size: 13px; color: #0284c7;" x-text="activeIp">{{ $traffic['active_ip'] }}</div>
            </div>
            <div style="border-right: 1px solid #e2e8f0; padding-right: 8px;">
                <div style="color: #64748b; font-size: 11px; margin-bottom: 2px; text-transform: uppercase;">Client MAC</div>
                <div style="font-weight: bold; font-family: monospace; font-size: 13px; color: #475569;" x-text="clientMac">{{ $traffic['client_mac'] }}</div>
            </div>
            <div style="border-right: 1px solid #e2e8f0; padding-right: 8px;">
                <div style="color: #64748b; font-size: 11px; margin-bottom: 2px; text-transform: uppercase;">Session Uptime</div>
                <div style="font-weight: bold; font-size: 13px; color: #16a34a;" x-text="uptime">{{ $traffic['uptime'] }}</div>
            </div>
            <div>
                <div style="color: #64748b; font-size: 11px; margin-bottom: 2px; text-transform: uppercase;">Total Transfer</div>
                <div style="font-weight: bold; font-size: 13px; color: #0f172a;" x-text="totalTransfer">{{ $traffic['total_transfer'] }}</div>
                <div style="font-size: 10px; color: #94a3b8; margin-top: 2px;" x-text="'Rx: ' + totalUpload + ' • Tx: ' + totalDownload">
                    Rx: {{ $traffic['total_upload'] }} &bull; Tx: {{ $traffic['total_download'] }}
                </div>
            </div>
        </div>
    </div>

    {{-- Footer Info --}}
    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 11px; color: #94a3b8; padding: 2px 4px;">
        <div>
            <i class="fa fa-broadcast-tower" style="color: #22c55e;"></i>
            <span>RouterOS API Stream &bull; Polling every 2.0s &bull; Last updated: <strong style="color: #64748b;" x-text="lastUpdated">{{ $traffic['timestamp'] }}</strong></span>
        </div>
        <div>
            <span x-show="isFetching" style="color: #0284c7;">
                <i class="fa fa-spinner fa-spin"></i> Syncing...
            </span>
        </div>
    </div>
</div>
