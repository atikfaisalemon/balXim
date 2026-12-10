@use('App\Filament\Pages\DueReportPage')
@use('App\Filament\Pages\ZoneCustomerSummary')
@use('App\Filament\Resources\PaymentResource')
@use('App\Filament\Resources\SubscriberResource')

<x-filament-widgets::widget>
    <x-filament::section class="fi-zone-context-widget">
        {{-- Header Row: Zone Info & Zone Selector (for Super Admin) --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-gray-100 dark:border-gray-800 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-rose-500 to-rose-700 flex items-center justify-center text-white shadow-md">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-xl font-bold tracking-tight text-gray-900 dark:text-white">
                            {{ $zone?->name ?? 'Zone Dashboard' }}
                        </h2>
                        @if($zone?->sdt_id)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950 dark:text-rose-300 dark:border-rose-800">
                                SDT: {{ $zone->sdt_id }}
                            </span>
                        @endif
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950 dark:text-emerald-300">
                            ● {{ strtoupper($zone?->status ?? 'ACTIVE') }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Operator: <strong class="text-gray-700 dark:text-gray-300">{{ $zone?->contact_name ?? 'N/A' }}</strong>
                        @if($zone?->phone) &bull; 📞 {{ $zone->phone }} @endif
                        @if($zone?->thana) &bull; 📍 {{ $zone->thana }}, {{ $zone->district }} @endif
                        @if($zone?->account_manager_name) &bull; Manager: {{ $zone->account_manager_name }} @endif
                    </p>
                </div>
            </div>

        </div>

        {{-- Financial Highlights Row --}}
        <div class="zone-financial-grid">
            @if ($zone?->getSetting('hide_balance') !== 'YES')
                {{-- 1. Zone Balance with Signal Icon --}}
                <div class="zone-dashboard-metric rounded-lg border {{ $zoneBalance < 0 ? 'bg-red-50/50 border-red-200 dark:bg-red-950/20 dark:border-red-900' : 'bg-emerald-50/50 border-emerald-200 dark:bg-emerald-950/20 dark:border-emerald-900' }}">
                    <div class="text-xs font-semibold {{ $zoneBalance < 0 ? 'text-red-700 dark:text-red-400' : 'text-emerald-700 dark:text-emerald-400' }}">
                        Zone Balance (with Core)
                    </div>
                    <div class="text-lg font-bold mt-1 {{ $zoneBalance < 0 ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                        ৳ {{ number_format($zoneBalance, 2) }}
                    </div>
                    <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                        OD Limit: ৳ {{ number_format($overdraftLimit, 2) }}
                    </div>
                </div>
            @endif

            {{-- 2. Customer Outstanding Due --}}
            <div class="zone-dashboard-metric rounded-lg border bg-rose-50/40 border-rose-200 dark:bg-rose-950/20 dark:border-rose-900">
                <div class="text-xs font-semibold text-rose-700 dark:text-rose-400 flex items-center justify-between">
                    <span>Total Customer Due</span>
                    <span class="text-[10px] bg-rose-100 dark:bg-rose-900 text-rose-800 dark:text-rose-200 px-1.5 py-0.5 rounded font-bold">
                        {{ $dueStats['due_customer_count'] }} Cust
                    </span>
                </div>
                <div class="text-lg font-bold text-rose-700 dark:text-rose-300 mt-1">
                    ৳ {{ number_format($dueStats['total_due'], 2) }}
                </div>
                <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                    Receivables from this zone
                </div>
            </div>

            {{-- 3. This Month Collection --}}
            <div class="zone-dashboard-metric rounded-lg border bg-blue-50/40 border-blue-200 dark:bg-blue-950/20 dark:border-blue-900">
                <div class="text-xs font-semibold text-blue-700 dark:text-blue-400 flex items-center justify-between">
                    <span>Month Collection</span>
                    <span class="text-[10px] bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200 px-1.5 py-0.5 rounded font-bold">
                        {{ $paymentStats['month_payment_count'] }} Paid
                    </span>
                </div>
                <div class="text-lg font-bold text-blue-700 dark:text-blue-300 mt-1">
                    ৳ {{ number_format($paymentStats['month_collection'], 2) }}
                </div>
                <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                    Today: ৳ {{ number_format($paymentStats['today_collection'], 2) }}
                </div>
            </div>

            @if ($zone?->getSetting('hide_balance') !== 'YES')
                {{-- 4. Available Overdraft --}}
                <div class="zone-dashboard-metric rounded-lg border bg-amber-50/40 border-amber-200 dark:bg-amber-950/20 dark:border-amber-900">
                    <div class="text-xs font-semibold text-amber-700 dark:text-amber-400">
                        Available Overdraft Room
                    </div>
                    <div class="text-lg font-bold text-amber-700 dark:text-amber-300 mt-1">
                        ৳ {{ number_format(max(0, $availableOverdraft), 2) }}
                    </div>
                    <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                        Credit limit buffer
                    </div>
                </div>
            @endif

        </div>

        {{-- Action Shortcuts Bar --}}
        <div class="flex items-center gap-2 pt-2 flex-wrap text-xs">
            <span class="text-gray-500 font-medium">Quick actions</span>

            @if (PaymentResource::canCreate())
                <x-filament::button tag="a" :href="route('filament.zone.resources.payments.create')" color="success" icon="heroicon-m-plus" size="sm">
                    Receive Customer Payment
                </x-filament::button>
            @endif

            @if (SubscriberResource::canCreate())
                <x-filament::button tag="a" :href="route('filament.zone.resources.subscribers.create')" color="primary" icon="heroicon-m-user-plus" size="sm">
                    Add Customer
                </x-filament::button>
            @endif

            @if (DueReportPage::canAccess())
                <x-filament::button tag="a" :href="route('filament.zone.pages.due-report-page')" color="danger" icon="heroicon-m-exclamation-triangle" size="sm">
                    Due Report
                </x-filament::button>
            @else
                <x-filament::button tag="a" href="#zone-outstanding-dues" color="danger" icon="heroicon-m-exclamation-triangle" size="sm">
                    Outstanding Dues
                </x-filament::button>
            @endif

            @if (PaymentResource::canViewAny())
                <x-filament::button tag="a" :href="route('filament.zone.resources.payments.index')" color="gray" icon="heroicon-m-banknotes" size="sm">
                    All Payment Receipts
                </x-filament::button>
            @endif

            @if (ZoneCustomerSummary::canAccess())
                <x-filament::button tag="a" :href="route('filament.zone.pages.zone-customer-summary')" color="gray" icon="heroicon-m-chart-bar" size="sm">
                    Zone Customer Summary
                </x-filament::button>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
