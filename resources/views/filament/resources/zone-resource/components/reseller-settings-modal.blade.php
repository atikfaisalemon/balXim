@php
    $settings = $zone->reseller_settings ?? [];
@endphp

<div
    x-data="{
        settings: @js($settings),
        successMsg: '',
        saveSetting(key, val) {
            $wire.executeSaveResellerSetting({{ $zone->id }}, key, val);
            this.successMsg = 'Setting ' + key + ' saved successfully!';
            setTimeout(() => this.successMsg = '', 3000);
        },
        saveAll() {
            $wire.executeSaveAllResellerSettings({{ $zone->id }}, this.settings);
            this.successMsg = 'All reseller settings saved successfully!';
            setTimeout(() => this.successMsg = '', 3000);
        }
    }"
    class="space-y-4 text-xs font-sans p-1 max-h-[75vh] overflow-y-auto"
>
    <!-- Header -->
    <div class="sticky top-0 z-10 flex items-center justify-between border-b pb-2 mb-3 bg-white dark:bg-gray-800 p-2.5 rounded-t shadow-xs">
        <div>
            <h3 class="font-bold text-base text-gray-800 dark:text-gray-100 flex items-center gap-2">
                <i class="fa fa-cog text-cyan-600"></i> Settings &mdash; {{ $zone->name }}
            </h3>
            <div class="text-[11px] text-gray-500">maXim Reseller Technical & Billing Policies (SDT #{{ $zone->sdt_id ?: $zone->id }})</div>
        </div>
        <button
            type="button"
            @click="saveAll()"
            class="px-3.5 py-1.5 text-xs font-bold text-white bg-cyan-600 hover:bg-cyan-700 rounded shadow transition flex items-center gap-1.5 mr-8"
        >
            <i class="fa fa-save"></i> Save All Settings
        </button>
    </div>

    <!-- Alert / Success Message -->
    <div x-show="successMsg" x-transition class="p-2 text-xs text-green-800 bg-green-100 border border-green-300 rounded font-medium text-center">
        <span x-text="successMsg"></span>
    </div>

    <!-- Form Rows Matching maXim add_settings_modal -->
    <div class="divide-y divide-gray-200 dark:divide-gray-700">

        <!-- Whatsapp Policy -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Whatsapp Policy:</label>
            <div class="col-span-5">
                <select x-model="settings.whatsapp_policy" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value=""></option>
                    <option value="ALWAYS">Only Whatsapp</option>
                    <option value="YES">SMS for non-Whatsapp</option>
                    <option value="NO">SMS + Whatsapp</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('whatsapp_policy', settings.whatsapp_policy)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Customer ID Start From -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200 flex items-center gap-1">
                Customer ID Start From:
                <i class="fa fa-info-circle text-gray-400" title="Keep Blank OR Set for All resellers!!"></i>
            </label>
            <div class="col-span-5">
                <input type="number" min="0" x-model="settings.customer_id_start_from" placeholder="e.g. 1000" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1" />
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('customer_id_start_from', settings.customer_id_start_from)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Billing Cycle Change -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Billing Cycle Change:</label>
            <div class="col-span-5">
                <select x-model="settings.bcyallowed" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value="0">Disallowed</option>
                    <option value="1">Allowed</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('bcyallowed', settings.bcyallowed)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- bKash -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">bKash Mode:</label>
            <div class="col-span-5">
                <select x-model="settings.bkash_type" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value="NO">None</option>
                    <option value="YES">Merchant</option>
                    <option value="PER">Personal</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('bkash_type', settings.bkash_type)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- bKash Number -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">bKash Number:</label>
            <div class="col-span-5">
                <input type="text" x-model="settings.bkash_number" placeholder="01XXXXXXXXX" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1" />
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('bkash_number', settings.bkash_number)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Rocket -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Rocket Mode:</label>
            <div class="col-span-5">
                <select x-model="settings.rocket_type" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value="NO">NO</option>
                    <option value="YES">YES</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('rocket_type', settings.rocket_type)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Rocket Number -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Rocket Number:</label>
            <div class="col-span-5">
                <input type="text" x-model="settings.rocket_number" placeholder="01XXXXXXXXX" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1" />
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('rocket_number', settings.rocket_number)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Max Package Change -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Max Package Change:</label>
            <div class="col-span-5">
                <input type="number" min="0" x-model="settings.max_package_change" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1" />
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('max_package_change', settings.max_package_change)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Package Downgrade -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Package Downgrade:</label>
            <div class="col-span-5">
                <select x-model="settings.package_downgrade" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value=""></option>
                    <option value="YES">YES</option>
                    <option value="NO">NO</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('package_downgrade', settings.package_downgrade)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Max Billing Cycle Change -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Max Billing Cycle Change:</label>
            <div class="col-span-5">
                <input type="number" min="0" x-model="settings.max_billing_cycle_change" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1" />
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('max_billing_cycle_change', settings.max_billing_cycle_change)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Porichoy API -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Porichoy API:</label>
            <div class="col-span-5">
                <select x-model="settings.porichoy_api" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value=""></option>
                    <option value="YES">YES</option>
                    <option value="NO">NO</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('porichoy_api', settings.porichoy_api)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Portal Subscriber Form (NID Verification) -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Portal Subscriber Form:</label>
            <div class="col-span-5">
                <select x-model="settings.portal_nid_verification" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value="-1">NO</option>
                    <option value="3">YES</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('portal_nid_verification', settings.portal_nid_verification)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- SUPPORT Phone No. -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">SUPPORT Phone No.:</label>
            <div class="col-span-5">
                <input type="text" x-model="settings.support_phone" placeholder="01XXXXXXXXX" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1" />
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('support_phone', settings.support_phone)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Cash Receive -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Cash Receive:</label>
            <div class="col-span-5">
                <select x-model="settings.cash_receive_disabled" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value="NO">Allowed</option>
                    <option value="YES">Disabled</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('cash_receive_disabled', settings.cash_receive_disabled)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Max Cust/Mobile -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Max Cust/Mobile:</label>
            <div class="col-span-5">
                <input type="number" min="1" x-model="settings.max_cust_per_mobile" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1" />
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('max_cust_per_mobile', settings.max_cust_per_mobile)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Jump Billing Cycle -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Jump Billing Cycle:</label>
            <div class="col-span-5">
                <select x-model="settings.jump_billing_cycle" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value="NO">NO</option>
                    <option value="YES">YES</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('jump_billing_cycle', settings.jump_billing_cycle)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Auto Billing Cycle -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Auto Billing Cycle:</label>
            <div class="col-span-5">
                <select x-model="settings.auto_billing_cycle" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value=""></option>
                    <option value="NO">NO</option>
                    <option value="YES">YES</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('auto_billing_cycle', settings.auto_billing_cycle)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- New Conn Expired -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">New Conn Expired:</label>
            <div class="col-span-5">
                <select x-model="settings.new_conn_expired" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value="NO">NO</option>
                    <option value="YES">YES</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('new_conn_expired', settings.new_conn_expired)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- New Conn GRACE -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">New Conn GRACE (Days):</label>
            <div class="col-span-5">
                <input type="number" min="0" max="2" x-model="settings.new_conn_grace_days" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1" />
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('new_conn_grace_days', settings.new_conn_grace_days)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Own bKash SMS Sync -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Own bKash SMS Sync:</label>
            <div class="col-span-5">
                <select x-model="settings.own_bkash_sms_sync" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value="NO">NO</option>
                    <option value="YES">YES</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('own_bkash_sms_sync', settings.own_bkash_sms_sync)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- SMS Sync Mode -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">SMS Sync Mode:</label>
            <div class="col-span-5">
                <select x-model="settings.sms_sync_mode" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value="CASH">Cash Rcv Auto</option>
                    <option value="RECHARGE">Cash Rcv+Recharge Auto</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('sms_sync_mode', settings.sms_sync_mode)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Show Home Invoice -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Show Home Invoice:</label>
            <div class="col-span-5">
                <select x-model="settings.show_home_invoice" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value="YES">YES</option>
                    <option value="NO">NO</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('show_home_invoice', settings.show_home_invoice)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Download Customer -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Download Customer:</label>
            <div class="col-span-5">
                <select x-model="settings.download_customer" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value="YES">YES</option>
                    <option value="NO">NO</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('download_customer', settings.download_customer)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Max Inactive Days -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Max Inactive Days:</label>
            <div class="col-span-5">
                <input type="number" min="0" x-model="settings.max_inactive_days" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1" />
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('max_inactive_days', settings.max_inactive_days)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Default Grace Days -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Default Grace Days:</label>
            <div class="col-span-5">
                <input type="number" min="0" x-model="settings.default_grace_days" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1" />
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('default_grace_days', settings.default_grace_days)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Default Grace HOUR -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Default Grace HOUR (0-23):</label>
            <div class="col-span-5">
                <input type="number" min="0" max="23" x-model="settings.default_grace_hour" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1" />
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('default_grace_hour', settings.default_grace_hour)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Manual Grace Days -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Manual Grace Days:</label>
            <div class="col-span-5">
                <input type="number" min="0" x-model="settings.manual_grace_days" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1" />
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('manual_grace_days', settings.manual_grace_days)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Corporate Menu -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Corporate Menu:</label>
            <div class="col-span-5">
                <select x-model="settings.corporate_menu" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value="YES">YES</option>
                    <option value="NO">NO</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('corporate_menu', settings.corporate_menu)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Company SMS -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200 flex items-center gap-1" title="SMS at company cost and as per company setting">
                Company SMS:
                <i class="fa fa-info-circle text-gray-400"></i>
            </label>
            <div class="col-span-5">
                <select x-model="settings.company_sms" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value=""></option>
                    <option value="YES">YES</option>
                    <option value="NO">NO</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('company_sms', settings.company_sms)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Permanent Discount -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200 flex items-center gap-1" title="On/Off Permanent Discount">
                Permanent Discount:
                <i class="fa fa-info-circle text-gray-400"></i>
            </label>
            <div class="col-span-5">
                <select x-model="settings.permanent_discount" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value=""></option>
                    <option value="YES">YES</option>
                    <option value="NO">NO</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('permanent_discount', settings.permanent_discount)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Edit SMS Settings -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Edit SMS Settings:</label>
            <div class="col-span-5">
                <select x-model="settings.edit_sms_settings" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value=""></option>
                    <option value="YES">YES</option>
                    <option value="NO">NO</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('edit_sms_settings', settings.edit_sms_settings)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- MFS Add Payment to Balance -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">MFS Add Payment to Balance:</label>
            <div class="col-span-5">
                <select x-model="settings.mfs_add_payment" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value=""></option>
                    <option value="YES">YES</option>
                    <option value="NO">NO</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('mfs_add_payment', settings.mfs_add_payment)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- MFS Recharge Customer -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">MFS Recharge Customer:</label>
            <div class="col-span-5">
                <select x-model="settings.mfs_recharge" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value=""></option>
                    <option value="YES">YES</option>
                    <option value="NO">NO</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('mfs_recharge', settings.mfs_recharge)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- No NID Lock After (Days) -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">No NID Lock After (Days):</label>
            <div class="col-span-5">
                <input type="number" min="0" max="90" x-model="settings.no_nid_lock_days" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1" />
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('no_nid_lock_days', settings.no_nid_lock_days)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Free Vouchers (OTT) -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Free Vouchers (OTT):</label>
            <div class="col-span-5">
                <select x-model="settings.free_vouchers_ott" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value=""></option>
                    <option value="YES">YES</option>
                    <option value="NO">NO</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('free_vouchers_ott', settings.free_vouchers_ott)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

        <!-- Hide Balance -->
        <div class="grid grid-cols-12 items-center gap-2 py-2">
            <label class="col-span-5 font-semibold text-gray-700 dark:text-gray-200">Hide Balance in Portal:</label>
            <div class="col-span-5">
                <select x-model="settings.hide_balance" class="w-full text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900 py-1">
                    <option value=""></option>
                    <option value="YES">YES</option>
                    <option value="NO">NO</option>
                </select>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" @click="saveSetting('hide_balance', settings.hide_balance)" class="px-2.5 py-1 text-[11px] font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded shadow-xs">Save</button>
            </div>
        </div>

    </div>

    <!-- Modal Footer Actions -->
    <div class="flex items-center justify-between pt-3 border-t mt-4">
        <button
            type="button"
            x-on:click="$dispatch('close-modal', { id: 'fi-action-modal' })"
            class="px-4 py-1.5 text-xs font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 border border-gray-300 rounded shadow-xs transition"
        >
            Close
        </button>
        <button
            type="button"
            @click="saveAll()"
            class="px-4 py-1.5 text-xs font-bold text-white bg-cyan-600 hover:bg-cyan-700 rounded shadow transition flex items-center gap-1.5"
        >
            <i class="fa fa-save"></i> Save All Settings
        </button>
    </div>
</div>
