@php
    $otherZones = \App\Models\Zone::where('id', '!=', $zone->id)->orderBy('name')->get(['id', 'name', 'sdt_id']);
@endphp

<div
    x-data="{
        sourceZoneId: '',
        saving: false,
        confirmCopy() {
            if (!this.sourceZoneId) {
                alert('Please select a reseller to copy settings from.');
                return;
            }
            if (!confirm('Are you sure you want to copy all settings, menu links, and action permissions from the selected reseller to {{ addslashes($zone->name) }}?')) {
                return;
            }
            this.saving = true;
            $wire.executeCopySettings({{ $zone->id }}, this.sourceZoneId).then(() => {
                this.saving = false;
            });
        }
    }"
    class="text-xs font-sans max-w-md mx-auto bg-white dark:bg-gray-900 rounded shadow-md overflow-hidden"
>
    <!-- Header -->
    <div class="bg-cyan-600 text-white font-bold py-2 px-3 text-sm flex justify-between items-center">
        <span><i class="fa fa-copy mr-1.5"></i> Copy Settings From</span>
        <span class="text-xs font-normal opacity-85">Target: {{ $zone->name }}</span>
    </div>

    <!-- Body matching maXim copyFromModal -->
    <div class="p-4 space-y-3">
        <div>
            <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
                Select Reseller to Copy From:
            </label>
            <select
                x-model="sourceZoneId"
                class="w-full text-xs rounded border border-gray-300 dark:border-gray-600 dark:bg-gray-800 py-2 px-3 focus:ring-cyan-500 focus:border-cyan-500"
            >
                <option value="">-- Select Source Reseller --</option>
                @foreach($otherZones as $src)
                    <option value="{{ $src->id }}">
                        {{ $src->name }} (SDT #{{ $src->sdt_id ?: $src->id }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="text-[11px] text-gray-500 bg-blue-50 dark:bg-blue-950/40 p-2.5 rounded border border-blue-200 dark:border-blue-800">
            <i class="fa fa-info-circle text-blue-600 mr-1"></i>
            This will copy all <strong>Policy Settings</strong>, <strong>Allowed Menu Links</strong>, and <strong>Action Permissions</strong> from the chosen reseller to <strong>{{ $zone->name }}</strong>.
        </div>

        <div class="pt-2 text-right">
            <button
                type="button"
                @click="confirmCopy()"
                :disabled="saving"
                class="px-4 py-1.5 font-bold text-white bg-cyan-600 hover:bg-cyan-700 disabled:opacity-50 rounded shadow transition cursor-pointer"
            >
                <span x-show="!saving"><i class="fa fa-check mr-1"></i> Confirm Copy</span>
                <span x-show="saving"><i class="fa fa-spinner fa-spin mr-1"></i> Copying...</span>
            </button>
        </div>
    </div>
</div>
