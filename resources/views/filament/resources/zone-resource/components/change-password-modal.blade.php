<div
    x-data="{
        newPass: '',
        conPass: '',
        saving: false,
        errorMsg: '',
        savePassword() {
            this.errorMsg = '';
            if (!this.newPass || this.newPass.length < 4) {
                this.errorMsg = 'Password must be at least 4 characters.';
                return;
            }
            if (this.newPass !== this.conPass) {
                this.errorMsg = 'Password and Confirm Password do not match!';
                return;
            }
            this.saving = true;
            $wire.executeChangePassword({{ $zone->id }}, this.newPass).then(() => {
                this.saving = false;
                this.newPass = '';
                this.conPass = '';
            });
        }
    }"
    class="text-xs font-sans max-w-md mx-auto bg-white dark:bg-gray-900 rounded shadow-md overflow-hidden border border-navy-700"
>
    <!-- Navy Header Bar -->
    <div class="bg-[#000080] text-white font-bold py-2.5 px-4 text-sm tracking-wide">
        CHANGE MY PASSWORD &mdash; {{ $zone->name }}
    </div>

    <div class="p-4 space-y-3">
        <!-- Error alert -->
        <div x-show="errorMsg" x-transition class="p-2 bg-red-100 border border-red-300 text-red-700 rounded text-xs">
            <span x-text="errorMsg"></span>
        </div>

        <table class="w-full border-collapse text-xs table-striped">
            <tbody>
                <tr class="border-b border-gray-200 dark:border-gray-700">
                    <td class="w-1/2 p-2 text-right font-bold text-gray-700 dark:text-gray-300">User Name:&nbsp;&nbsp;</td>
                    <td class="w-1/2 p-2 font-bold text-gray-900 dark:text-gray-100">{{ $zone->login_username }}</td>
                </tr>
                <tr class="border-b border-gray-200 dark:border-gray-700">
                    <td class="p-2 text-right font-bold text-gray-700 dark:text-gray-300">New Password:&nbsp;&nbsp;</td>
                    <td class="p-2">
                        <input
                            type="password"
                            x-model="newPass"
                            maxlength="30"
                            placeholder="Enter new password"
                            class="w-full text-xs rounded border border-blue-500 dark:border-blue-400 dark:bg-gray-800 py-1.5 px-2 focus:ring-blue-500"
                        />
                    </td>
                </tr>
                <tr class="border-b border-gray-200 dark:border-gray-700">
                    <td class="p-2 text-right font-bold text-gray-700 dark:text-gray-300">Confirm Password:&nbsp;&nbsp;</td>
                    <td class="p-2">
                        <input
                            type="password"
                            x-model="conPass"
                            maxlength="30"
                            placeholder="Confirm new password"
                            class="w-full text-xs rounded border border-blue-500 dark:border-blue-400 dark:bg-gray-800 py-1.5 px-2 focus:ring-blue-500"
                        />
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="pt-2 text-center">
            <button
                type="button"
                @click="savePassword()"
                :disabled="saving"
                class="px-5 py-1.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-50 rounded shadow transition cursor-pointer"
            >
                <span x-show="!saving"><i class="fa fa-key mr-1"></i> Save </span>
                <span x-show="saving"><i class="fa fa-spinner fa-spin mr-1"></i> Saving...</span>
            </button>
        </div>
    </div>
</div>
