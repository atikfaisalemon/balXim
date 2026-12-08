<div
    x-data="{
        comment: '',
        saving: false,
        toggleStatus() {
            if (!this.comment.trim()) {
                alert('Please enter a comment/reason for this status change.');
                return;
            }
            this.saving = true;
            $wire.executeToggleLock({{ $zone->id }}, this.comment).then(() => {
                this.saving = false;
                this.comment = '';
            });
        }
    }"
    class="text-xs font-sans w-full bg-white dark:bg-gray-900 overflow-hidden"
>
    <!-- Header -->
    <div class="bg-cyan-600 text-white font-bold py-2.5 px-4 text-sm flex justify-between items-center">
        <span><i class="fa fa-lock mr-1.5"></i> Lock Customer / Operator</span>
        <span class="text-xs font-semibold px-2 py-0.5 rounded mr-6 {{ $zone->status === 'active' ? 'bg-green-500' : 'bg-red-500' }}">
            Currently {{ ucfirst($zone->status) }}
        </span>
    </div>

    <!-- Body matching maXim lockModal -->
    <div class="p-4 space-y-3">
        <div class="text-sm font-semibold text-gray-800 dark:text-gray-100">
            Target Zone: <span class="text-cyan-700 dark:text-cyan-400 font-bold">{{ $zone->name }}</span>
            <span class="text-xs text-gray-500">({{ $zone->login_username }})</span>
        </div>

        <div>
            <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Add comments for Lock/Unlock *</label>
            <textarea
                x-model="comment"
                rows="3"
                placeholder="Enter reason for status toggle..."
                class="w-full text-xs rounded border border-gray-300 dark:border-gray-600 dark:bg-gray-800 p-2 focus:ring-cyan-500 focus:border-cyan-500"
            ></textarea>
        </div>

        @if($zone->lock_reason)
            <div class="text-[11px] text-gray-500 italic bg-gray-50 dark:bg-gray-800 p-2 rounded border border-gray-200 dark:border-gray-700">
                <strong>Previous Note:</strong> {{ $zone->lock_reason }}
            </div>
        @endif

        <div class="pt-2 flex justify-end gap-2">
            <button
                type="button"
                @click="toggleStatus()"
                :disabled="saving"
                class="px-4 py-1.5 font-bold text-white rounded shadow transition cursor-pointer {{ $zone->status === 'active' ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700' }}"
            >
                <span x-show="!saving">
                    <i class="fa {{ $zone->status === 'active' ? 'fa-lock' : 'fa-lock-open' }} mr-1"></i>
                    {{ $zone->status === 'active' ? 'Confirm: Make Inactive' : 'Confirm: Make Active' }}
                </span>
                <span x-show="saving"><i class="fa fa-spinner fa-spin mr-1"></i> Processing...</span>
            </button>
        </div>
    </div>
</div>
