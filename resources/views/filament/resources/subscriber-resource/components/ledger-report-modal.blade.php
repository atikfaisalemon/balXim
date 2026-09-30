@php
    $invoices = $subscriber->invoices()->latest('id')->take(10)->get();
    $payments = $subscriber->payments()->latest('payment_date')->take(10)->get();

    $entries = collect();
    foreach ($invoices as $inv) {
        $entries->push([
            'date' => $inv->created_at,
            'type' => 'Invoice',
            'ref' => $inv->invoice_number,
            'description' => 'Monthly bill (' . ($inv->package?->name ?? 'Internet') . ')',
            'debit' => (float) $inv->amount,
            'credit' => 0.0,
        ]);
    }
    foreach ($payments as $pay) {
        $entries->push([
            'date' => $pay->payment_date ?? $pay->created_at,
            'type' => 'Payment',
            'ref' => $pay->receipt_number ?: ('RCP-' . $pay->id),
            'description' => 'Payment received via ' . strtoupper($pay->payment_method),
            'debit' => 0.0,
            'credit' => (float) $pay->amount,
        ]);
    }
    $sortedEntries = $entries->sortBy('date')->values();
@endphp

<div style="font-family: Arial, sans-serif; font-size: 13px; color: #222;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; border-bottom: 2px solid #007bff; padding-bottom: 8px;">
        <div>
            <h4 style="margin: 0; font-size: 16px; font-weight: bold; color: #007bff;">Customer Ledger Statement</h4>
            <div style="font-size: 12px; color: #666;">Customer: <strong>{{ $subscriber->name }}</strong> ({{ $subscriber->pppoe_username }})</div>
        </div>
        <div style="text-align: right;">
            <div>Current Balance: <strong style="font-size: 15px; color: {{ (float)$subscriber->balance < 0 ? '#dc3545' : '#28a745' }};">৳{{ number_format((float)$subscriber->balance, 2) }}</strong></div>
            <div style="font-size: 11px; color: #888;">As of {{ now()->format('d M Y, h:i A') }}</div>
        </div>
    </div>

    <table style="width: 100%; border-collapse: collapse; font-size: 12px; margin-bottom: 14px;">
        <thead>
            <tr style="background-color: #f2f4f7; border-bottom: 2px solid #ccc;">
                <th style="padding: 6px 8px; text-align: left; border: 1px solid #ddd;">Date</th>
                <th style="padding: 6px 8px; text-align: left; border: 1px solid #ddd;">Particulars / Description</th>
                <th style="padding: 6px 8px; text-align: left; border: 1px solid #ddd;">Ref #</th>
                <th style="padding: 6px 8px; text-align: right; border: 1px solid #ddd; width: 90px; color: #dc3545;">Debit (৳)</th>
                <th style="padding: 6px 8px; text-align: right; border: 1px solid #ddd; width: 90px; color: #28a745;">Credit (৳)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sortedEntries as $entry)
            <tr>
                <td style="padding: 6px 8px; border: 1px solid #ddd;">{{ $entry['date'] ? $entry['date']->format('d-M-Y') : 'N/A' }}</td>
                <td style="padding: 6px 8px; border: 1px solid #ddd;">{{ $entry['description'] }}</td>
                <td style="padding: 6px 8px; border: 1px solid #ddd;"><code>{{ $entry['ref'] }}</code></td>
                <td style="padding: 6px 8px; border: 1px solid #ddd; text-align: right; color: {{ $entry['debit'] > 0 ? '#dc3545' : '#888' }};">
                    {{ $entry['debit'] > 0 ? number_format($entry['debit'], 2) : '-' }}
                </td>
                <td style="padding: 6px 8px; border: 1px solid #ddd; text-align: right; color: {{ $entry['credit'] > 0 ? '#28a745' : '#888' }};">
                    {{ $entry['credit'] > 0 ? number_format($entry['credit'], 2) : '-' }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" style="padding: 12px; text-align: center; color: #888; border: 1px solid #ddd;">
                    No ledger transactions recorded yet.
                </td>
            </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background: #f9f9f9; font-weight: bold; border-top: 2px solid #bbb;">
                <td colspan="3" style="padding: 8px; text-align: right; border: 1px solid #ddd;">Total Invoiced / Collected:</td>
                <td style="padding: 8px; text-align: right; border: 1px solid #ddd; color: #dc3545;">৳{{ number_format($sortedEntries->sum('debit'), 2) }}</td>
                <td style="padding: 8px; text-align: right; border: 1px solid #ddd; color: #28a745;">৳{{ number_format($sortedEntries->sum('credit'), 2) }}</td>
            </tr>
        </tfoot>
    </table>
</div>
