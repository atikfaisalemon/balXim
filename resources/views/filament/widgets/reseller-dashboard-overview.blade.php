@php
    use App\Filament\Pages\DueReportPage;
    use App\Filament\Resources\CorporateInvoiceResource;
    use App\Filament\Resources\PaymentResource;
    use App\Filament\Resources\SmsLogResource;
    use App\Filament\Resources\SubscriberResource;
    use App\Filament\Resources\TicketResource;

    $taka = fn (float $amount): string => '৳'.number_format($amount, 2);
    $number = fn (int $value): string => number_format($value);
    $subscribers = SubscriberResource::canViewAny() ? SubscriberResource::getUrl(panel: 'zone') : null;
    $active = $subscribers ? SubscriberResource::getUrl(parameters: ['matrixFilter' => 'active_unlocked'], panel: 'zone') : null;
    $new = $subscribers ? SubscriberResource::getUrl(parameters: ['matrixFilter' => 'recently_added'], panel: 'zone') : null;
    $sms = SmsLogResource::canViewAny() ? SmsLogResource::getUrl(panel: 'zone') : null;
    $tickets = TicketResource::canViewAny()
        ? TicketResource::getUrl(parameters: ['tableFilters' => ['status' => ['value' => 'open']]], panel: 'zone') : null;
    $home = DueReportPage::canAccess() ? DueReportPage::getUrl(panel: 'zone') : null;
    $corporate = CorporateInvoiceResource::canViewAny() ? CorporateInvoiceResource::getUrl(panel: 'zone') : null;

    $counters = [
        ['Active Customers', 'heroicon-o-user-group', $number($activeCount), $active],
        ['New Users', 'heroicon-o-user-plus', $number($newCount), $new],
        ['SMS', 'heroicon-o-envelope', $number($smsSentToday).' of '.$number($smsTotalToday), $sms],
    ];

    $cards = [
        ['User Status', 'heroicon-o-signal', [
            ['Active', $number($activeCount)],
            ['Online', $number($onlineCount)],
        ], $active],
        ['New Users', 'heroicon-o-identification', [
            ['Own/SDT', $number($newCount)],
        ], $new],
        ['Collection [Home]', 'heroicon-o-banknotes', [
            ['Today', $taka($todayCollection)],
            [$currentMonthName, $taka($monthCollection)],
        ], PaymentResource::canViewAny() ? PaymentResource::getUrl(panel: 'zone') : null],
        ['Total Due', 'heroicon-o-receipt-percent', [
            ['Home', $taka($homeDue), $home],
            ['Corporate', $taka($corpDue), $corporate],
        ], null],
        ['Open Tickets', 'heroicon-o-ticket', [
            ['Open', $number($openTickets)],
            ['Closed', $number($closedTickets)],
        ], $tickets],
        ['SMS Sent', 'heroicon-o-chat-bubble-left-right', [
            ['Today', $number($smsSentToday)],
        ], $sms],
    ];
@endphp

<x-filament-widgets::widget class="reseller-dashboard">
    <section class="reseller-dashboard-counters" aria-label="Dashboard counters">
        @foreach ($counters as [$label, $icon, $value, $url])
            <{{ $url ? 'a' : 'div' }} @if ($url) href="{{ $url }}" @endif class="reseller-dashboard-counter flex items-center gap-3">
                <x-filament::icon :icon="$icon" class="reseller-dashboard-icon" aria-hidden="true" />
                <div>
                    <span class="reseller-dashboard-counter-label">{{ $label }}</span>
                    <strong class="reseller-dashboard-counter-value">{{ $value }}</strong>
                    @if ($icon === 'heroicon-o-envelope')
                        <progress class="reseller-dashboard-sms-progress" aria-label="SMS sent" value="{{ $smsSentToday }}" max="{{ max(1, $smsTotalToday) }}"></progress>
                    @endif
                </div>
                @if ($url)
                    <x-filament::icon icon="heroicon-m-arrow-up-right" class="reseller-dashboard-arrow" aria-hidden="true" />
                @endif
            </{{ $url ? 'a' : 'div' }}>
        @endforeach
    </section>

    <section class="reseller-dashboard-cards" aria-label="Dashboard status">
        @foreach ($cards as [$label, $icon, $rows, $url])
            <article class="reseller-dashboard-card">
                <h2>
                    <{{ $url ? 'a' : 'span' }} @if ($url) href="{{ $url }}" @endif class="reseller-dashboard-card-title flex items-center gap-3">
                        <x-filament::icon :icon="$icon" class="reseller-dashboard-icon" aria-hidden="true" />
                        {{ $label }}
                        @if ($url)
                            <x-filament::icon icon="heroicon-m-arrow-up-right" class="reseller-dashboard-arrow" aria-hidden="true" />
                        @endif
                    </{{ $url ? 'a' : 'span' }}>
                </h2>

                <dl class="reseller-dashboard-values">
                    @foreach ($rows as $row)
                        <div>
                            <dt>
                                @if ($row[2] ?? null)
                                    <a href="{{ $row[2] }}">{{ $row[0] }}</a>
                                @else
                                    {{ $row[0] }}
                                @endif
                            </dt>
                            <dd>{{ $row[1] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </article>
        @endforeach
    </section>

    <div id="dashboard-reports" tabindex="-1" aria-label="Dashboard reports"></div>
</x-filament-widgets::widget>
