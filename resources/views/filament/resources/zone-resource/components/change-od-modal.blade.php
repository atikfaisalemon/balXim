<div
    x-data="{
        newOd: '{{ $zone->overdraft_limit }}',
        odAfterWithdraw: '{{ $zone->od_after_withdraw ?? 0.00 }}',
        withdrawDate: '{{ $zone->withdraw_date ? $zone->withdraw_date->format('Y-m-d') : '' }}',
        remarks: '',
        saving: false,
        saveOd() {
            if (this.newOd === '' || isNaN(this.newOd)) {
                alert('Please enter a valid New OD amount.');
                return;
            }
            if (this.remarks.length > 160) {
                alert('Remarks must be within 160 characters.');
                return;
            }
            this.saving = true;
            $wire.executeAdjustOd({{ $zone->id }}, {
                overdraft_limit: this.newOd,
                od_after_withdraw: this.odAfterWithdraw,
                withdraw_date: this.withdrawDate,
                od_reason: this.remarks
            }).then(() => {
                this.saving = false;
            });
        }
    }"
    class="text-xs font-sans w-full bg-white dark:bg-gray-900 overflow-hidden"
>
    <!-- Modal Card Header -->
    <div class="bg-cyan-600 text-white font-bold py-2.5 px-4 text-sm tracking-wide flex justify-between items-center">
        <span><i class="fa fa-money-bill-wave mr-1.5"></i> CHANGE OD</span>
        <span class="text-xs font-normal opacity-85 mr-6">{{ $zone->name }} (#{{ $zone->sdt_id }})</span>
    </div>

    <!-- Table form matching maXim addOD -->
    <table class="w-full border-collapse text-xs">
        <tbody>
            <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                <td class="w-2/5 p-2.5 text-right font-bold text-gray-700 dark:text-gray-300">Zone Name:</td>
                <td class="p-2.5 font-bold text-gray-900 dark:text-gray-100">{{ $zone->name }}</td>
            </tr>
            <tr class="border-b border-gray-200 dark:border-gray-700">
                <td class="p-2.5 text-right font-bold text-gray-700 dark:text-gray-300">OLD OD:</td>
                <td class="p-2.5 font-bold text-base text-cyan-700 dark:text-cyan-400">৳{{ number_format((float)$zone->overdraft_limit, 2) }}</td>
            </tr>
            <tr class="border-b border-gray-200 dark:border-gray-700">
                <td class="p-2.5 text-right font-bold text-gray-700 dark:text-gray-300">OLD Balance:</td>
                <td class="p-2.5 font-bold text-base {{ (float)$zone->balance < 0 ? 'text-red-600' : 'text-green-600' }}">
                    ৳{{ number_format((float)$zone->balance, 2) }}
                </td>
            </tr>
            <tr class="border-b border-gray-200 dark:border-gray-700 bg-[#FFFFF0] dark:bg-gray-800/80">
                <td class="p-2.5 text-right font-bold text-gray-800 dark:text-gray-200">* New OD:</td>
                <td class="p-2.5">
                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        x-model="newOd"
                        required
                        class="w-full max-w-[200px] text-xs font-bold rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1.5 px-2 focus:ring-cyan-500 focus:border-cyan-500"
                    />
                </td>
            </tr>
            <tr class="border-b border-gray-200 dark:border-gray-700 bg-[#FFFFF0] dark:bg-gray-800/80">
                <td class="p-2.5 text-right font-bold text-gray-800 dark:text-gray-200">OD After Withdraw:</td>
                <td class="p-2.5">
                    <input
                        type="number"
                        step="0.01"
                        x-model="odAfterWithdraw"
                        class="w-full max-w-[200px] text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1.5 px-2"
                    />
                </td>
            </tr>
            <tr class="border-b border-gray-200 dark:border-gray-700 bg-[#FFFFF0] dark:bg-gray-800/80">
                <td class="p-2.5 text-right font-bold text-gray-800 dark:text-gray-200">Withdraw Date:</td>
                <td class="p-2.5">
                    <input
                        type="date"
                        x-model="withdrawDate"
                        class="w-full max-w-[200px] text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1.5 px-2"
                    />
                </td>
            </tr>
            <tr class="border-b border-gray-200 dark:border-gray-700 bg-[#FFFFF0] dark:bg-gray-800/80">
                <td class="p-2.5 text-right font-bold text-gray-800 dark:text-gray-200 align-top">Remarks :</td>
                <td class="p-2.5 space-y-1">
                    <textarea
                        x-model="remarks"
                        rows="3"
                        maxlength="160"
                        placeholder="Reason for OD change..."
                        class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 p-2"
                    ></textarea>
                    <div class="text-[11px] text-gray-500">
                        <strong>Note:</strong> Remarks must be within 160 characters (<span x-text="160 - remarks.length"></span> left)
                    </div>
                </td>
            </tr>
            <tr>
                <td></td>
                <td class="p-3">
                    <button
                        type="button"
                        @click="saveOd()"
                        :disabled="saving"
                        class="px-4 py-1.5 font-bold text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-50 rounded shadow transition cursor-pointer"
                    >
                        <span x-show="!saving"><i class="fa fa-save mr-1"></i> Save </span>
                        <span x-show="saving"><i class="fa fa-spinner fa-spin mr-1"></i> Saving...</span>
                    </button>
                </td>
            </tr>
        </tbody>
    </table>
</div>
