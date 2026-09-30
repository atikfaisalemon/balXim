@php
    $allowedDays = $zone->reseller_settings['allowed_bill_cycles'] ?? range(1, 31);
@endphp

<div
    x-data="{
        billingDate: '{{ $zone->billing_date ? $zone->billing_date->format('Y-m-d') : '' }}',
        allowedChange: {{ $zone->billing_cycle_change_allowed ? 'true' : 'false' }},
        allowedDays: @js($allowedDays),
        saving: false,
        toggleAll(checked) {
            if (checked) {
                this.allowedDays = Array.from({length: 31}, (_, i) => i + 1);
            } else {
                this.allowedDays = [];
            }
        },
        saveBillCycle() {
            this.saving = true;
            $wire.executeSaveBillCycle({{ $zone->id }}, {
                billing_date: this.billingDate,
                billing_cycle_change_allowed: this.allowedChange,
                allowed_bill_cycles: this.allowedDays
            }).then(() => {
                this.saving = false;
            });
        }
    }"
    class="text-xs font-sans max-w-xl mx-auto bg-white dark:bg-gray-900 rounded shadow-md overflow-hidden"
>
    <!-- Header -->
    <div class="bg-cyan-600 text-white font-bold py-2 px-3 text-sm flex justify-between items-center">
        <span><i class="fa fa-calendar-alt mr-1.5"></i> Bill Cycle Settings &mdash; {{ $zone->name }}</span>
        <span class="text-xs font-normal opacity-85">SDT #{{ $zone->sdt_id }}</span>
    </div>

    <!-- Body matching maXim resellerbillcyc -->
    <div class="p-4 space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 p-3 bg-gray-50 dark:bg-gray-800 rounded border border-gray-200 dark:border-gray-700">
            <div>
                <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Regular Billing Date:</label>
                <input
                    type="date"
                    x-model="billingDate"
                    class="w-full text-xs rounded border border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1.5 px-2"
                />
            </div>
            <div>
                <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Billing Cycle Change:</label>
                <select
                    x-model="allowedChange"
                    class="w-full text-xs rounded border border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1.5 px-2"
                >
                    <option :value="true">Allowed</option>
                    <option :value="false">Disallowed</option>
                </select>
            </div>
        </div>

        <div>
            <div class="flex justify-between items-center mb-2">
                <span class="font-bold text-gray-800 dark:text-gray-200">
                    Available Bill Cycles to Allow (Days of Month):
                </span>
                <label class="text-xs flex items-center gap-1 cursor-pointer text-cyan-600 dark:text-cyan-400 font-semibold">
                    <input type="checkbox" @change="toggleAll($event.target.checked)" class="rounded text-cyan-600" />
                    <span>Select All</span>
                </label>
            </div>

            <div class="grid grid-cols-6 sm:grid-cols-8 gap-1.5 p-2 border border-gray-200 dark:border-gray-700 rounded max-h-48 overflow-y-auto">
                @for($d = 1; $d <= 31; $d++)
                    <label class="flex items-center justify-center p-1.5 text-center rounded border hover:bg-cyan-50 dark:hover:bg-cyan-950/40 cursor-pointer text-xs"
                           :class="allowedDays.includes({{ $d }}) ? 'bg-cyan-100 border-cyan-500 font-bold text-cyan-900 dark:bg-cyan-900/60 dark:text-cyan-200' : 'border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400'">
                        <input
                            type="checkbox"
                            value="{{ $d }}"
                            x-model="allowedDays"
                            class="sr-only"
                        />
                        <span>Day {{ $d }}</span>
                    </label>
                @endfor
            </div>
        </div>

        <div class="pt-2 text-right">
            <button
                type="button"
                @click="saveBillCycle()"
                :disabled="saving"
                class="px-4 py-1.5 font-bold text-white bg-cyan-600 hover:bg-cyan-700 disabled:opacity-50 rounded shadow transition cursor-pointer"
            >
                <span x-show="!saving"><i class="fa fa-save mr-1"></i> Save Bill Cycle Policy</span>
                <span x-show="saving"><i class="fa fa-spinner fa-spin mr-1"></i> Saving...</span>
            </button>
        </div>
    </div>
</div>
