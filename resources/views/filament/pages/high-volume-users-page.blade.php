<x-filament-panels::page>
    <div class="space-y-6">
        <div class="bg-purple-50 dark:bg-gray-800 border-l-4 border-purple-500 p-4 rounded-r-lg">
            <h4 class="font-bold text-purple-900 dark:text-purple-200">High Volume Bandwidth Usage Analysis</h4>
            <p class="text-xs text-purple-700 dark:text-purple-300 mt-0.5">Top data consumers ranked by aggregate upload and download traffic (GB).</p>
        </div>

        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b dark:border-gray-700 text-gray-500 text-xs">
                            <th class="pb-3">Username / Subscriber</th>
                            <th class="pb-3">Upload (GB)</th>
                            <th class="pb-3">Download (GB)</th>
                            <th class="pb-3">Total (GB)</th>
                            <th class="pb-3">Package</th>
                            <th class="pb-3">Owner / POP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        @foreach($rows as $r)
                            <tr>
                                <td class="py-3 font-semibold text-gray-900 dark:text-white">
                                    {{ $r['username'] }}
                                    <span class="block text-xs font-normal text-gray-500">{{ $r['name'] }}</span>
                                </td>
                                <td class="py-3 font-mono text-xs text-blue-600 font-bold">{{ $r['upload_g'] }} GB</td>
                                <td class="py-3 font-mono text-xs text-indigo-600 font-bold">{{ $r['download_g'] }} GB</td>
                                <td class="py-3 font-mono text-sm font-black text-purple-600">{{ $r['total_g'] }} GB</td>
                                <td class="py-3"><span class="px-2 py-0.5 rounded text-xs bg-gray-100 dark:bg-gray-700">{{ $r['package'] }}</span></td>
                                <td class="py-3 text-xs text-gray-500">{{ $r['owner'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
