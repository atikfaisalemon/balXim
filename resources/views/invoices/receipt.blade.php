<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - {{ $invoice->invoice_number }}</title>
    <style>
        * {
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }
        body {
            background-color: #f4f5f7;
            padding: 30px;
            color: #1f2937;
        }
        .invoice-card {
            background: #ffffff;
            max-width: 650px;
            margin: 0 auto;
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 20px;
            margin-bottom: 25px;
        }
        .company-name {
            font-size: 24px;
            font-weight: 800;
            color: #2563eb;
            letter-spacing: -0.5px;
        }
        .company-sub {
            font-size: 13px;
            color: #6b7280;
            margin-top: 4px;
        }
        .invoice-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .badge-paid {
            background-color: #dcfce7;
            color: #15803d;
        }
        .badge-unpaid {
            background-color: #fee2e2;
            color: #b91c1c;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        .info-box h4 {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #9ca3af;
            margin: 0 0 6px 0;
        }
        .info-box p {
            margin: 0;
            font-size: 14px;
            font-weight: 600;
            color: #374151;
        }
        .table-custom {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .table-custom th {
            background: #f9fafb;
            text-align: left;
            padding: 12px 16px;
            font-size: 12px;
            text-transform: uppercase;
            color: #6b7280;
            border-bottom: 1px solid #e5e7eb;
        }
        .table-custom td {
            padding: 16px;
            font-size: 14px;
            border-bottom: 1px solid #e5e7eb;
        }
        .total-section {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 40px;
        }
        .total-box {
            width: 250px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 14px;
        }
        .total-row.grand {
            font-size: 18px;
            font-weight: 800;
            color: #111827;
            border-top: 2px solid #e5e7eb;
            padding-top: 12px;
        }
        .footer {
            border-top: 1px dashed #d1d5db;
            padding-top: 20px;
            font-size: 12px;
            color: #9ca3af;
            text-align: center;
        }
        .print-button {
            display: block;
            margin: 0 auto 20px auto;
            background: #2563eb;
            color: #fff;
            border: none;
            padding: 10px 24px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        .print-button:hover {
            background: #1d4ed8;
        }
        @media print {
            body {
                background: none;
                padding: 0;
            }
            .invoice-card {
                box-shadow: none;
                border-radius: 0;
                max-width: 100%;
                padding: 20px;
            }
            .print-button {
                display: none;
            }
        }
    </style>
</head>
<body>

    <button class="print-button" onclick="window.print()">🖨️ Print Receipt / Save as PDF</button>

    <div class="invoice-card">
        <div class="header">
            <div>
                <div class="company-name">SIGNAL BROADBAND</div>
                <div class="company-sub">High Speed Optical Fiber Internet Service</div>
                <div class="company-sub">Support Hotline: +880 1700-000000</div>
            </div>
            <div style="text-align: right;">
                <span class="invoice-badge {{ $invoice->isPaid() ? 'badge-paid' : 'badge-unpaid' }}">
                    {{ strtoupper($invoice->status) }}
                </span>
                <div style="font-size: 14px; font-weight: 700; margin-top: 8px;">{{ $invoice->invoice_number }}</div>
                <div style="font-size: 12px; color: #6b7280;">Date: {{ $invoice->created_at->format('d M Y') }}</div>
            </div>
        </div>

        <div class="info-grid">
            <div class="info-box">
                <h4>Billed To (Customer):</h4>
                <p>{{ $invoice->subscriber->name }}</p>
                <div style="font-size: 13px; color: #6b7280; margin-top: 2px;">Phone: {{ $invoice->subscriber->phone }}</div>
                <div style="font-size: 13px; color: #6b7280;">User ID: <strong>{{ $invoice->subscriber->pppoe_username }}</strong></div>
                @if($invoice->subscriber->address)
                    <div style="font-size: 12px; color: #9ca3af; margin-top: 2px;">{{ $invoice->subscriber->address }}</div>
                @endif
            </div>
            <div class="info-box" style="text-align: right;">
                <h4>Subscription Details:</h4>
                <p>{{ $invoice->package->name }}</p>
                <div style="font-size: 13px; color: #6b7280; margin-top: 2px;">Speed: {{ $invoice->package->download_speed }} Download / {{ $invoice->package->upload_speed }} Upload</div>
                <div style="font-size: 13px; color: #6b7280;">Due Date: {{ $invoice->due_date->format('d M Y') }}</div>
                @if($invoice->paid_at)
                    <div style="font-size: 13px; color: #15803d; font-weight: 600;">Paid on: {{ $invoice->paid_at->format('d M Y, h:i A') }}</div>
                @endif
            </div>
        </div>

        <table class="table-custom">
            <thead>
                <tr>
                    <th>Item Description</th>
                    <th>Billing Cycle</th>
                    <th style="text-align: right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>{{ $invoice->package->name }}</strong>
                        <div style="font-size: 12px; color: #6b7280; margin-top: 2px;">
                            Broadband Fiber Internet (MikroTik: {{ $invoice->package->mikrotik_profile }})
                        </div>
                    </td>
                    <td>{{ $invoice->package->validity_days }} Days</td>
                    <td style="text-align: right; font-weight: 600;">৳{{ number_format($invoice->amount, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="total-section">
            <div class="total-box">
                <div class="total-row">
                    <span>Subtotal:</span>
                    <span>৳{{ number_format($invoice->amount, 2) }}</span>
                </div>
                <div class="total-row">
                    <span>Discount / Tax:</span>
                    <span>৳0.00</span>
                </div>
                <div class="total-row grand">
                    <span>Total Amount:</span>
                    <span style="color: #2563eb;">৳{{ number_format($invoice->amount, 2) }}</span>
                </div>
            </div>
        </div>

        @if($invoice->payments->isNotEmpty())
            <div style="background: #f8fafc; border-radius: 8px; padding: 14px; margin-bottom: 25px;">
                <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: #64748b; margin-bottom: 6px;">Payment Information</div>
                @foreach($invoice->payments as $payment)
                    <div style="font-size: 13px; color: #334155;">
                        Paid <strong>৳{{ number_format($payment->amount, 2) }}</strong> via <strong>{{ strtoupper($payment->payment_method) }}</strong>
                        @if($payment->transaction_id)
                            (Trx: <code>{{ $payment->transaction_id }}</code>)
                        @endif
                        on {{ $payment->payment_date->format('d M Y, h:i A') }}
                    </div>
                @endforeach
            </div>
        @endif

        <div class="footer">
            <p>Thank you for choosing Signal Broadband! For queries, billing, or technical complaints, call our 24/7 helpline.</p>
            <p style="margin-top: 4px; font-size: 11px;">This is a computer-generated receipt and does not require a physical seal.</p>
        </div>
    </div>

</body>
</html>
