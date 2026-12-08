<div
    x-data="{
        newPass: '',
        conPass: '',
        showNewPass: false,
        showConPass: false,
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
    class="text-xs font-sans w-full bg-white dark:bg-gray-900 overflow-hidden"
>
    <!-- Modal Header Bar -->
    <div class="bg-cyan-600 text-white font-bold py-2.5 px-4 text-sm flex items-center justify-between tracking-wide">
        <span class="flex items-center gap-2">
            <i class="fa fa-key text-amber-300"></i>
            <span>CHANGE OPERATOR PASSWORD</span>
        </span>
        <span class="text-xs font-normal opacity-90 mr-6">
            {{ $zone->name }} (#{{ $zone->sdt_id ?: $zone->id }})
        </span>
    </div>

    <div class="p-4 sm:p-5 space-y-4">
        <!-- Error alert -->
        <div x-show="errorMsg" x-transition class="p-2.5 bg-red-100 border border-red-300 text-red-700 rounded text-xs flex items-center gap-2">
            <i class="fa fa-exclamation-circle text-red-600"></i>
            <span x-text="errorMsg"></span>
        </div>

        <table class="w-full border-collapse text-xs">
            <tbody>
                <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                    <td class="w-2/5 p-2.5 text-right font-bold text-gray-700 dark:text-gray-300">User / Login ID:</td>
                    <td class="p-2.5 font-bold text-blue-700 dark:text-blue-400 font-mono text-sm">{{ $zone->login_username }}</td>
                </tr>

                @if($zone->plain_password_hint)
                    <tr class="border-b border-gray-200 dark:border-gray-700">
                        <td class="p-2.5 text-right font-bold text-gray-700 dark:text-gray-300">Current Password:</td>
                        <td class="p-2.5">
                            <span class="font-mono text-xs bg-amber-100 dark:bg-amber-900/50 text-amber-900 dark:text-amber-200 px-2 py-0.5 rounded border border-amber-300 dark:border-amber-700 font-semibold">
                                {{ $zone->plain_password_hint }}
                            </span>
                        </td>
                    </tr>
                @endif

                <tr class="border-b border-gray-200 dark:border-gray-700">
                    <td class="p-2.5 text-right font-bold text-gray-700 dark:text-gray-300">
                        * New Password:
                    </td>
                    <td class="p-2.5">
                        <div class="relative flex items-center">
                            <input
                                :type="showNewPass ? 'text' : 'password'"
                                x-model="newPass"
                                maxlength="30"
                                placeholder="Enter new password (min. 4 chars)"
                                @keydown.enter.prevent="savePassword()"
                                class="w-full text-xs rounded border border-gray-300 dark:border-gray-600 dark:bg-gray-800 py-1.5 px-2.5 pr-8 focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500 text-gray-900 dark:text-gray-100"
                            />
                            <button
                                type="button"
                                @click="showNewPass = !showNewPass"
                                class="absolute right-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer p-0.5"
                                tabindex="-1"
                                title="Toggle visibility"
                            >
                                <i class="fa" :class="showNewPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                    </td>
                </tr>

                <tr class="border-b border-gray-200 dark:border-gray-700">
                    <td class="p-2.5 text-right font-bold text-gray-700 dark:text-gray-300">
                        * Confirm Password:
                    </td>
                    <td class="p-2.5">
                        <div class="relative flex items-center">
                            <input
                                :type="showConPass ? 'text' : 'password'"
                                x-model="conPass"
                                maxlength="30"
                                placeholder="Confirm new password"
                                @keydown.enter.prevent="savePassword()"
                                class="w-full text-xs rounded border border-gray-300 dark:border-gray-600 dark:bg-gray-800 py-1.5 px-2.5 pr-8 focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500 text-gray-900 dark:text-gray-100"
                            />
                            <button
                                type="button"
                                @click="showConPass = !showConPass"
                                class="absolute right-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer p-0.5"
                                tabindex="-1"
                                title="Toggle visibility"
                            >
                                <i class="fa" :class="showConPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Actions -->
        <div class="pt-2 flex items-center justify-end gap-2 border-t border-gray-200 dark:border-gray-700">
            <button
                type="button"
                wire:click="closeModal"
                class="btn-box-action btn-box-secondary"
            >
                Cancel
            </button>
            <button
                type="button"
                @click="savePassword()"
                :disabled="saving"
                class="btn-box-action btn-box-primary"
            >
                <span x-show="!saving" class="inline-flex items-center gap-1.5">
                    <i class="fa fa-key"></i> Save
                </span>
                <span x-show="saving" class="inline-flex items-center gap-1.5">
                    <i class="fa fa-spinner fa-spin"></i> Saving...
                </span>
            </button>
        </div>
    </div>
</div>
