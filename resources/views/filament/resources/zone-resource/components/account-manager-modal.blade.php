@php
    $managers = \App\Models\User::orderBy('name')->get(['id', 'name', 'role']);
@endphp

<div
    x-data="{
        managerId: '{{ $zone->account_manager_id ?? '' }}',
        saving: false,
        assignManager() {
            if (!this.managerId) {
                alert('Please select an account manager.');
                return;
            }
            this.saving = true;
            $wire.executeAssignManager({{ $zone->id }}, this.managerId).then(() => {
                this.saving = false;
            });
        }
    }"
    class="text-xs font-sans max-w-md mx-auto bg-white dark:bg-gray-900 rounded shadow-md overflow-hidden"
>
    <!-- Header -->
    <div class="bg-cyan-600 text-white font-bold py-2 px-3 text-sm flex justify-between items-center">
        <span><i class="fa fa-user-tie mr-1.5"></i> Assign Account Manager</span>
        <span class="text-xs font-normal opacity-85">{{ $zone->name }}</span>
    </div>

    <!-- Body matching maXim managerModal -->
    <div class="p-4 space-y-3">
        <div>
            <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
                Select Account Manager for <strong>{{ $zone->name }}</strong>:
            </label>
            <select
                x-model="managerId"
                class="w-full text-xs rounded border border-gray-300 dark:border-gray-600 dark:bg-gray-800 py-2 px-3 focus:ring-cyan-500 focus:border-cyan-500"
            >
                <option value="">-- Select One Manager --</option>
                @foreach($managers as $manager)
                    <option value="{{ $manager->id }}">
                        {{ $manager->name }} ({{ $manager->role ?? 'Staff' }})
                    </option>
                @endforeach
            </select>
        </div>

        @if($zone->account_manager_name)
            <div class="text-[11px] text-gray-600 dark:text-gray-400 bg-gray-50 dark:bg-gray-800 p-2 rounded border border-gray-200 dark:border-gray-700">
                Currently Assigned: <strong class="text-cyan-700 dark:text-cyan-400">{{ $zone->account_manager_name }}</strong>
            </div>
        @endif

        <div class="pt-2 text-right">
            <button
                type="button"
                @click="assignManager()"
                :disabled="saving"
                class="px-4 py-1.5 font-bold text-white bg-cyan-600 hover:bg-cyan-700 disabled:opacity-50 rounded shadow transition cursor-pointer"
            >
                <span x-show="!saving"><i class="fa fa-plus mr-1"></i> Add / Assign Manager</span>
                <span x-show="saving"><i class="fa fa-spinner fa-spin mr-1"></i> Saving...</span>
            </button>
        </div>
    </div>
</div>
