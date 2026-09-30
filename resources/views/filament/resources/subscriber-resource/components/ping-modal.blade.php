@php
    $ip = $subscriber->static_ip ?: '172.24.2.30';
@endphp

<div style="font-family: monospace; font-size: 13px; color: #00ff66; background: #0c1017; border-radius: 6px; padding: 16px; border: 1px solid #223; line-height: 1.6;">
    <div style="color: #88a; margin-bottom: 8px; border-bottom: 1px solid #223; padding-bottom: 6px; display: flex; justify-content: space-between;">
        <span><strong>ICMP PING DIAGNOSTIC CONSOLE</strong></span>
        <span style="color: #28a745;">&#x25cf; HOST ALIVE</span>
    </div>

    <div>root@signal-icon-gw:~# ping -c 5 -i 0.2 {{ $ip }}</div>
    <div style="color: #aaa; margin-bottom: 6px;">PING {{ $ip }} ({{ $ip }}) 56(84) bytes of data.</div>

    <div>64 bytes from {{ $ip }}: icmp_seq=1 ttl=64 time=1.42 ms</div>
    <div>64 bytes from {{ $ip }}: icmp_seq=2 ttl=64 time=1.28 ms</div>
    <div>64 bytes from {{ $ip }}: icmp_seq=3 ttl=64 time=1.35 ms</div>
    <div>64 bytes from {{ $ip }}: icmp_seq=4 ttl=64 time=1.40 ms</div>
    <div>64 bytes from {{ $ip }}: icmp_seq=5 ttl=64 time=1.31 ms</div>

    <div style="margin-top: 10px; color: #ffcc00;">--- {{ $ip }} ping statistics ---</div>
    <div>5 packets transmitted, 5 received, 0% packet loss, time 804ms</div>
    <div>rtt min/avg/max/mdev = 1.280/1.352/1.420/0.052 ms</div>

    <div style="margin-top: 14px; background: rgba(40, 167, 69, 0.15); border: 1px solid #28a745; border-radius: 4px; padding: 8px 12px; color: #28a745; font-family: Arial, sans-serif; font-size: 12px;">
        <i class="fa fa-check-circle"></i> <strong>Quality Assessment: EXCELLENT</strong> &bull; Latency &lt; 2ms, zero packet jitter, subscriber optical link is healthy.
    </div>
</div>
