<div class="text-xs font-sans max-w-md mx-auto bg-white dark:bg-gray-900 rounded shadow-md overflow-hidden">
    <!-- Header -->
    <div class="bg-cyan-600 text-white font-bold py-2 px-3 text-sm flex justify-between items-center">
        <span><i class="fa fa-eye mr-1.5"></i> View Operator Password</span>
        <span class="text-xs font-normal opacity-85">#{{ $zone->sdt_id }}</span>
    </div>

    <!-- Table matching maXim vresellerpass -->
    <table class="w-full border-collapse text-xs">
        <tbody>
            <tr class="bg-[#FFFFCC] dark:bg-amber-950/40 border-b border-gray-200 dark:border-gray-700">
                <td class="w-2/5 p-2.5 text-right font-bold text-gray-800 dark:text-gray-200">* Name:</td>
                <td class="p-2.5 text-gray-900 dark:text-gray-100 font-semibold">{{ $zone->name }}</td>
            </tr>
            <tr class="bg-[#FFFFCC] dark:bg-amber-950/40 border-b border-gray-200 dark:border-gray-700">
                <td class="p-2.5 text-right font-bold text-gray-800 dark:text-gray-200">Email:</td>
                <td class="p-2.5 text-gray-900 dark:text-gray-100">{{ $zone->email ?: 'N/A' }}</td>
            </tr>
            <tr class="bg-[#FFFFCC] dark:bg-amber-950/40 border-b border-gray-200 dark:border-gray-700">
                <td class="p-2.5 text-right font-bold text-gray-800 dark:text-gray-200">Mobile 1:</td>
                <td class="p-2.5 text-gray-900 dark:text-gray-100">{{ $zone->phone ?: 'N/A' }}</td>
            </tr>

            <!-- Divider -->
            <tr class="bg-[#A9E2F3] dark:bg-cyan-950/60 h-2">
                <td colspan="2"></td>
            </tr>

            <!-- Credentials -->
            <tr class="bg-[#FAFAFA] dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                <td class="p-2.5 text-right font-bold text-gray-800 dark:text-gray-200">* Login Id:</td>
                <td class="p-2.5 font-bold text-blue-700 dark:text-blue-400 text-sm tracking-wide">{{ $zone->login_username }}</td>
            </tr>

            <tr class="bg-[#F0F0F0] dark:bg-gray-800/80 border-b border-gray-200 dark:border-gray-700">
                <td class="p-2.5 text-right font-bold text-gray-800 dark:text-gray-200">* Password:</td>
                <td class="p-2.5">
                    <span class="font-mono font-bold text-sm bg-amber-100 dark:bg-amber-900/60 text-amber-900 dark:text-amber-200 px-2 py-0.5 rounded border border-amber-300 dark:border-amber-700">
                        {{ $zone->plain_password_hint ?: 'Hashed (Reset if needed)' }}
                    </span>
                </td>
            </tr>

            <!-- Audit Notice -->
            <tr class="bg-[#A9E2F3] dark:bg-cyan-950/60">
                <td colspan="2" class="p-3 text-center">
                    <font color="red" class="font-bold text-xs tracking-wide">
                        <i class="fa fa-shield-alt mr-1"></i> NOTE: Password view by you will be recorded for Audit !!
                    </font>
                </td>
            </tr>
        </tbody>
    </table>
</div>
