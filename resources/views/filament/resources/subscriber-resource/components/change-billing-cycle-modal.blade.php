@php
    $currentDay = (int) ($subscriber->billing_cycle_day ?? 1);
    $allowedOptions = \App\Filament\Resources\SubscriberResource::billingCycleDayOptions();
    unset($allowedOptions[$currentDay]);

    $previews = [];
    foreach (array_keys($allowedOptions) as $day) {
        $p = $subscriber->previewBillingCycleChange((int) $day);
        $isCredit = $p['is_credit'];
        $previews[(string) $day] = [
            'day' => (int) $day,
            'is_credit' => $isCredit,
            'bill_for' => $isCredit ? abs($p['extra_days']).' days (Credit)' : $p['extra_days'].' days',
            'charge_amt' => (int) round($p['charge_amount']),
            'credit_amt' => abs((int) round($p['charge_amount'])),
            'old_expiry' => $p['old_expiry']->format('d/m/Y'),
            'new_expiry' => $p['new_expiry']->format('d/m/Y'),
            'rate' => number_format((float) $p['rate'], 1, '.', ''),
            'zone_rate' => $p['zone_rate'] !== null ? number_format((float) $p['zone_rate'], 1, '.', '') : '',
            'zone_charge' => $p['zone_charge'] !== null ? (string) ((int) round($p['zone_charge'])) : '',
        ];
    }

    $user = auth()->user();
    $isolatedAccounts = $user
        ? \App\Models\CashBankAccount::active()->availableTo($user, 'can_deposit')->orderByDesc('is_default')->orderBy('name')->get(['id', 'name'])
        : collect();
    $defaultAccountId = $isolatedAccounts->first()?->id ? (string) $isolatedAccounts->first()->id : '';
@endphp

<div x-data="{
        step: 1,
        newDay: '',
        payType: 'cash',
        accountId: @js($defaultAccountId),
        remarks: '',
        submitting: false,
        previews: @js($previews),
        get current() {
            return this.newDay && this.previews[this.newDay] ? this.previews[this.newDay] : null;
        }
    }"
    class="maxim-bc-modal">

    <style>
        .maxim-bc-modal {
            margin: -1.5rem;
            border-radius: 0.75rem;
            overflow: hidden;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #212529;
            background-color: #ffffff;
        }

        .maxim-bc-header-blue {
            background-color: #007bff;
            color: #ffffff;
            padding: 14px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 16px;
            font-weight: 600;
            letter-spacing: 0.01em;
        }

        .maxim-bc-close {
            background: transparent;
            border: none;
            color: inherit;
            font-size: 22px;
            line-height: 1;
            padding: 2px 6px;
            cursor: pointer;
            opacity: 0.8;
            border-radius: 4px;
            transition: opacity 0.15s ease, background-color 0.15s ease;
        }

        .maxim-bc-close:hover {
            opacity: 1;
            background-color: rgba(0, 0, 0, 0.1);
        }

        .maxim-bc-step1-body {
            padding: 28px 32px 30px;
            background-color: #ffffff;
        }

        .maxim-bc-step1-inner {
            max-width: 480px;
            margin: 0 auto;
        }

        .maxim-bc-form-grid {
            display: grid;
            grid-template-columns: 160px minmax(0, 1fr);
            align-items: center;
            gap: 16px 18px;
            margin-bottom: 24px;
        }

        .maxim-bc-label {
            text-align: right;
            font-size: 13.5px;
            font-weight: 600;
            color: #343a40;
            margin: 0;
            white-space: nowrap;
        }

        .maxim-bc-static-val {
            font-size: 14px;
            font-weight: 700;
            color: #212529;
            padding: 6px 2px;
        }

        .maxim-bc-control {
            width: 100%;
            height: 38px;
            padding: 6px 12px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 13.5px;
            line-height: 1.4;
            color: #212529;
            background-color: #ffffff;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .maxim-bc-control:focus {
            outline: none;
            border-color: #80bdff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.18);
        }

        .maxim-bc-control[readonly] {
            background-color: #e9ecef;
            font-weight: 700;
            color: #212529;
        }

        .maxim-bc-btn-next {
            width: 100%;
            height: 40px;
            background-color: #007bff;
            border: 1px solid #007bff;
            color: #ffffff;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s ease, opacity 0.15s ease;
        }

        .maxim-bc-btn-next:hover:not(:disabled) {
            background-color: #0069d9;
            border-color: #0062cc;
        }

        .maxim-bc-btn-next:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }

        .maxim-bc-step2-wrap {
            background-color: #f4f6f9;
            padding: 20px 26px 26px;
        }

        .maxim-bc-step2-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1px solid #dee2e6;
        }

        .maxim-bc-step2-title {
            margin: 0;
            font-size: 17px;
            font-weight: 700;
            color: #212529;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .maxim-bc-table-wrap {
            width: 100%;
            overflow-x: auto;
            background-color: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
            margin-bottom: 20px;
        }

        .maxim-bc-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
            font-variant-numeric: tabular-nums;
            text-align: left;
        }

        .maxim-bc-table thead th {
            background-color: #17a2b8;
            color: #ffffff;
            font-weight: 600;
            padding: 9px 10px;
            border: 1px solid #138496;
            white-space: nowrap;
        }

        .maxim-bc-table tbody td {
            padding: 9px 10px;
            border: 1px solid #dee2e6;
            white-space: nowrap;
            color: #212529;
            background-color: #ffffff;
        }

        .maxim-bc-table tfoot td {
            padding: 9px 10px;
            border: 1px solid #dee2e6;
            background-color: #f1f5f9;
            font-weight: 700;
            color: #212529;
            white-space: nowrap;
        }

        .maxim-bc-pay-card {
            border: 1px solid #28a745;
            border-radius: 5px;
            overflow: hidden;
            background-color: #ffffff;
            max-width: 580px;
            margin: 0 auto;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }

        .maxim-bc-pay-header {
            background-color: #28a745;
            color: #ffffff;
            padding: 11px 18px;
            font-size: 14.5px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .maxim-bc-pay-body {
            padding: 20px 24px 18px;
            display: grid;
            grid-template-columns: 195px minmax(0, 1fr);
            align-items: center;
            gap: 13px 16px;
        }

        .maxim-bc-pay-footer {
            padding: 14px 24px;
            background-color: #f8f9fa;
            border-top: 1px solid #e9ecef;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .maxim-bc-btn-back {
            height: 36px;
            padding: 0 16px;
            background-color: #6c757d;
            border: 1px solid #6c757d;
            color: #ffffff;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .maxim-bc-btn-back:hover {
            background-color: #5a6268;
        }

        .maxim-bc-btn-save {
            height: 36px;
            padding: 0 28px;
            background-color: #28a745;
            border: 1px solid #28a745;
            color: #ffffff;
            border-radius: 4px;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
        }

        .maxim-bc-btn-save:hover:not(:disabled) {
            background-color: #218838;
        }

        .maxim-bc-btn-save:disabled {
            opacity: 0.65;
            cursor: wait;
        }

        @media (max-width: 640px) {
            .maxim-bc-form-grid,
            .maxim-bc-pay-body {
                grid-template-columns: minmax(0, 1fr);
                gap: 6px;
            }

            .maxim-bc-label {
                text-align: left;
                margin-top: 6px;
            }

            .maxim-bc-step1-body,
            .maxim-bc-step2-wrap {
                padding: 16px;
            }
        }
    </style>

    {{-- STEP 1: Change Billing Cycle (maXim Blue Card) --}}
    <div x-show="step === 1">
        <div class="maxim-bc-header-blue">
            <span style="display: inline-flex; align-items: center; gap: 9px;">
                <i class="far fa-calendar-alt" aria-hidden="true"></i>
                Change Billing Cycle
            </span>
            <button type="button" x-on:click="close()" aria-label="Close" class="maxim-bc-close">&times;</button>
        </div>

        <div class="maxim-bc-step1-body">
            <div class="maxim-bc-step1-inner">
                <div class="maxim-bc-form-grid">
                    <label class="maxim-bc-label">Current Bill Cycle</label>
                    <div class="maxim-bc-static-val">Day of {{ $currentDay }}</div>

                    <label for="maxim_new_bill_cycle" class="maxim-bc-label">
                        <span style="color: #dc3545;">*</span> New Bill Cycle
                    </label>
                    <div>
                        <select id="maxim_new_bill_cycle" x-model="newDay" class="maxim-bc-control">
                            <option value="">-- Select --</option>
                            @foreach ($allowedOptions as $day => $label)
                                <option value="{{ $day }}">{{ $day }}</option>
                            @endforeach
                        </select>
                        @if (empty($allowedOptions))
                            <div style="margin-top: 6px; font-size: 12px; color: #dc3545;">
                                No other allowed billing cycle dates available.
                            </div>
                        @endif
                    </div>
                </div>

                <button type="button"
                        x-bind:disabled="!newDay"
                        x-on:click="if (newDay) { step = 2; }"
                        class="maxim-bc-btn-next">
                    Next &gt;
                </button>
            </div>
        </div>
    </div>

    {{-- STEP 2: Bill Cycle Change Confirmation + Payment & Save (maXim Pixel-to-Pixel) --}}
    <div x-show="step === 2" x-cloak class="maxim-bc-step2-wrap">
        <div class="maxim-bc-step2-top">
            <h3 class="maxim-bc-step2-title">
                <i class="far fa-calendar-check" style="color: #17a2b8;" aria-hidden="true"></i>
                Bill Cycle Change Confirmation
            </h3>
            <button type="button" x-on:click="close()" aria-label="Close" class="maxim-bc-close" style="color: #495057;">&times;</button>
        </div>

        {{-- 10-Column Confirmation Table --}}
        <div class="maxim-bc-table-wrap">
            <table class="maxim-bc-table">
                <thead>
                    <tr>
                        <th>Cust ID</th>
                        <th>Username</th>
                        <th>Package</th>
                        <th style="text-align: right;">Rate</th>
                        <th style="text-align: center;">Bill For</th>
                        <th style="text-align: right;">Charge Amt</th>
                        <th style="text-align: center;">Old Expiry Date</th>
                        <th style="text-align: center;">New Expiry Date</th>
                        <th style="text-align: right;">Z.Rate</th>
                        <th style="text-align: right;">ZONE Chrg</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="font-family: monospace;">{{ $subscriber->customer_id }}</td>
                        <td style="font-weight: 700;">{{ $subscriber->pppoe_username }}</td>
                        <td>{{ $subscriber->package?->name ?? '-' }}</td>
                        <td style="text-align: right;" x-text="current?.rate"></td>
                        <td style="text-align: center; font-weight: 600;" x-text="current?.bill_for"></td>
                        <td style="text-align: right; font-weight: 700;"
                            x-bind:style="current?.is_credit ? 'text-align: right; font-weight: 700; color: #28a745;' : 'text-align: right; font-weight: 700; color: #dc3545;'"
                            x-text="current?.is_credit ? ('+' + current.credit_amt + ' (Credit)') : current?.charge_amt"></td>
                        <td style="text-align: center;" x-text="current?.old_expiry"></td>
                        <td style="text-align: center; font-weight: 700; color: #28a745;" x-text="current?.new_expiry"></td>
                        <td style="text-align: right;" x-text="current?.zone_rate"></td>
                        <td style="text-align: right; font-weight: 700; color: #0e6877;" x-text="current?.zone_charge"></td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5" style="text-align: right;">Total:</td>
                        <td style="text-align: right;" x-text="current?.charge_amt"></td>
                        <td colspan="3"></td>
                        <td style="text-align: right;" x-text="current?.zone_charge"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Green Payment & Save Card --}}
        <div class="maxim-bc-pay-card">
            <div class="maxim-bc-pay-header">
                <i class="fas fa-money-bill-wave" aria-hidden="true"></i>
                Payment &amp; Save
            </div>

            <div class="maxim-bc-pay-body">
                <template x-if="current?.is_credit">
                    <div style="grid-column: 1 / -1; background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 10px 14px; border-radius: 4px; font-size: 13px; font-weight: 600;">
                        ৳<span x-text="current?.credit_amt"></span> will be added (+) to customer's balance.
                    </div>
                </template>

                <template x-if="!current?.is_credit">
                    <label for="bc_pay_type" class="maxim-bc-label">Payment Method</label>
                </template>
                <template x-if="!current?.is_credit">
                    <select id="bc_pay_type" x-model="payType" class="maxim-bc-control">
                        <option value="cash">CASH</option>
                        <option value="credit">CREDIT/DUE</option>
                    </select>
                </template>

                <template x-if="!current?.is_credit && payType === 'cash'">
                    <label for="bc_rcv_amount" class="maxim-bc-label">Amount Received from Client</label>
                </template>
                <template x-if="!current?.is_credit && payType === 'cash'">
                    <input id="bc_rcv_amount" type="text" readonly x-bind:value="current?.charge_amt ?? 0" class="maxim-bc-control">
                </template>

                <template x-if="!current?.is_credit && payType === 'cash'">
                    <label for="bc_rcv_by" class="maxim-bc-label">Received By</label>
                </template>
                <template x-if="!current?.is_credit && payType === 'cash'">
                    <select id="bc_rcv_by" x-model="accountId" class="maxim-bc-control">
                        @foreach ($isolatedAccounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                        @endforeach
                    </select>
                </template>

                <label for="bc_remarks" class="maxim-bc-label">Remarks</label>
                <input id="bc_remarks" type="text" x-model="remarks" placeholder="Optional remarks..." class="maxim-bc-control">
            </div>

            <div class="maxim-bc-pay-footer">
                <button type="button" x-on:click="step = 1" class="maxim-bc-btn-back">
                    &larr; Back
                </button>
                <button type="button"
                        x-bind:disabled="submitting"
                        x-on:click="
                            submitting = true;
                            $wire.executeChangeBillingCycle(
                                parseInt(newDay, 10),
                                payType,
                                payType === 'cash' && accountId ? parseInt(accountId, 10) : null,
                                remarks
                            ).then(() => { submitting = false; close(); });
                        "
                        class="maxim-bc-btn-save">
                    <span x-show="!submitting">Save</span>
                    <span x-show="submitting">Saving...</span>
                </button>
            </div>
        </div>
    </div>
</div>
