<x-filament-panels::page>
    <div style="background: #ffffff; border: 1px solid #dee2e6; border-radius: 4px; padding: 18px; font-size: 13px; color: #212529; max-width: 920px; margin: 0 auto;">
        <div style="background: #17a2b8; color: #ffffff; padding: 10px 14px; border-radius: 3px; font-weight: 700; font-size: 14px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between;">
            <span>IMPORT USER INFORMATION WITH DUE</span>
            <button type="button" wire:click="downloadTemplate" style="background: #ffffff; color: #138496; border: none; border-radius: 3px; padding: 5px 12px; font-size: 12px; font-weight: 700; cursor: pointer;">
                <i class="fas fa-download" style="margin-right: 4px;"></i> Download Sample CSV
            </button>
        </div>

        <form wire:submit="importCustomers">
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 16px;">
                <tr>
                    <td style="width: 32%; padding: 8px 12px; text-align: right; font-weight: 700; background: #f8f9fa; border: 1px solid #dee2e6;">Owner / POP:</td>
                    <td style="padding: 8px 12px; border: 1px solid #dee2e6;">
                        <select wire:model="selectedPopId" style="width: 100%; padding: 6px 10px; border: 1px solid #ced4da; border-radius: 3px; font-size: 13px; background: #fff;">
                            <option value="">-- Default Main POP --</option>
                            @foreach ($pops as $pop)
                                <option value="{{ $pop->id }}">{{ $pop->name }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 8px 12px; text-align: right; font-weight: 700; background: #f8f9fa; border: 1px solid #dee2e6;">Reseller / SDT Zone (Optional):</td>
                    <td style="padding: 8px 12px; border: 1px solid #dee2e6;">
                        <select wire:model="selectedZoneId" style="width: 100%; padding: 6px 10px; border: 1px solid #ced4da; border-radius: 3px; font-size: 13px; background: #fff;">
                            <option value="">-- None (Main POP Customer) --</option>
                            @foreach ($zones as $zone)
                                <option value="{{ $zone->id }}">{{ $zone->name }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 8px 12px; text-align: right; font-weight: 700; background: #f8f9fa; border: 1px solid #dee2e6;">Default Package:</td>
                    <td style="padding: 8px 12px; border: 1px solid #dee2e6;">
                        <select wire:model="defaultPackageId" style="width: 100%; padding: 6px 10px; border: 1px solid #ced4da; border-radius: 3px; font-size: 13px; background: #fff;">
                            <option value="">-- Match by CSV Package Name --</option>
                            @foreach ($packages as $package)
                                <option value="{{ $package->id }}">{{ $package->name }} (৳{{ number_format((float) $package->price, 0) }})</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 8px 12px; text-align: right; font-weight: 700; background: #f8f9fa; border: 1px solid #dee2e6;">Default Billing Cycle:</td>
                    <td style="padding: 8px 12px; border: 1px solid #dee2e6;">
                        <select wire:model="defaultBillingCycleId" style="width: 100%; padding: 6px 10px; border: 1px solid #ced4da; border-radius: 3px; font-size: 13px; background: #fff;">
                            <option value="">-- Default Billing Cycle --</option>
                            @foreach ($billingCycles as $cycle)
                                <option value="{{ $cycle->id }}">{{ $cycle->name }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 8px 12px; text-align: right; font-weight: 700; background: #f8f9fa; border: 1px solid #dee2e6;">* Select CSV File:</td>
                    <td style="padding: 8px 12px; border: 1px solid #dee2e6;">
                        <input type="file" wire:model="csvFile" accept=".csv,.txt" required style="font-size: 13px;">
                        <div style="font-size: 11px; color: #6c757d; margin-top: 4px;">
                            Required columns: <code>name</code>, <code>pppoe_username</code>. Optional: <code>customer_id</code>, <code>pppoe_password</code>, <code>phone</code>, <code>package</code>, <code>due_amount</code>, <code>address</code>, <code>nid_number</code>.
                        </div>
                        @error('csvFile')
                            <div style="color: #dc3545; font-size: 12px; margin-top: 4px;">{{ $message }}</div>
                        @enderror
                    </td>
                </tr>
            </table>

            <div style="text-align: center;">
                <button type="submit" wire:loading.attr="disabled" style="background: #17a2b8; color: #ffffff; border: none; border-radius: 4px; padding: 8px 24px; font-size: 13px; font-weight: 700; cursor: pointer;">
                    <span wire:loading.remove wire:target="importCustomers"><i class="fas fa-upload" style="margin-right: 6px;"></i> Upload &amp; Import Customers</span>
                    <span wire:loading wire:target="importCustomers">Importing...</span>
                </button>
            </div>
        </form>

        @if ($importSummary !== null)
            <div style="margin-top: 18px; padding: 12px 14px; border-radius: 4px; border: 1px solid #c3e6cb; background: #d4edda; color: #155724;">
                <strong>Import Result:</strong>
                Imported <strong>{{ $importSummary['imported'] }}</strong> customer(s), Skipped <strong>{{ $importSummary['skipped'] }}</strong> row(s).
                @if (! empty($importSummary['errors']))
                    <ul style="margin: 8px 0 0 18px; font-size: 12px; color: #721c24;">
                        @foreach ($importSummary['errors'] as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif
    </div>
</x-filament-panels::page>
