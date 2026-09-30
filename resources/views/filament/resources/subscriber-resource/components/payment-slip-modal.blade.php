@php
    $lastPayment = $subscriber->payments()->latest('payment_date')->first();
@endphp

<div style="font-family: 'Courier New', Courier, monospace; background: #fff; color: #000; padding: 16px; border: 1px dashed #999; max-width: 380px; margin: 0 auto; line-height: 1.4;">
    <div style="text-align: center; border-bottom: 1px dashed #000; padding-bottom: 8px; margin-bottom: 8px;">
        <h3 style="margin: 0; font-size: 18px; font-weight: bold;">SIGNAL ICON NETWORK</h3>
        <div style="font-size: 11px;">High Speed Optical Fiber Broadband</div>
        <div style="font-size: 11px;">Helpdesk: 01700000000 | support@signalicon.com</div>
        <div style="font-size: 12px; font-weight: bold; margin-top: 4px;">MONEY RECEIPT (CUSTOMER COPY)</div>
    </div>

    <table style="width: 100%; font-size: 12px; margin-bottom: 8px;">
        <tr>
            <td><strong>Receipt No:</strong></td>
            <td style="text-align: right;">{{ $lastPayment?->receipt_number ?: ('RCP-' . ($lastPayment?->id ?? '1001')) }}</td>
        </tr>
        <tr>
            <td><strong>Date & Time:</strong></td>
            <td style="text-align: right;">{{ $lastPayment?->payment_date?->format('d-M-Y h:i A') ?? now()->format('d-M-Y h:i A') }}</td>
        </tr>
        <tr>
            <td><strong>Customer ID:</strong></td>
            <td style="text-align: right;">{{ $subscriber->customer_id ?? $subscriber->id }}</td>
        </tr>
        <tr>
            <td><strong>Login ID:</strong></td>
            <td style="text-align: right;"><strong>{{ $subscriber->pppoe_username }}</strong></td>
        </tr>
        <tr>
            <td><strong>Customer Name:</strong></td>
            <td style="text-align: right;">{{ $subscriber->name }}</td>
        </tr>
        <tr>
            <td><strong>Package:</strong></td>
            <td style="text-align: right;">{{ $subscriber->package?->name ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Payment Method:</strong></td>
            <td style="text-align: right; text-transform: uppercase;">{{ $lastPayment?->payment_method ?? 'CASH' }}</td>
        </tr>
    </table>

    <div style="border-top: 1px dashed #000; border-bottom: 1px dashed #000; padding: 8px 0; margin: 8px 0;">
        <div style="display: flex; justify-content: space-between; font-size: 14px; font-weight: bold;">
            <span>AMOUNT RECEIVED:</span>
            <span>৳{{ number_format((float) ($lastPayment?->amount ?? $subscriber->net_monthly_bill), 2) }}</span>
        </div>
        <div style="display: flex; justify-content: space-between; font-size: 11px; margin-top: 4px;">
            <span>Current Balance:</span>
            <span>৳{{ number_format((float) $subscriber->balance, 2) }}</span>
        </div>
        <div style="display: flex; justify-content: space-between; font-size: 11px;">
            <span>Valid Until:</span>
            <span>{{ $subscriber->expiry_date?->format('d M Y, h:i A') ?? 'N/A' }}</span>
        </div>
    </div>

    <div style="font-size: 11px; text-align: center; margin-top: 10px;">
        <div>Received with thanks by: <strong>{{ $lastPayment?->received_by ?? 'Signal Icon Billing Counter' }}</strong></div>
        <div style="margin-top: 6px; font-style: italic;">* This is a computer generated payment acknowledgment *</div>
    </div>

    <div style="text-align: center; margin-top: 14px;">
        <button type="button" onclick="window.print()" class="btn btn-sm btn-primary" style="padding: 6px 16px; background: #007bff; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; font-family: sans-serif;">
            <i class="fa fa-print"></i> Print Slip
        </button>
    </div>
</div>
