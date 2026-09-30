<div
    x-data="{
        coordinates: '{{ $zone->gps_coordinates }}',
        address: '{{ addslashes($zone->address) }}',
        saving: false,
        saveLocation() {
            this.saving = true;
            $wire.executeSaveGps({{ $zone->id }}, this.coordinates, this.address).then(() => {
                this.saving = false;
            });
        }
    }"
    class="text-xs font-sans max-w-lg mx-auto bg-white dark:bg-gray-900 rounded shadow-md overflow-hidden"
>
    <!-- Header -->
    <div class="bg-cyan-600 text-white font-bold py-2 px-3 text-sm flex justify-between items-center">
        <span><i class="fa fa-map-marker-alt mr-1.5"></i> Geographic Location & GPS</span>
        <span class="text-xs font-normal opacity-85">{{ $zone->name }}</span>
    </div>

    <!-- Body matching maXim gpsModal / gpsInfo -->
    <div class="p-4 space-y-3">
        <div class="grid grid-cols-12 items-center gap-2">
            <label class="col-span-4 font-bold text-gray-700 dark:text-gray-300">GPS Coordinates:</label>
            <div class="col-span-8">
                <input
                    type="text"
                    x-model="coordinates"
                    placeholder="e.g. 24.9752, 89.0215"
                    class="w-full text-xs rounded border border-gray-300 dark:border-gray-600 dark:bg-gray-800 py-1.5 px-2 font-mono"
                />
            </div>
        </div>

        <div class="grid grid-cols-12 items-start gap-2">
            <label class="col-span-4 font-bold text-gray-700 dark:text-gray-300 pt-1.5">Site Address:</label>
            <div class="col-span-8">
                <textarea
                    x-model="address"
                    rows="2"
                    placeholder="Detailed site / POP address..."
                    class="w-full text-xs rounded border border-gray-300 dark:border-gray-600 dark:bg-gray-800 p-2"
                ></textarea>
            </div>
        </div>

        <!-- Google Maps Link -->
        <template x-if="coordinates">
            <div class="p-2.5 bg-gray-100 dark:bg-gray-800 rounded border border-gray-200 dark:border-gray-700 flex items-center justify-between">
                <div class="flex items-center gap-2 text-gray-700 dark:text-gray-300">
                    <i class="fa fa-globe text-cyan-600"></i>
                    <span>Map Target: <strong x-text="coordinates"></strong></span>
                </div>
                <a
                    :href="'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(coordinates)"
                    target="_blank"
                    class="px-2.5 py-1 text-[11px] font-bold text-white bg-green-600 hover:bg-green-700 rounded shadow transition flex items-center gap-1"
                >
                    <i class="fa fa-external-link-alt"></i> Open Google Maps
                </a>
            </div>
        </template>

        <div class="pt-2 text-right">
            <button
                type="button"
                @click="saveLocation()"
                :disabled="saving"
                class="px-4 py-1.5 font-bold text-white bg-cyan-600 hover:bg-cyan-700 disabled:opacity-50 rounded shadow transition cursor-pointer"
            >
                <span x-show="!saving"><i class="fa fa-save mr-1"></i> Update Location</span>
                <span x-show="saving"><i class="fa fa-spinner fa-spin mr-1"></i> Saving...</span>
            </button>
        </div>
    </div>
</div>
