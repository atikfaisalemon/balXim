@php
    $standardBanks = [
        'Dutch-Bangla Bank (DBBL)',
        'BRAC Bank',
        'Islami Bank Bangladesh',
        'City Bank',
        'Eastern Bank (EBL)',
        'Sonali Bank',
        'Mutual Trust Bank (MTB)',
        'Bank Asia',
        'Prime Bank',
        'Pubali Bank',
        'Southeast Bank',
        'United Commercial Bank (UCB)',
        'Premier Bank',
        'Trust Bank',
        'Jamuna Bank',
        'IFIC Bank',
        'Standard Chartered',
        'Dhaka Bank',
        'bKash',
        'Nagad',
        'Rocket',
    ];
@endphp

<div
    x-data="{
        saving: false,
        amount: '',
        paymentType: 'Cash',
        bankName: '',
        bankAccountId: '',
        customBank: '',
        isCustomBank: false,
        receivedBy: @js(Auth::user()?->name ?? 'Admin'),
        receiptNumber: '',
        remarks: '',
        chequeNumber: '',
        chequeBank: '',
        chequeDate: '{{ now()->format('Y-m-d') }}',
        chequeType: 'AC Payee',
        onBankChange(option) {
            const val = option.dataset.bankName || option.value;
            this.bankAccountId = option.dataset.accountId || '';
            if (val === 'CUSTOM') {
                this.isCustomBank = true;
                this.bankName = this.customBank;
                this.chequeBank = this.customBank;
            } else {
                this.isCustomBank = false;
                this.bankName = val;
                this.chequeBank = val;
            }
        },
        savePayment() {
            if (this.saving) return;
            if (!this.amount || parseFloat(this.amount) <= 0) {
                alert('Please enter a valid payment amount.');
                return;
            }
            if (!this.receivedBy) {
                alert('Please select or specify who received this payment.');
                return;
            }
            const finalBank = this.isCustomBank ? this.customBank : (this.bankName || this.chequeBank);
            this.saving = true;
            $wire.executeAddZonePayment({{ $zone->id }}, {
                amount: this.amount,
                payment_method: this.paymentType,
                bank_name: finalBank,
                cheque_bank: finalBank,
                cash_bank_account_id: this.bankAccountId || null,
                received_by: this.receivedBy,
                receipt_number: this.receiptNumber,
                remarks: this.remarks,
                cheque_number: this.chequeNumber,
                cheque_date: this.chequeDate,
                cheque_type: this.chequeType,
            }).finally(() => { this.saving = false; });
        },
        resetForm() {
            this.amount = '';
            this.paymentType = 'Cash';
            this.bankName = '';
            this.bankAccountId = '';
            this.$refs.receivingAccount.selectedIndex = 0;
            this.customBank = '';
            this.isCustomBank = false;
            this.receivedBy = @js(Auth::user()?->name ?? 'Admin');
            this.receiptNumber = '';
            this.remarks = '';
            this.chequeNumber = '';
            this.chequeBank = '';
        }
    }"
    class="text-xs font-sans w-full bg-white dark:bg-gray-900 overflow-hidden"
>
    <!-- Modal Card Header -->
    <div class="bg-cyan-600 text-white font-bold py-2.5 px-4 text-sm tracking-wide flex justify-between items-center">
        <span><i class="fa fa-credit-card mr-1.5"></i> Add Payment (SDT / Zone)</span>
        <span class="text-xs font-normal opacity-85 mr-6">{{ $zone->name }} (#{{ $zone->sdt_id }})</span>
    </div>

    <!-- Table form matching maXim reselleraddpayment -->
    <div class="p-4 space-y-3">
        <div class="grid grid-cols-12 items-center gap-2">
            <label class="col-span-4 font-bold text-gray-700 dark:text-gray-200">Name</label>
            <div class="col-span-8 text-gray-900 dark:text-gray-100 font-semibold">
                {{ $zone->name }}
            </div>
        </div>

        <div class="grid grid-cols-12 items-center gap-2">
            <label class="col-span-4 font-bold text-gray-700 dark:text-gray-200">Amount *</label>
            <div class="col-span-8">
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    x-model="amount"
                    placeholder="0.00"
                    required
                    class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 py-1.5 focus:ring-cyan-500 focus:border-cyan-500 font-bold text-gray-900 dark:text-gray-100"
                />
            </div>
        </div>

        <div class="grid grid-cols-12 items-center gap-2">
            <label class="col-span-4 font-bold text-gray-700 dark:text-gray-200">Payment Type</label>
            <div class="col-span-8">
                <select x-model="paymentType" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 py-1.5 focus:ring-cyan-500">
                    <option value="Cash">Cash</option>
                    <option value="Cheque">Cheque</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                    <option value="bKash">bKash</option>
                    <option value="Nagad">Nagad</option>
                    <option value="Rocket">Rocket</option>
                </select>
            </div>
        </div>

        <!-- Bank / Bank Account Selector Option -->
        <div class="grid grid-cols-12 items-start gap-2">
            <label class="col-span-4 font-bold text-gray-700 dark:text-gray-200 pt-1.5">
                Bank / Account
                <span class="text-[10px] font-normal text-gray-500" x-show="paymentType !== 'Bank Transfer' && paymentType !== 'Cheque'">(Optional)</span>
                <span class="text-red-500" x-show="paymentType === 'Bank Transfer' || paymentType === 'Cheque'">*</span>
            </label>
            <div class="col-span-8 space-y-1.5">
                <select
                    x-ref="receivingAccount"
                    @change="onBankChange($event.target.selectedOptions[0])"
                    class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 py-1.5 focus:ring-cyan-500"
                >
                    <option value="">-- Select Bank / Account --</option>
                    @if($systemBanks->isNotEmpty())
                        <optgroup label="Main-panel receiving accounts">
                            @foreach($systemBanks as $sb)
                                <option value="account-{{ $sb->id }}" data-account-id="{{ $sb->id }}" data-bank-name="{{ $sb->bank_name ?: $sb->name }}">
                                    {{ $sb->name }}{{ $sb->account_number ? ' ('.$sb->account_number.')' : '' }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endif
                    <optgroup label="Standard Banks">
                        @foreach($standardBanks as $sbName)
                            <option value="{{ $sbName }}">{{ $sbName }}</option>
                        @endforeach
                    </optgroup>
                    <option value="CUSTOM">+ Type Custom Bank Name...</option>
                </select>

                <div x-show="isCustomBank" class="pt-1">
                    <input
                        type="text"
                        x-model="customBank"
                        @input="bankName = customBank; chequeBank = customBank;"
                        placeholder="Type Bank Name (e.g. Dutch Bangla Bank, Dilkusha Branch)"
                        class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 py-1.5 px-2 focus:ring-cyan-500"
                    />
                </div>
            </div>
        </div>

        <!-- Cheque Details Section (Conditional) -->
        <template x-if="paymentType === 'Cheque'">
            <div class="p-2.5 bg-gray-50 dark:bg-gray-800 rounded border border-gray-200 dark:border-gray-700 space-y-2">
                <div class="grid grid-cols-12 items-center gap-2">
                    <label class="col-span-4 font-semibold text-gray-700 dark:text-gray-300">Cheque No</label>
                    <div class="col-span-8">
                        <input type="text" x-model="chequeNumber" placeholder="e.g. 1234567" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 py-1" />
                    </div>
                </div>
                <div class="grid grid-cols-12 items-center gap-2">
                    <label class="col-span-4 font-semibold text-gray-700 dark:text-gray-300">Bank Name</label>
                    <div class="col-span-8">
                        <input type="text" x-model="chequeBank" placeholder="e.g. Dutch Bangla Bank" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 py-1" />
                    </div>
                </div>
                <div class="grid grid-cols-12 items-center gap-2">
                    <label class="col-span-4 font-semibold text-gray-700 dark:text-gray-300">Cheque Date</label>
                    <div class="col-span-8">
                        <input type="date" x-model="chequeDate" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 py-1" />
                    </div>
                </div>
                <div class="grid grid-cols-12 items-center gap-2">
                    <label class="col-span-4 font-semibold text-gray-700 dark:text-gray-300">Cheque Type</label>
                    <div class="col-span-8">
                        <select x-model="chequeType" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 py-1">
                            <option value="AC Payee">AC Payee</option>
                            <option value="Cash">Cash</option>
                        </select>
                    </div>
                </div>
            </div>
        </template>

        <!-- Received By User Selector Option -->
        <div class="grid grid-cols-12 items-start gap-2">
            <label class="col-span-4 font-bold text-gray-700 dark:text-gray-200 pt-1.5">
                Received By *
            </label>
            <div class="col-span-8 space-y-1">
                <select
                    x-model="receivedBy"
                    class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 py-1.5 focus:ring-cyan-500 font-semibold text-gray-900 dark:text-gray-100"
                    required
                >
                    <option value="">-- Select User / Operator --</option>
                    @foreach($users as $u)
                        <option value="{{ $u->name }}">
                            {{ $u->name }} ({{ $u->role ?? 'Operator' }})
                        </option>
                    @endforeach
                </select>
                <div class="text-[10px] text-gray-500">
                    User/Operator account receiving this cash or deposit.
                </div>
            </div>
        </div>

        <div class="grid grid-cols-12 items-center gap-2">
            <label class="col-span-4 font-bold text-gray-700 dark:text-gray-200">Money Receipt No</label>
            <div class="col-span-8">
                <input
                    type="text"
                    x-model="receiptNumber"
                    placeholder="Receipt / Trx #"
                    class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 py-1.5 focus:ring-cyan-500"
                />
            </div>
        </div>

        <div class="grid grid-cols-12 items-center gap-2">
            <label class="col-span-4 font-bold text-gray-700 dark:text-gray-200">Remarks</label>
            <div class="col-span-8">
                <textarea
                    x-model="remarks"
                    rows="2"
                    placeholder="Payment notes or reference..."
                    class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 py-1.5 focus:ring-cyan-500"
                ></textarea>
            </div>
        </div>

        @foreach (['amount', 'payment_method', 'payment_date', 'cash_bank_account_id', 'cheque_number'] as $field)
            @foreach ($errors->get($field) as $message)
                <p role="alert" class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
            @endforeach
        @endforeach

        <!-- Payment controls -->
        <div class="flex items-center justify-end gap-2 pt-3 border-t">
            <button
                type="button"
                @click="resetForm()"
                class="px-3.5 py-1.5 text-xs font-semibold text-gray-700 bg-gray-200 hover:bg-gray-300 rounded transition"
            >
                Reset
            </button>
            <button
                type="button"
                @click="savePayment()"
                :disabled="saving"
                class="px-4 py-1.5 text-xs font-bold text-white rounded shadow transition flex items-center gap-1.5 cursor-pointer"
                style="background-color: #17a2b8;"
            >
                <i class="fa fa-save"></i> Save
            </button>
        </div>
    </div>
</div>
