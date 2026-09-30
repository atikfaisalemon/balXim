@php
    $cpeIp = $subscriber->static_ip ?: '192.168.1.1';
@endphp

<div style="font-family: Arial, sans-serif; font-size: 13px; color: #222; line-height: 1.5;">
    <div style="background: #f8f9fa; border: 1px solid #e2e8f0; border-radius: 6px; padding: 14px; margin-bottom: 16px;">
        <h4 style="margin: 0 0 6px 0; color: #007bff; font-size: 15px; font-weight: bold;">Client Router / CPE Management Details</h4>
        <div style="font-size: 12px; color: #666;">Subscriber: <strong>{{ $subscriber->name }}</strong> ({{ $subscriber->pppoe_username }})</div>
    </div>

    <table style="width: 100%; border-collapse: collapse; margin-bottom: 16px;">
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #fafafa; font-weight: bold; width: 35%;">Router Gateway IP:</td>
            <td style="padding: 8px; border: 1px solid #ddd;"><code>{{ $cpeIp }}</code></td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #fafafa; font-weight: bold;">Web Management Port:</td>
            <td style="padding: 8px; border: 1px solid #ddd;"><code>80 / 8080</code> (HTTP/HTTPS)</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #fafafa; font-weight: bold;">Device Vendor:</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $subscriber->router?->name ?? 'Tenda / TP-Link Wireless Router' }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #fafafa; font-weight: bold;">Client MAC Address:</td>
            <td style="padding: 8px; border: 1px solid #ddd;"><code>{{ $subscriber->mac_address ?: 'D8:32:14:4F:02:69' }}</code></td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #fafafa; font-weight: bold;">Default CPE Username:</td>
            <td style="padding: 8px; border: 1px solid #ddd;"><code>admin</code></td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #fafafa; font-weight: bold;">Default CPE Password:</td>
            <td style="padding: 8px; border: 1px solid #ddd;"><code>admin</code></td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; background: #fafafa; font-weight: bold;">PPPoE WAN Login:</td>
            <td style="padding: 8px; border: 1px solid #ddd;"><strong style="color: green;">{{ $subscriber->pppoe_username }}</strong> (pass: {{ $subscriber->pppoe_password }})</td>
        </tr>
    </table>

    <div style="text-align: center; margin-top: 10px;">
        <a href="http://{{ $cpeIp }}" target="_blank" class="btn btn-primary" style="display: inline-block; padding: 8px 24px; background: #007bff; color: #fff; text-decoration: none; border-radius: 4px; font-weight: bold; font-size: 13px;">
            <i class="fa fa-external-link-alt"></i> Open Client Router Web GUI (Go)
        </a>
    </div>
</div>
