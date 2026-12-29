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
    $homeDueUrl = DueReportPage::canAccess() ? DueReportPage::getUrl(panel: 'zone') : null;
    $corpDueUrl = CorporateInvoiceResource::canViewAny() ? CorporateInvoiceResource::getUrl(panel: 'zone') : null;
    $paymentsUrl = PaymentResource::canViewAny() ? PaymentResource::getUrl(panel: 'zone') : null;

    $counters = [
        ['Active Customers', 'heroicon-o-users', $number($activeCount), $active, '#4e9258'],
        ['New Users', 'heroicon-o-user-plus', $number($newCount), $new, '#0275d8'],
        ['SMS', 'heroicon-o-envelope', $number($smsSentToday).' of '.$number($smsTotalToday), $sms, '#f0ad4e'],
    ];

    $metrics = [
        ['User Status', '#28a745', [
            ['Active', $number($activeCount), null],
            ['Online', $number($onlineCount), null],
        ], $active],
        ['New Users', '#007bff', [
            ['Own/SDT', $number($newCount), null],
        ], $new],
        ['Collection [Home]', '#151b8d', [
            ['Today', $taka($todayCollection), null],
            [$currentMonthName, $taka($monthCollection), null],
        ], $paymentsUrl],
        ['Total Due', '#28b463', [
            ['Home', $taka($homeDue), $homeDueUrl],
            ['Corporate', $taka($corpDue), $corpDueUrl],
        ], $homeDueUrl],
        ['Open Tickets', '#3498db', [
            ['Open', $number($openTickets), null],
            ['Closed', $number($closedTickets), null],
        ], $tickets],
        ['SMS Sent', '#d4ac0d', [
            ['Today', $number($smsSentToday), null],
        ], $sms],
    ];
@endphp

<x-filament-widgets::widget class="signal-dashboard maxim-reseller-dashboard space-y-3">
    <style>
        .maxim-reseller-dashboard .maxim-reseller-top-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }

        .maxim-reseller-dashboard .maxim-reseller-kpi-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }

        .maxim-reseller-dashboard .maxim-reseller-due-link {
            color: #ffffff !important;
            text-decoration: underline;
            text-underline-offset: 2px;
        }

        .maxim-reseller-dashboard .maxim-reseller-due-link:hover {
            opacity: 0.9;
        }

        .maxim-reseller-dashboard .maxim-reseller-updated {
            text-align: right;
            font-size: 11.5px;
            color: #6c757d;
            margin-top: 2px;
        }

        @media (max-width: 960px) {
            .maxim-reseller-dashboard .maxim-reseller-top-grid,
            .maxim-reseller-dashboard .maxim-reseller-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .maxim-reseller-dashboard .maxim-reseller-top-grid,
            .maxim-reseller-dashboard .maxim-reseller-kpi-grid {
                grid-template-columns: minmax(0, 1fr);
            }
        }
    </style>

    {{-- Row 1: 3 maXim Outlined Top Counter Cards --}}
    <section class="maxim-reseller-top-grid" aria-label="Reseller summary counters">
        @foreach ($counters as [$label, $icon, $value, $url, $color])
            <{{ $url ? 'a' : 'div' }} @if ($url) href="{{ $url }}" @endif class="signal-dashboard-counter" style="--dashboard-card-color: {{ $color }}">
                <div>
                    <span class="signal-dashboard-counter-label">{{ $label }}</span>
                    <strong class="signal-dashboard-count">{{ $value }}</strong>
                </div>
                <x-filament::icon :icon="$icon" class="signal-dashboard-counter-icon" aria-hidden="true" />
            </{{ $url ? 'a' : 'div' }}>
        @endforeach
    </section>

    {{-- Rows 2 & 3: 6 maXim Solid Colored KPI Cards (3x2) --}}
    <section class="maxim-reseller-kpi-grid" aria-label="Reseller billing and service overview">
        @foreach ($metrics as [$label, $color, $rows, $url])
            <article class="signal-dashboard-card" style="--dashboard-card-color: {{ $color }}">
                <dl class="signal-dashboard-values">
                    @foreach ($rows as [$description, $value, $rowUrl])
                        <div>
                            <dt>
                                @if ($rowUrl)
                                    <a href="{{ $rowUrl }}" class="maxim-reseller-due-link">{{ $description }}</a>
                                @else
                                    {{ $description }}
                                @endif
                            </dt>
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

    <div class="maxim-reseller-updated">
        Last updated: {{ now(config('app.dashboard_timezone', 'Asia/Dhaka'))->format('d M Y, h:i A') }}
    </div>

    <div id="dashboard-reports" tabindex="-1" aria-label="Dashboard reports"></div>
</x-filament-widgets::widget>
