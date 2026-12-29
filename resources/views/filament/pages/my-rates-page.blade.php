<x-filament-panels::page>
    <div style="background: #ffffff; border: 1px solid #dee2e6; border-radius: 4px; padding: 16px; font-size: 12px; color: #212529;">
        <div style="margin-bottom: 14px; border-bottom: 1px solid #dee2e6; padding-bottom: 10px;">
            <h2 style="margin: 0; font-size: 16px; font-weight: 700; color: #212529;">
                Own Rates &amp; Customer Rates — {{ $zone?->name ?? 'Zone' }}
            </h2>
            <div style="font-size: 12px; color: #6c757d; margin-top: 2px;">
                Wholesale rates billed by Main ISP (Own Rates) vs. retail rates charged to end customers (Customer Rates).
            </div>
        </div>

        {{-- Table 1: Own Rates (Wholesale) --}}
        <h3 style="font-size: 14px; font-weight: 700; margin: 0 0 8px; color: #138496;">Own Rates (Wholesale Cost)</h3>
        <div style="width: 100%; overflow-x: auto; border: 1px solid #dee2e6; border-radius: 3px; margin-bottom: 20px;">
            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12px;">
                <thead>
                    <tr style="background: #17a2b8; color: #ffffff;">
                        <th style="padding: 7px 10px; border: 1px solid #138496; width: 45px; text-align: center;">SL</th>
                        <th style="padding: 7px 10px; border: 1px solid #138496;">Package Name</th>
                        <th style="padding: 7px 10px; border: 1px solid #138496;">PPP Profile</th>
                        <th style="padding: 7px 10px; border: 1px solid #138496;">Speed (DL / UL)</th>
                        <th style="padding: 7px 10px; border: 1px solid #138496; text-align: right;">Own Rate (Base)</th>
                        <th style="padding: 7px 10px; border: 1px solid #138496; text-align: right;">Customer Rate</th>
                        <th style="padding: 7px 10px; border: 1px solid #138496; text-align: right;">Margin</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ownRates as $index => $row)
                        <tr style="border-bottom: 1px solid #dee2e6; background: {{ $index % 2 === 0 ? '#ffffff' : '#f8f9fa' }};">
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6; text-align: center;">{{ $index + 1 }}</td>
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6; font-weight: 700;">{{ $row['name'] }}</td>
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6; font-family: monospace;">{{ $row['profile'] }}</td>
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6;">{{ $row['speed'] }}</td>
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6; text-align: right; font-weight: 700; color: #0e6877;">৳{{ number_format($row['wholesale'], 2) }}</td>
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6; text-align: right; font-weight: 700; color: #155724;">৳{{ number_format($row['retail'], 2) }}</td>
                            <td style="padding: 6px 10px; border: 1px solid #dee2e6; text-align: right; font-weight: 600; color: #6c757d;">৳{{ number_format($row['margin'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="padding: 14px; text-align: center; color: #6c757d;">No package rates configured.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
