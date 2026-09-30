<x-filament-panels::page>
    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm flex items-center justify-between">
            <div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">POP Manager Collection Summary</h3>
                <p class="text-xs text-gray-500">Breakdown of collections by POP Manager and individual cash/bank collectors.</p>
            </div>
            <div class="text-right">
                <span class="text-xs text-gray-500 uppercase">Total Collected</span>
                <p class="text-2xl font-black text-emerald-600">৳ {{ number_format($grandTotal, 2) }}</p>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b dark:border-gray-700 text-gray-500 text-xs">
                            <th class="pb-3 font-semibold">POP Manager</th>
                            <th class="pb-3 font-semibold">POP Name</th>
                            <th class="pb-3 font-semibold">Received By</th>
                            <th class="pb-3 font-semibold text-right">Amount (BDT)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        @forelse($rows as $row)
                            <tr>
                                <td class="py-3 font-medium text-gray-900 dark:text-white">{{ $row['manager'] }}</td>
                                <td class="py-3 font-semibold text-indigo-600">{{ $row['pop'] }}</td>
                                <td class="py-3">{{ $row['received_by'] }}</td>
                                <td class="py-3 text-right font-bold text-emerald-600">৳ {{ number_format($row['amount'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-4 text-center text-gray-400">No collections recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 dark:border-gray-600 font-black">
                            <td colspan="3" class="pt-4 text-right">Grand Total:</td>
                            <td class="pt-4 text-right text-emerald-600 text-base">৳ {{ number_format($grandTotal, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
