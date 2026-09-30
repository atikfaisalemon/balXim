@php
    $currentBalance = (float) $subscriber->balance;
    $collectors = \App\Models\User::where('status', 'active')
        ->orWhereNull('status')
        ->orderBy('name')
        ->get();
    $currentUserId = auth()->id();
@endphp

<div
    x-data="{
        paymentType: 'cash',
        cbalance: {{ $currentBalance }},
        rcvAmount: '',
        discount: '',
        collectorId: '{{ $currentUserId }}',
        receiptNo: '',
        remarks: '',
        showReceipt: true,

        get newBalance() {
            let amt = parseFloat(this.rcvAmount) || 0;
            let disc = parseFloat(this.discount) || 0;
            if (this.paymentType === 'discount') {
                return (this.cbalance + amt).toFixed(2);
            } else if (this.paymentType === 'other') {
                return this.cbalance.toFixed(2);
            } else {
                return (this.cbalance + amt + disc).toFixed(2);
            }
        },

        onTypeChange() {
            if (this.paymentType === 'discount' || this.paymentType === 'Adjustment') {
                this.showReceipt = false;
            } else {
                this.showReceipt = Boolean(this.collectorId);
            }
        },

        onCollectorChange() {
            this.showReceipt = Boolean(this.collectorId);
        },

        submitPayment() {
            let amt = parseFloat(this.rcvAmount) || 0;
            let disc = parseFloat(this.discount) || 0;

            if (this.paymentType !== 'Adjustment' && this.paymentType !== 'deposit' && amt < 0) {
                alert('Amount must be positive');
                return;
            }

            if (this.paymentType === 'cash' && (this.rcvAmount === '' || isNaN(amt))) {
                alert('Enter Received Amount Correctly !!');
                return;
            }

            if (this.paymentType === 'cash' && !this.collectorId) {
                alert('Enter Received BY !!');
                return;
            }

            $wire.executeReceivePayment(
                {{ $subscriber->id }},
                amt,
                this.paymentType,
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
            {{-- Header: Payment Receive Entry (Yellow) --}}
            <tr>
                <td colspan="2" style="background-color: #FFFF66; text-align: center; font-weight: bold; font-size: 15px; padding: 7px; border: 1px solid #d4d400; letter-spacing: 0.3px; color: #000;">
                    Payment Receive Entry
                </td>
            </tr>

            {{-- Row: Cust ID / Username --}}
            <tr>
                <td style="width: 38%; padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #111; text-align: right;">Cust ID/UserName</td>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #000;">
                    {{ $subscriber->customer_id ?? $subscriber->id }} / {{ $subscriber->pppoe_username }}
                </td>
            </tr>

            {{-- Row: Cust Name --}}
            <tr>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #111; text-align: right;">Cust Name</td>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #000;">
                    {{ $subscriber->name }}
                </td>
            </tr>

            {{-- Row: Package --}}
            <tr>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #111; text-align: right;">Package</td>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #000;">
                    {{ $subscriber->package?->name ?? '15 Mbps' }}
                </td>
            </tr>

            {{-- Row: Billing Cycle --}}
            <tr>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #111; text-align: right;">Billing Cycle</td>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; color: #111;">
                    Day of {{ $subscriber->billing_cycle_day ?? 10 }}
                </td>
            </tr>

            {{-- Row: Expiry_Date --}}
            <tr>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #111; text-align: right;">Expiry_Date</td>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #000;">
                    {{ $subscriber->expiry_date ? $subscriber->expiry_date->format('d/m/Y') : 'N/A' }}
                </td>
            </tr>

            {{-- Row: User Balance (Lavender) --}}
            <tr style="background-color: #CCCCFF;">
                <td style="padding: 6px 12px; border: 1px solid #b39ddb; font-weight: bold; color: #111; text-align: right;">User Balance</td>
                <td style="padding: 6px 12px; border: 1px solid #b39ddb; font-weight: bold; color: #000;">
                    <span id="cbalance_val">{{ number_format($currentBalance, 2) }}</span>
                </td>
            </tr>

            {{-- Row: Payment Type (Yellow Dropdown) --}}
            <tr>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #111; text-align: right;">Payment Type</td>
                <td style="padding: 4px 8px; border: 1px solid #e0e0e0;">
                    <select
                        x-model="paymentType"
                        @change="onTypeChange()"
                        style="background-color: #FFFF66; border: 1px solid #777; padding: 4px 8px; font-size: 13px; font-weight: bold; color: #000; border-radius: 2px; width: 100%; box-sizing: border-box;"
                    >
                        <option value="cash">CASH</option>
                        <option value="discount">Discount</option>
                        <option value="other">OTC/Service/Other Charge</option>
                        <option value="Adjustment">Adjustment</option>
                        <option value="deposit">Security Deposit</option>
                        <option value="bkash">bKash</option>
                        <option value="nagad">Nagad</option>
                        <option value="rocket">Rocket</option>
                        <option value="bank">Bank Transfer</option>
                    </select>
                </td>
            </tr>

            {{-- Row: Amount Received / Amount --}}
            <tr>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #111; text-align: right;">
                    <span x-text="paymentType === 'discount' || paymentType === 'Adjustment' ? 'Amount' : 'Amount Received'">Amount Received</span>
                </td>
                <td style="padding: 4px 8px; border: 1px solid #e0e0e0;">
                    <input
                        type="number"
                        step="any"
                        min="0"
                        max="100000"
                        x-model="rcvAmount"
                        style="width: 140px; background-color: #FFFF66; border: 1px solid #777; padding: 4px 8px; font-size: 13px; font-weight: bold; text-align: right; color: #000; border-radius: 2px;"
                    />
                    <div style="font-size: 11px; font-weight: bold; color: #0369a1; margin-top: 3px;">
                        New Balance: ৳<span x-text="newBalance"></span>
                    </div>
                </td>
            </tr>

            {{-- Row: Discount (Visible only when CASH) --}}
            <template x-if="paymentType === 'cash'">
                <tr>
                    <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #111; text-align: right;">Discount</td>
                    <td style="padding: 4px 8px; border: 1px solid #e0e0e0;">
                        <input
                            type="number"
                            step="any"
                            min="0"
                            max="100000"
                            x-model="discount"
                            placeholder="0.00"
                            style="width: 140px; background-color: #FFFF66; border: 1px solid #777; padding: 4px 8px; font-size: 13px; font-weight: bold; text-align: right; color: #000; border-radius: 2px;"
                        />
                    </td>
                </tr>
            </template>

            {{-- Row: Received By (Visible when not discount/adjustment) --}}
            <template x-if="paymentType !== 'discount' && paymentType !== 'Adjustment'">
                <tr>
                    <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #111; text-align: right;">Received By</td>
                    <td style="padding: 4px 8px; border: 1px solid #e0e0e0;">
                        <select
                            x-model="collectorId"
                            @change="onCollectorChange()"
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

            {{-- Row: Money Receipt No --}}
            <template x-if="showReceipt">
                <tr>
                    <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #111; text-align: right;">Money Receit No:</td>
                    <td style="padding: 4px 8px; border: 1px solid #e0e0e0;">
                        <input
                            type="text"
                            x-model="receiptNo"
                            placeholder="Keep blank for auto"
                            style="width: 100%; box-sizing: border-box; border: 1px solid #aaa; padding: 4px 8px; font-size: 13px; border-radius: 2px;"
                        />
                    </td>
                </tr>
            </template>

            {{-- Row: Remarks --}}
            <tr>
                <td style="padding: 6px 12px; border: 1px solid #e0e0e0; font-weight: bold; color: #111; text-align: right;">Remarks:</td>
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
                        @click="submitPayment()"
                        style="background: #e8e8e8; border: 1px solid #666; border-radius: 4px; padding: 6px 30px; font-weight: bold; font-size: 14px; cursor: pointer; color: #111; box-shadow: 0 1px 2px rgba(0,0,0,0.1);"
                        onmouseover="this.style.background='#d5d5d5'"
                        onmouseout="this.style.background='#e8e8e8'"
                    >
                        <span wire:loading.remove wire:target="executeReceivePayment">Save</span>
                        <span wire:loading wire:target="executeReceivePayment">Saving...</span>
                    </button>
                </td>
            </tr>
        </tbody>
    </table>
</div>
