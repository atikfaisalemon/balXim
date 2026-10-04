@php
    $allActions = \App\Models\User::ACTION_PERMISSIONS;
    $rawAssigned = $zone->action_permissions ?? ($zone->permissions ?? []);
    $legacyMap = [
        'create_subscribers' => 'add_subscriber',
        'edit_subscribers' => 'edit_subscriber',
        'delete_subscribers' => 'delete_subscriber',
        'renew_subscribers' => 'renew_subscriber',
        'change_passwords' => 'reset_passwords',
        'change_password' => 'reset_passwords',
        'collect_payments' => 'add_payment',
        'manage_routers' => 'sync_mikrotik',
    ];
    $assignedActions = [];
    foreach ((array) $rawAssigned as $perm) {
        $key = $legacyMap[$perm] ?? $perm;
        if (isset($allActions[$key])) {
            $assignedActions[] = $key;
        }
    }
    $assignedActions = array_values(array_unique($assignedActions));
@endphp

<div
    x-data="{
        selectedActions: @js($assignedActions),
        saving: false,
        toggleAll(checked) {
            if (checked) {
                this.selectedActions = @js(array_keys($allActions));
            } else {
                this.selectedActions = [];
            }
        },
        savePermissions() {
            this.saving = true;
            $wire.executeSaveActionPermissions({{ $zone->id }}, Object.values(this.selectedActions)).then(() => {
                this.saving = false;
            });
        }
    }"
    class="text-xs font-sans max-w-3xl mx-auto bg-white dark:bg-gray-900 rounded shadow-md overflow-hidden"
>
    <!-- Header -->
    <div class="bg-cyan-600 text-white font-bold py-2.5 px-4 text-sm flex justify-between items-center">
        <span><i class="fa fa-shield-alt mr-1.5"></i> Allow/Remove Action Permission &mdash; {{ $zone->name }}</span>
        <label class="text-xs font-normal flex items-center gap-1.5 cursor-pointer bg-cyan-700 hover:bg-cyan-800 px-2 py-0.5 rounded">
            <input
                type="checkbox"
                :checked="selectedActions.length === {{ count($allActions) }}"
                @change="toggleAll($event.target.checked)"
                class="rounded text-cyan-600"
            />
            <span>Select All</span>
        </label>
    </div>

    <!-- Checkbox Grid -->
    <div class="p-4 space-y-4 max-h-[65vh] overflow-y-auto">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
            @foreach($allActions as $key => $label)
                <label class="flex items-center gap-2 p-2 rounded border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer">
                    <input
                        type="checkbox"
                        value="{{ $key }}"
                        x-model="selectedActions"
                        class="rounded text-cyan-600 focus:ring-cyan-500"
                    />
                    <span class="text-[11px] font-medium text-gray-800 dark:text-gray-200">{{ $label }}</span>
                </label>
            @endforeach
        </div>

        <div class="pt-3 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center">
            <div class="text-[11px] text-gray-500">
                <span x-text="selectedActions.length"></span> of {{ count($allActions) }} operational actions granted
            </div>
            <button
                type="button"
                @click="savePermissions()"
                :disabled="saving"
                class="px-4 py-1.5 font-bold text-white bg-cyan-600 hover:bg-cyan-700 disabled:opacity-50 rounded shadow transition cursor-pointer"
            >
                <span x-show="!saving"><i class="fa fa-save mr-1"></i> Save Action Permissions</span>
                <span x-show="saving"><i class="fa fa-spinner fa-spin mr-1"></i> Saving...</span>
            </button>
        </div>
    </div>
</div>
