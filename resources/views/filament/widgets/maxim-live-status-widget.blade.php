@php
        use App\Filament\Pages\DueReportPage;
        use App\Filament\Pages\OnlineUsersPage;
        use App\Filament\Pages\UnauthorizedCustomersPage;
        use App\Filament\Resources\CorporateInvoiceResource;
        use App\Filament\Resources\PaymentResource;
        use App\Filament\Resources\SmsLogResource;
        use App\Filament\Resources\SubscriberResource;
        use App\Filament\Resources\TicketResource;
        use App\Filament\Resources\ZonePaymentResource;

        $panel = auth()->user()->assignedPanelId();
        $taka = fn (float $amount): string => '৳'.number_format($amount, 2);
        $subscribers = SubscriberResource::canViewAny() ? SubscriberResource::getUrl(panel: $panel) : null;
        $active = $subscribers ? SubscriberResource::getUrl(parameters: ['matrixFilter' => 'active_unlocked'], panel: $panel) : null;
        $new = $subscribers ? SubscriberResource::getUrl(parameters: ['matrixFilter' => 'recently_added'], panel: $panel) : null;
        $tickets = TicketResource::canViewAny()
            ? TicketResource::getUrl(parameters: ['tableFilters' => ['status' => ['value' => 'open']]], panel: $panel) : null;
        $sms = SmsLogResource::canViewAny() ? SmsLogResource::getUrl(panel: $panel) : null;

        $activity = [
            ['Active Customers', 'heroicon-o-users', ! $isZoneOperator ? number_format($activeMainCount).' / '.number_format($activeZoneCount) : number_format($activeCount), $active, '#4e9258'],
            ['New Users', 'heroicon-o-user-plus', number_format($newCount), $new, '#0275d8'],
            ['Open Tickets', 'heroicon-o-ticket', number_format($openTickets).' of '.number_format($totalTickets), $tickets, '#d9534f'],
            ['SMS Today', 'heroicon-o-envelope', number_format($smsSentToday).' of '.number_format($smsTotalToday), $sms, '#f0ad4e'],
        ];

        $metrics = [
            [! $isZoneOperator ? 'Online User [Main / Zone]' : 'User Status / Online Users', '#28a745', ! $isZoneOperator ? [
                ['Online (AC)', number_format($onlineMainAc).' / '.number_format($onlineZoneAc)],
                ['Online (E/D)', number_format($onlineMainEd).' / '.number_format($onlineZoneEd)],
            ] : [
                ['Online active', number_format($onlineCount)],
                ['Online (other statuses)', number_format($otherOnline)],
            ], OnlineUsersPage::canAccess() ? OnlineUsersPage::getUrl(panel: $panel) : null],
            ['Collection [Home]', '#007bff', [
                ['Today', $taka($todayCollection)],
                [$currentMonthName, $taka($monthCollection)],
            ], PaymentResource::canViewAny() ? PaymentResource::getUrl(panel: $panel) : null],
            ['Collection [Corp.]', '#151b8d', [
                ['Today', $taka($corpTodayCollection)],
                [$currentMonthName, $taka($corpPaid)],
                ...($corpPaidWithoutDatedReceipts > 0 ? [['Paid without dated receipt', $taka($corpPaidWithoutDatedReceipts)]] : []),
            ], CorporateInvoiceResource::canViewAny() ? CorporateInvoiceResource::getUrl(panel: $panel) : null],
            ['SMS Sent', '#d4ac0d', [
                ['Sent', number_format($smsSentToday)],
                ['Other statuses', number_format($smsTotalToday - $smsSentToday)],
            ], $sms],
            ['Total Due', '#28b463', [
                ['Home', $taka($homeDue)],
                ['Corporate', $taka($corpDue)],
            ], DueReportPage::canAccess() ? DueReportPage::getUrl(panel: $panel) : null],
            ['Collection [Zone/SDT]', '#3498db', $isZoneOperator ? [
                ['Paid to Main this month', $taka($zoneMonthCollection)],
                [$zoneBalance > 0 ? 'Credit with Main' : 'Due to Main', $taka($zoneBalance > 0 ? $zoneBalance : $zoneDue)],
            ] : [
                ['Received today', $taka($zoneTodayCollection)],
                ['Received in '.$currentMonthName, $taka($zoneMonthCollection)],
            ], ZonePaymentResource::canViewAny() ? ZonePaymentResource::getUrl(panel: $panel) : null],
            ['UnAuthorized Customers', '#690404', [
                ['Detected on panel routers', number_format($unauthorizedCount)],
            ], !$isZoneOperator && UnauthorizedCustomersPage::canAccess() ? UnauthorizedCustomersPage::getUrl(panel: $panel) : null],
            ['FREE Users (online/total)', '#f1c40f', [
                ['Online', number_format($freeOnline)],
                ['Total', number_format($freeTotal)],
            ], SubscriberResource::canViewAny()
                ? SubscriberResource::getUrl(parameters: ['matrixFilter' => 'free'], panel: $panel) : null],
        ];
@endphp

<x-filament-widgets::widget class="signal-dashboard space-y-3">
    <section class="signal-dashboard-grid" aria-label="Customer activity">
        @foreach ($activity as [$label, $icon, $value, $url, $color])
            <{{ $url ? 'a' : 'div' }} @if ($url) href="{{ $url }}" @endif class="signal-dashboard-counter" style="--dashboard-card-color: {{ $color }}">
                <div>
                    <span class="signal-dashboard-counter-label">{{ $label }}</span>
                    <strong class="signal-dashboard-count">{{ $value }}</strong>
                </div>
                <x-filament::icon :icon="$icon" class="signal-dashboard-counter-icon" aria-hidden="true" />
            </{{ $url ? 'a' : 'div' }}>
        @endforeach
    </section>

    <section class="signal-dashboard-grid" aria-label="Billing and service overview">
        @foreach ($metrics as [$label, $color, $rows, $url])
            <article class="signal-dashboard-card" style="--dashboard-card-color: {{ $color }}">
                <dl class="signal-dashboard-values">
                    @foreach ($rows as [$description, $value])
                        <div>
                            <dt>{{ $description }}</dt>
                            <dd>{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
                <h2 class="signal-dashboard-card-title">
                    <{{ $url ? 'a' : 'span' }} @if ($url) href="{{ $url }}" @endif>
                        {{ $label }}
                        @if ($url)
                            <x-filament::icon icon="heroicon-m-chevron-right" class="signal-dashboard-card-chevron" aria-hidden="true" />
                        @endif
                    </{{ $url ? 'a' : 'span' }}>
                </h2>
            </article>
        @endforeach
    </section>
</x-filament-widgets::widget>
