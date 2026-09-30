@php
    $invoice = $subscriber->invoices()->latest('id')->first();
    $packageRate = (float) ($subscriber->package?->price ?? 500);
    $discount = (float) ($subscriber->monthly_discount ?? 0);
    $netRate = max(0, $packageRate - $discount);
@endphp

<div style="font-family: Arial, sans-serif; background: #fff; color: #222; padding: 20px; border: 1px solid #ddd; max-width: 580px; margin: 0 auto; line-height: 1.5; font-size: 13px;">
    {{-- Header --}}
    <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #007bff; padding-bottom: 12px; margin-bottom: 16px;">
        <div>
            <h2 style="margin: 0; color: #007bff; font-size: 22px; font-weight: bold;">SIGNAL ICON</h2>
            <div style="font-size: 11px; color: #666;">Internet Service Provider &amp; IT Solutions</div>
            <div style="font-size: 11px; color: #666;">Dhaka, Bangladesh | Phone: 01700000000</div>
        </div>
        <div style="text-align: right;">
            <div style="font-size: 18px; font-weight: bold; color: #333;">BILL INVOICE</div>
            <div style="font-size: 12px; color: #555;"><strong>Inv #:</strong> {{ $invoice?->invoice_number ?? ('INV-' . date('Ym') . '-' . str_pad($subscriber->id, 4, '0', STR_PAD_LEFT)) }}</div>
            <div style="font-size: 12px; color: #555;"><strong>Date:</strong> {{ now()->format('d M Y') }}</div>
        </div>
    </div>

    {{-- Customer Details --}}
    <table style="width: 100%; margin-bottom: 16px; border: none;">
        <tr>
            <td style="width: 50%; vertical-align: top; border: none; padding: 0;">
                <div style="font-weight: bold; color: #555; font-size: 11px; text-transform: uppercase;">Billed To:</div>
                <div style="font-size: 14px; font-weight: bold;">{{ $subscriber->name }}</div>
                <div>Customer ID: <strong>{{ $subscriber->customer_id ?? $subscriber->id }}</strong></div>
                <div>Login ID: <strong>{{ $subscriber->pppoe_username }}</strong></div>
                <div>Phone: {{ $subscriber->phone }}</div>
                <div>Address: {{ $subscriber->address ?: 'N/A' }}</div>
            </td>
            <td style="width: 50%; vertical-align: top; text-align: right; border: none; padding: 0;">
                <div style="font-weight: bold; color: #555; font-size: 11px; text-transform: uppercase;">Connection Info:</div>
                <div>POP: <strong>{{ $subscriber->pop?->name ?? 'Main POP' }}</strong></div>
                <div>Package: <strong>{{ $subscriber->package?->name ?? '20 Mbps' }}</strong></div>
                <div>Billing Cycle: Day {{ $subscriber->billing_cycle_day ?? 10 }} of Month</div>
                <div>Status: <span style="color: green; font-weight: bold;">{{ strtoupper($subscriber->status) }}</span></div>
            </td>
        </tr>
    </table>

    {{-- Line Items Table --}}
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 16px;">
        <thead>
            <tr style="background-color: #f2f2f2; border-bottom: 1px solid #ddd;">
                <th style="padding: 8px; text-align: left; border: 1px solid #ddd;">Description</th>
                <th style="padding: 8px; text-align: center; border: 1px solid #ddd; width: 80px;">Speed</th>
                <th style="padding: 8px; text-align: right; border: 1px solid #ddd; width: 100px;">Rate (৳)</th>
                <th style="padding: 8px; text-align: right; border: 1px solid #ddd; width: 110px;">Total (৳)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="padding: 8px; border: 1px solid #ddd;">
                    Monthly Internet Subscription
                    <div style="font-size: 11px; color: #666;">Plan: {{ $subscriber->package?->name ?? 'Broadband Internet' }}</div>
                </td>
                <td style="padding: 8px; text-align: center; border: 1px solid #ddd;">{{ $subscriber->package?->download_speed ?? '20M' }}</td>
                <td style="padding: 8px; text-align: right; border: 1px solid #ddd;">{{ number_format($packageRate, 2) }}</td>
                <td style="padding: 8px; text-align: right; border: 1px solid #ddd;">{{ number_format($packageRate, 2) }}</td>
            </tr>
            @if($discount > 0)
            <tr>
                <td colspan="3" style="padding: 6px 8px; text-align: right; border: 1px solid #ddd; color: #e67e22;">
                    Special Monthly Discount:
                </td>
                <td style="padding: 6px 8px; text-align: right; border: 1px solid #ddd; color: #e67e22;">
                    -{{ number_format($discount, 2) }}
                </td>
            </tr>
            @endif
            <tr style="background-color: #f9f9f9; font-weight: bold;">
                <td colspan="3" style="padding: 8px; text-align: right; border: 1px solid #ddd;">Net Monthly Bill:</td>
                <td style="padding: 8px; text-align: right; border: 1px solid #ddd;">৳{{ number_format($netRate, 2) }}</td>
            </tr>
            <tr>
                <td colspan="3" style="padding: 6px 8px; text-align: right; border: 1px solid #ddd; color: #888;">Previous Balance:</td>
                <td style="padding: 6px 8px; text-align: right; border: 1px solid #ddd; color: {{ (float)$subscriber->balance < 0 ? '#dc3545' : '#28a745' }};">
                    ৳{{ number_format((float)$subscriber->balance, 2) }}
                </td>
            </tr>
            <tr style="background-color: #e8f4fd; font-weight: bold; font-size: 14px;">
                <td colspan="3" style="padding: 8px; text-align: right; border: 1px solid #007bff; color: #007bff;">Total Payable Amount:</td>
                <td style="padding: 8px; text-align: right; border: 1px solid #007bff; color: #007bff;">৳{{ number_format(max(0, $netRate - (float)$subscriber->balance), 2) }}</td>
            </tr>
        </tbody>
    </table>

    {{-- Payment Instructions --}}
    <div style="background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 4px; padding: 10px; font-size: 11px; margin-bottom: 16px;">
        <strong>Payment Instructions:</strong>
        <div>&bull; bKash / Nagad / Rocket Merchant: <strong>01700000000</strong> (Select 'Make Payment' and enter Customer ID as Reference)</div>
        <div>&bull; Bank Transfer: Dutch-Bangla Bank Ltd | A/C: 123-456-78901 | Signal Icon Network</div>
    </div>

    {{-- Actions --}}
    <div style="text-align: center;">
        <button type="button" onclick="window.print()" class="btn btn-sm btn-primary" style="padding: 6px 20px; background: #007bff; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 13px;">
            <i class="fa fa-print"></i> Print Invoice
        </button>
    </div>
</div>
