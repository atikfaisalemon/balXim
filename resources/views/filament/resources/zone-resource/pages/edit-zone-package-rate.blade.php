<x-filament-panels::page class="zone-rate-page">
    <style>
        .fi-main:has(> .zone-rate-page) {
            padding: 0 15px 40px 23px !important;
            background: #fff !important;
        }
        .zone-rate-page > section {
            padding-block: 0;
        }
        .zone-rate-editor {
            padding-top: 91px;
            color: #212529;
            text-align: center;
            font: 16px/24px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }
        .zone-rate-instructions {
            margin: 0 0 20px;
            font-size: 19.2px;
            line-height: 28px;
        }
        .zone-rate-fieldset {
            margin: 0;
            padding: 0;
            border: 0;
            min-width: 0;
        }
        .zone-rate-title {
            width: 100%;
            margin: 0 0 8px;
            font-size: 24px;
            font-weight: 700;
            line-height: 36px;
        }
        .zone-rate-table {
            margin-inline: auto;
            border: 1px solid #dee2e6;
            border-collapse: collapse;
            text-align: start;
            white-space: nowrap;
        }
        .zone-rate-table thead {
            background: #b8daea;
        }
        .zone-rate-table tbody {
            background: #f7f7f7;
        }
        .zone-rate-table :is(th, td) {
            padding: 2px;
            border: 1px solid #a9e2f3;
        }
        .zone-rate-page .zone-rate-table thead th {
            padding: 2px !important;
            border-color: #a9e2f3 !important;
            background: transparent !important;
            color: inherit !important;
            font-size: 16px !important;
            letter-spacing: normal !important;
            text-transform: none !important;
        }
        .zone-rate-input, .zone-rate-save {
            height: 30px;
            border: 1px solid #858585;
            border-radius: 2px;
            color: #212529;
            font: inherit;
        }
        .zone-rate-input {
            width: 49px;
            padding: 1px 2px;
            background: #fff;
        }
        .zone-rate-save {
            min-width: 59px;
            padding-inline: 7px;
            background: #efefef;
        }
        .zone-rate-save:disabled {
            opacity: .65;
        }
        .dark .fi-main:has(> .zone-rate-page) {
            background: #18181b !important;
        }
        .dark .zone-rate-editor,
        .dark .zone-rate-input,
        .dark .zone-rate-save {
            color: #fafafa;
        }
        .dark .zone-rate-table thead {
            background: #264653;
        }
        .dark .zone-rate-table tbody,
        .dark .zone-rate-input,
        .dark .zone-rate-save {
            background: #27272a;
        }
        .dark .zone-rate-page .zone-rate-table :is(th, td) {
            border-color: #3f5964 !important;
        }
        @media (max-width: 639px) {
            .fi-main:has(> .zone-rate-page) {
                padding-inline: 12px !important;
            }
            .zone-rate-editor {
                padding-top: 40px;
            }
            .zone-rate-instructions {
                font-size: 17px;
                line-height: 25px;
            }
        }
    </style>

    <div class="zone-rate-editor">
        <p class="zone-rate-instructions" lang="bn">
            <strong>জোন/রিসেলার রেট:</strong> কোম্পানির সাথে জোন/রিসেলারের রেট ।<br>
            যখন কোনো রিসেলার একটি কাস্টমার রিচার্জ/ক্রিয়েট করবে রিসেলার ব্যালান্স থেকে এই পরিমান টাকা কেটে নিবে ।
        </p>

        <form wire:submit="savePackageRate" x-data="{
            amount() {
                const value = String($wire.rateForm.custom_price ?? '').trim();
                return value === '' ? NaN : Number(value);
            },
            base() {
                const vat = Number($wire.rateForm.vat_percent || 0);
                return Math.round(this.amount() / (1 + vat / 100) * 100) / 100;
            },
            display(amount) {
                return Number.isFinite(amount) ? amount.toFixed(2) : '';
            },
        }">
            <fieldset class="zone-rate-fieldset">
                <legend class="zone-rate-title">Zone Rate</legend>
                <div class="overflow-x-auto">
                    <table class="zone-rate-table">
                        <thead>
                            <tr>
                                <th scope="col">Package</th>
                                <th scope="col"><label for="zone-rate-total">Total Monthly Bill</label></th>
                                <th scope="col"><label for="zone-rate-vat">VAT (%)</label></th>
                                <th scope="col"><label for="zone-rate-vat-amount">VAT Amount</label></th>
                                <th scope="col"><label for="zone-rate-base">Base Amount</label></th>
                                <th scope="col"><label for="zone-rate-otc">OTC</label></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <th scope="row">{{ $package->name }}</th>
                                <td><input id="zone-rate-total" class="zone-rate-input" type="text" inputmode="decimal" wire:model="rateForm.custom_price" required></td>
                                <td><input id="zone-rate-vat" class="zone-rate-input" type="text" inputmode="decimal" wire:model="rateForm.vat_percent"></td>
                                <td><input id="zone-rate-vat-amount" class="zone-rate-input" type="text" :value="display(amount() - base())" readonly></td>
                                <td><input id="zone-rate-base" class="zone-rate-input" type="text" :value="display(base())" readonly></td>
                                <td><input id="zone-rate-otc" class="zone-rate-input" type="text" inputmode="decimal" wire:model="rateForm.one_time_charge" required></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <button type="submit" class="zone-rate-save" wire:loading.attr="disabled" wire:target="savePackageRate">Save</button>
            </fieldset>

            @if ($errors->has('rateForm.*'))
                <ul class="mt-2 text-sm text-red-700 dark:text-red-400" role="alert">
                    @foreach ($errors->get('rateForm.*') as $messages)
                        @foreach ($messages as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    @endforeach
                </ul>
            @endif
        </form>
    </div>
</x-filament-panels::page>
