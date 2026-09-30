@php
    $package = $subscriber->package;
    $packagePrice = (float) ($package?->price ?? 500);
    $monthlyBill = $packagePrice;
    $baseDate = ($subscriber->expiry_date && $subscriber->expiry_date->isFuture()) ? $subscriber->expiry_date : now();
    $oldExpiryFormatted = $subscriber->expiry_date ? $subscriber->expiry_date->format('d/m/Y') : now()->format('d/m/Y');
    $initialNewExpiryFormatted = $baseDate->copy()->addMonth()->format('d/m/Y');
    $targetDay = $subscriber->billing_cycle_day ?: (int) $baseDate->format('j');

    $collectors = \App\Models\User::where('status', 'active')
        ->orWhereNull('status')
        ->orderBy('name')
        ->get();
    $currentUserId = auth()->id();
@endphp

<div
    x-data="{
        months: 1,
        monthlyBill: {{ $monthlyBill }},
        targetDay: {{ $targetDay }},
        baseYear: {{ (int) $baseDate->format('Y') }},
        baseMonth: {{ (int) $baseDate->format('n') }},
        newExpiry: '{{ $initialNewExpiryFormatted }}',
        grandTotal: '{{ number_format($monthlyBill, 2, '.', '') }}',
        paymentMethod: 'cash',
        rcvAmount: '',
        discount: '',
        copyGrandTotal: false,
        collectorId: '{{ $currentUserId }}',
        receiptNo: '',
        remarks: '',
        errorMessage: '',

        recalc() {
            let m = parseInt(this.months) || 1;
            let total = m * this.monthlyBill;
            this.grandTotal = total.toFixed(2);

            // Month calculation matching maXim calcTotal logic
            let targetMonthIndex = (this.baseMonth - 1) + m;
            let d = new Date(this.baseYear, targetMonthIndex, 1);
            let maxDaysInMonth = new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate();
            d.setDate(Math.min(this.targetDay, maxDaysInMonth));
            let day = String(d.getDate()).padStart(2, '0');
            let month = String(d.getMonth() + 1).padStart(2, '0');
            let year = d.getFullYear();
            this.newExpiry = `${day}/${month}/${year}`;

            this.applyDiscount();
        },

        applyDiscount() {
            let total = parseFloat(this.grandTotal) || 0;
            let disc = parseFloat(this.discount) || 0;
            let maxAllowedDisc = total / 2;

            if (disc > maxAllowedDisc) {
                this.errorMessage = `50% discount is allowed. Maximum allowed: ৳${maxAllowedDisc.toFixed(2)}`;
            } else {
                this.errorMessage = '';
            }

            if (this.copyGrandTotal) {
                this.rcvAmount = Math.max(0, total - disc).toFixed(2);
            }
        },

        toggleCopy() {
            if (this.copyGrandTotal) {
                let total = parseFloat(this.grandTotal) || 0;
                let disc = parseFloat(this.discount) || 0;
                this.rcvAmount = Math.max(0, total - disc).toFixed(2);
            } else {
                this.rcvAmount = '';
            }
        },

        submitRecharge() {
            let m = parseInt(this.months) || 1;
            let gTot = parseFloat(this.grandTotal) || 0;
            let disc = parseFloat(this.discount) || 0;

            if (this.paymentMethod !== 'credit') {
                if (disc > (gTot / 2)) {
                    alert(`50% discount is allowed. ${disc} > ${(gTot / 2).toFixed(2)}`);
                    return;
                }
                if (this.rcvAmount === '' || isNaN(parseFloat(this.rcvAmount)) || parseFloat(this.rcvAmount) < 0) {
                    alert('Please enter a valid received amount!');
                    return;
                }
                if (!this.collectorId) {
                    alert('Please select Received By collector!');
                    return;
                }
            }

            let rcv = this.paymentMethod === 'credit' ? 0 : (parseFloat(this.rcvAmount) || 0);

            $wire.executeRecharge(
                {{ $subscriber->id }},
                m,
                gTot,
                this.paymentMethod,
                rcv,
                disc,
                this.collectorId ? parseInt(this.collectorId) : null,
                this.receiptNo,
                this.remarks
            );
        }
    }"
    style="font-family: Arial, Helvetica, sans-serif; font-size: 13px; color: #000; margin: -1rem; background: #fff;"
>
    <table style="width: 100%; border-collapse: collapse; border: 1px solid #ccc;">
        <tbody>
            {{-- Header 1: Recharge Connection (Yellow) --}}
            <tr>
                <td colspan="2" style="background-color: #FFFF66; text-align: center; font-weight: bold; font-size: 15px; padding: 7px; border: 1px solid #d4d400; letter-spacing: 0.3px; color: #000;">
                    Recharge Connection
                </td>
            </tr>

            {{-- Row: Cust ID --}}
            <tr>
                <td style="width: 38%; padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #111;">Cust ID</td>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #000;">
                    {{ $subscriber->customer_id ?? $subscriber->id }}
                </td>
            </tr>

            {{-- Row: Cust Name --}}
            <tr>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #111;">Cust Name</td>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #000;">
                    {{ $subscriber->name }}
                </td>
            </tr>

            {{-- Row: Username --}}
            <tr>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #111;">Username</td>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #000;">
                    {{ $subscriber->pppoe_username }}
                </td>
            </tr>

            {{-- Row: Package --}}
            <tr>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #111;">Package</td>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #000;">
                    {{ $subscriber->package?->name ?? '20 Mbps' }}
                </td>
            </tr>

            {{-- Row: Billing Cycle --}}
            <tr>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #111;">Billing Cycle</td>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; color: #111;">
                    Day of {{ $targetDay }}
                </td>
            </tr>

            {{-- Row: OLD Expiry_Date (Strikethrough) --}}
            <tr>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #111;">OLD Expiry_Date</td>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; color: #111;">
                    <del>{{ $oldExpiryFormatted }}</del>
                </td>
            </tr>

            {{-- Row: New Expiry_Date (Yellow Background) --}}
            <tr style="background-color: #FFFF66;">
                <td style="padding: 6px 12px; border: 1px solid #d4d400; font-weight: bold; color: #000; background-color: #FFFF66;">New Expiry_Date</td>
                <td style="padding: 6px 12px; border: 1px solid #d4d400; font-weight: bold; color: #000; background-color: #FFFF66;">
                    <span x-text="newExpiry">{{ $initialNewExpiryFormatted }}</span>
                </td>
            </tr>

            {{-- Row: IP --}}
            <tr>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; color: #111;">IP</td>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; color: #111;">
                    {{ $subscriber->static_ip }}
                </td>
            </tr>

            {{-- Row: Balance --}}
            <tr>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #111;">Balance</td>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #000;">
                    <span id="blnce">{{ number_format((float) $subscriber->balance, 1) }}</span>
                </td>
            </tr>

            {{-- Header 2: User Rate Details (Lavender) --}}
            <tr style="background-color: #CCCCFF;">
                <td style="background-color: #CCCCFF; border: 1px solid #b39ddb; padding: 6px 12px;"></td>
                <td style="background-color: #CCCCFF; text-align: left; font-weight: bold; font-size: 14px; padding: 6px 12px; border: 1px solid #b39ddb; color: #111;">
                    User Rate Details
                </td>
            </tr>

            {{-- Row: Package Price --}}
            <tr>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; color: #111;">Package Price</td>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; color: #111;">
                    {{ number_format($packagePrice, 0) }}
                </td>
            </tr>

            {{-- Row: Bill for 1 Month --}}
            <tr>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; color: #111;">Bill for 1 Month</td>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; color: #111;">
                    {{ number_format($monthlyBill, 0) }}
                </td>
            </tr>

            {{-- Row: Total for 1 Month --}}
            <tr style="background-color: #CCCCFF;">
                <td style="padding: 6px 12px; border: 1px solid #b39ddb; color: #111; font-weight: bold;">Total for 1 Month</td>
                <td style="padding: 6px 12px; border: 1px solid #b39ddb; color: #111; font-weight: bold;">
                    {{ number_format($monthlyBill, 0) }}
                </td>
            </tr>

            {{-- Row: No of Months (Dropdown 1-12) --}}
            <tr>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #000;">No of Months</td>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; text-align: right;">
                    <select
                        x-model="months"
                        @change="recalc()"
                        style="background-color: #FFFF66; border: 1px solid #777; padding: 3px 8px; font-size: 13px; font-weight: bold; border-radius: 2px; cursor: pointer; width: 75px; text-align: center;"
                    >
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}">{{ $m }}</option>
                        @endfor
                    </select>
                </td>
            </tr>

            {{-- Row: Grand Total (Soft Blue Background) --}}
            <tr style="background-color: #99CCFF;">
                <td style="padding: 6px 12px; border: 1px solid #7bb3e8; font-weight: bold; color: #000;">Grand Total</td>
                <td style="padding: 0; border: 1px solid #7bb3e8;">
                    <input
                        type="text"
                        readonly
                        x-model="grandTotal"
                        style="width: 100%; box-sizing: border-box; background-color: #99CCFF; border: none; font-size: 15px; font-weight: bold; padding: 6px 10px; color: #000; outline: none;"
                    />
                </td>
            </tr>

            {{-- Divider Row --}}
            <tr style="background-color: #CCCCFF;"><td colspan="2" style="height: 6px; padding: 0; border: 1px solid #b39ddb;"></td></tr>

            {{-- Row: Payment Method (Yellow Dropdown) --}}
            <tr>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #111;">Payment Method</td>
                <td style="padding: 4px 8px; border: 1px solid #e0e0e0;">
                    <select
                        x-model="paymentMethod"
                        @change="recalc()"
                        style="width: 100%; box-sizing: border-box; background-color: #FFFF66; border: 1px solid #777; padding: 4px 8px; font-size: 13px; font-weight: bold; color: #000; border-radius: 2px;"
                    >
                        <option value="cash">CASH</option>
                        <option value="credit">CREDIT/DUE</option>
                        <option value="bkash">bKash</option>
                        <option value="nagad">Nagad</option>
                        <option value="rocket">Rocket</option>
                        <option value="bank">Bank Transfer</option>
                        <option value="cheque">Cheque</option>
                    </select>
                </td>
            </tr>

            {{-- DYNAMIC CASH / PAYMENT FIELDS (HIDDEN WHEN CREDIT/DUE) --}}
            <template x-if="paymentMethod !== 'credit'">
                <tr>
                    <td style="padding: 6px 12px; border: 1px solid #e0e0e0; color: #111;">Amount Received from Client</td>
                    <td style="padding: 4px 8px; border: 1px solid #e0e0e0;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <input
                                type="text"
                                x-model="rcvAmount"
                                style="width: 110px; background-color: #FFFF66; border: 1px solid #777; padding: 4px 8px; font-size: 13px; font-weight: bold; text-align: right; color: #000; border-radius: 2px;"
                            />
                            <label style="display: inline-flex; align-items: center; gap: 4px; font-size: 12px; color: #333; cursor: pointer;">
                                <input type="checkbox" x-model="copyGrandTotal" @change="toggleCopy()" />
                                Copy Grand Total
                            </label>
                        </div>
                    </td>
                </tr>
            </template>

            <template x-if="paymentMethod !== 'credit'">
                <tr>
                    <td style="padding: 6px 12px; border: 1px solid #e0e0e0; color: red; font-weight: bold;">
                        Discount
                    </td>
                    <td style="padding: 4px 8px; border: 1px solid #e0e0e0;">
                        <input
                            type="number"
                            min="0"
                            max="100000"
                            x-model="discount"
                            @input="applyDiscount()"
                            placeholder="0.00"
                            style="width: 110px; background-color: #FFFF66; border: 1px solid #777; padding: 4px 8px; font-size: 13px; font-weight: bold; text-align: right; color: #000; border-radius: 2px;"
                        />
                        <template x-if="errorMessage">
                            <div style="color: #dc2626; font-size: 11px; font-weight: bold; margin-top: 2px;" x-text="errorMessage"></div>
                        </template>
                    </td>
                </tr>
            </template>

            <template x-if="paymentMethod !== 'credit'">
                <tr>
                    <td style="padding: 6px 12px; border: 1px solid #e0e0e0; color: #111;">Received By</td>
                    <td style="padding: 4px 8px; border: 1px solid #e0e0e0;">
                        <select
                            x-model="collectorId"
                            style="width: 100%; box-sizing: border-box; border: 1px solid #aaa; padding: 4px 8px; font-size: 13px; color: #000; border-radius: 2px; background: #fff;"
                        >
                            <option value="">-- Select Staff Collector --</option>
                            @foreach($collectors as $col)
                                @php
                                    $colAcc = \App\Models\CashBankAccount::where('user_id', $col->id)->first();
                                @endphp
                                <option value="{{ $col->id }}" data-f0="{{ $colAcc?->current_balance ?? -1 }}" data-f1="{{ $colAcc?->cash_limit ?? -1 }}">
                                    {{ $col->name }} ({{ $col->username ?: 'Staff' }})
                                </option>
                            @endforeach
                        </select>
                    </td>
                </tr>
            </template>

            <template x-if="paymentMethod !== 'credit'">
                <tr>
                    <td style="padding: 6px 12px; border: 1px solid #e0e0e0; color: #111;">Money Receit No:</td>
                    <td style="padding: 4px 8px; border: 1px solid #e0e0e0;">
                        <input
                            type="text"
                            x-model="receiptNo"
                            placeholder="e.g. MR-10928"
                            style="width: 100%; box-sizing: border-box; border: 1px solid #aaa; padding: 4px 8px; font-size: 13px; border-radius: 2px;"
                        />
                    </td>
                </tr>
            </template>

            {{-- Row: Remarks --}}
            <tr>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; color: #111;">Remarks:</td>
                <td style="padding: 4px 8px; border: 1px solid #e0e0e0;">
                    <input
                        type="text"
                        x-model="remarks"
                        placeholder="Optional payment remarks"
                        style="width: 100%; box-sizing: border-box; border: 1px solid #aaa; padding: 4px 8px; font-size: 13px; border-radius: 2px;"
                    />
                </td>
            </tr>

            {{-- Save Button Footer --}}
            <tr>
                <td colspan="2" style="background-color: #f2f2f2; text-align: center; padding: 10px; border: 1px solid #ccc;">
                    <button
                        type="button"
                        wire:loading.attr="disabled"
                        @click="submitRecharge()"
                        style="background: #e8e8e8; border: 1px solid #666; border-radius: 4px; padding: 6px 30px; font-weight: bold; font-size: 14px; cursor: pointer; color: #111; box-shadow: 0 1px 2px rgba(0,0,0,0.1);"
                        onmouseover="this.style.background='#d5d5d5'"
                        onmouseout="this.style.background='#e8e8e8'"
                    >
                        <span wire:loading.remove wire:target="executeRecharge">Save</span>
                        <span wire:loading wire:target="executeRecharge">Saving...</span>
                    </button>
                </td>
            </tr>
        </tbody>
    </table>
</div>
