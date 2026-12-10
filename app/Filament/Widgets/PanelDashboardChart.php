<?php

namespace App\Filament\Widgets;

use App\Models\Invoice;
use App\Models\Subscriber;
use App\Services\PanelDashboardService;
use Filament\Widgets\ChartWidget;
use Livewire\Attributes\Locked;

class PanelDashboardChart extends ChartWidget
{
    private const REPORTS = [
        'users' => ['Active & Online Users', 'Current counts and last recorded logouts in the past hour', 'bar'],
        'revenue' => ['Revenue & Collection', 'Invoices issued and receipts recorded this month (BDT)', 'bar'],
        'sms' => ['SMS Activity', 'Daily log entries over the past seven days', 'line'],
        'tickets' => ['Ticket Report', 'Current status of all tickets', 'bar'],
        'disconnects' => ['Disconnect Analysis (last 1 hour)', 'Recorded subscriber logouts by 15-minute period', 'bar'],
    ];

    protected static ?string $maxHeight = '240px';

    protected static string $color = 'gray';

    protected static ?string $pollingInterval = null;

    protected static ?array $options = [
        'scales' => ['y' => ['beginAtZero' => true]],
    ];

    #[Locked]
    public string $report = 'users';

    public static function canView(): bool
    {
        return PanelDashboardService::canView();
    }

    public function getHeading(): string
    {
        if (auth()->user()?->assignedPanelId() === 'zone') {
            return match ($this->report) {
                'revenue' => 'Revenue & Collection Report',
                'sms' => 'Average SMS Sending Report',
                default => self::REPORTS[$this->report][0],
            };
        }

        return self::REPORTS[$this->report][0];
    }

    public function getDescription(): string
    {
        if ($this->report === 'sms' && auth()->user()?->assignedPanelId() === 'zone') {
            return 'Daily SMS sent and the seven-day average';
        }

        return self::REPORTS[$this->report][1];
    }

    protected function getType(): string
    {
        return self::REPORTS[$this->report][2];
    }

    protected function getData(): array
    {
        abort_unless(static::canView(), 403);

        return match ($this->report) {
            'users' => $this->userCounts(),
            'revenue' => $this->revenue(),
            'sms' => $this->smsActivity(),
            'tickets' => $this->ticketCounts(),
            'disconnects' => $this->disconnectCounts(),
        };
    }

    private function disconnectCounts(): array
    {
        $end = now();
        $counts = app(PanelDashboardService::class)->subscribers(auth()->user())->toBase();
        $labels = [];

        for ($minutes = 60; $minutes > 0; $minutes -= 15) {
            $start = $end->copy()->subMinutes($minutes);
            $segmentEnd = $start->copy()->addMinutes(15);
            $column = 'period_'.$minutes;
            $labels[$column] = $start->format('H:i').'–'.$segmentEnd->format('H:i');
            $counts->selectRaw("COUNT(CASE WHEN last_logout > ? AND last_logout <= ? THEN 1 END) AS {$column}", [$start, $segmentEnd]);
        }

        $totals = (array) $counts->first();

        return [
            'labels' => array_values($labels),
            'datasets' => [[
                'label' => 'Disconnects',
                'data' => array_map(fn (string $column): int => (int) $totals[$column], array_keys($labels)),
                'backgroundColor' => '#0f766e',
            ]],
        ];
    }

    private function userCounts(): array
    {
        $counts = Subscriber::visibleTo(auth()->user())->toBase()
            ->selectRaw("COUNT(CASE WHEN status = 'active' AND NOT is_locked THEN 1 END) AS active_count")
            ->selectRaw('COUNT(CASE WHEN is_online THEN 1 END) AS online_count')
            ->selectRaw('COUNT(CASE WHEN last_logout BETWEEN ? AND ? THEN 1 END) AS recent_logouts', [now()->subHour(), now()])
            ->first();

        return [
            'labels' => ['Active', 'Online', 'Recent logouts'],
            'datasets' => [
                [
                    'label' => 'Customers',
                    'data' => [(int) $counts->active_count, (int) $counts->online_count, (int) $counts->recent_logouts],
                    'backgroundColor' => ['#0e7490', '#6366f1', '#a16207'],
                ],
            ],
        ];
    }

    private function revenue(): array
    {
        $service = app(PanelDashboardService::class);
        $now = $service->reportingNow();
        $month = $service->databaseRange($now->copy()->startOfMonth(), $now->copy()->endOfMonth());
        $user = auth()->user();
        $homeBilled = Invoice::whereIn('subscriber_id', $service->homeSubscribers($user)->select('id'))
            ->whereBetween('created_at', $month)->sum('amount');
        $homeCollected = $service->homePayments($user)->whereBetween('payment_date', $month)->sum('amount');
        $corporateBilled = $service->corporateInvoices($user)->whereBetween('created_at', $month)->sum('total_amount');
        $corporateCollected = $service->corporatePayments($user)->whereBetween('date', $month)->sum('amount');

        return [
            'labels' => ['Home', 'Corporate'],
            'datasets' => [
                ['label' => 'Billed', 'data' => [(float) $homeBilled, (float) $corporateBilled], 'backgroundColor' => '#6366f1'],
                ['label' => 'Collected', 'data' => [(float) $homeCollected, (float) $corporateCollected], 'backgroundColor' => '#0f766e'],
            ],
        ];
    }

    private function smsActivity(): array
    {
        $service = app(PanelDashboardService::class);
        $today = $service->reportingNow()->startOfDay();
        $start = $today->copy()->subDays(6);
        $dailyCounts = $service->smsLogs(auth()->user())->toBase()
            ->whereBetween('sent_at', $service->databaseRange($start, $today->copy()->endOfDay()));

        $labels = [];
        for ($offset = 0; $offset < 7; $offset++) {
            $day = $start->copy()->addDays($offset);
            $range = $service->databaseRange($day, $day->copy()->endOfDay());
            $dailyCounts->selectRaw("COUNT(CASE WHEN status = ? AND sent_at BETWEEN ? AND ? THEN 1 END) AS sent_{$offset}", ['sent', ...$range])
                ->selectRaw("COUNT(CASE WHEN status = ? AND sent_at BETWEEN ? AND ? THEN 1 END) AS failed_{$offset}", ['failed', ...$range]);
            $labels[] = $day->format('d M');
        }

        $totals = (array) $dailyCounts->first();
        $sent = array_map(fn (int $offset): int => (int) $totals["sent_{$offset}"], array_keys($labels));
        $failed = array_map(fn (int $offset): int => (int) $totals["failed_{$offset}"], array_keys($labels));

        $sentDataset = ['label' => 'Sent', 'data' => $sent, 'borderColor' => '#0f766e', 'backgroundColor' => '#0f766e'];
        $comparison = auth()->user()?->assignedPanelId() === 'zone'
            ? ['label' => 'Daily average', 'data' => array_fill(0, count($sent), round(array_sum($sent) / count($sent), 2)), 'borderColor' => '#6366f1', 'backgroundColor' => '#6366f1', 'borderDash' => [5, 5]]
            : ['label' => 'Failed', 'data' => $failed, 'borderColor' => '#be123c', 'backgroundColor' => '#be123c'];

        return [
            'labels' => $labels,
            'datasets' => [$sentDataset, $comparison],
        ];
    }

    private function ticketCounts(): array
    {
        $counts = app(PanelDashboardService::class)->tickets(auth()->user())->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')->toBase()->pluck('total', 'status');

        return [
            'labels' => ['Open', 'In Progress', 'Resolved', 'Closed'],
            'datasets' => [
                [
                    'label' => 'Tickets',
                    'data' => [(int) $counts->get('open'), (int) $counts->get('in_progress'), (int) $counts->get('resolved'), (int) $counts->get('closed')],
                    'backgroundColor' => ['#a16207', '#4f46e5', '#0e7490', '#475569'],
                ],
            ],
        ];
    }
}
