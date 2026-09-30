<x-filament-panels::page>
    <div class="space-y-6">
        <div class="bg-rose-50 dark:bg-gray-800 border-l-4 border-rose-500 p-4 rounded-r-lg">
            <h4 class="font-bold text-rose-800 dark:text-rose-200">Real-Time OLT SNMP Traps & Laser Alarms</h4>
            <p class="text-xs text-rose-600 dark:text-rose-400 mt-0.5">Captures link-down, dying gasp, fiber cuts, and optical attenuation thresholds from BDCOM, Hioso, HSGQ, and VSOL switches.</p>
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
