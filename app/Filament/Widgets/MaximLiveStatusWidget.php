<?php

namespace App\Filament\Widgets;

use App\Services\PanelDashboardService;
use Filament\Widgets\Widget;
use Illuminate\Contracts\View\View;

class MaximLiveStatusWidget extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 0;

    protected static string $view = 'filament.widgets.maxim-live-status-widget';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return PanelDashboardService::canView();
    }

    public function render(): View
    {
        return auth()->user()?->assignedPanelId() === 'zone'
            ? view('filament.widgets.reseller-dashboard-overview', $this->getViewData())
            : parent::render();
    }

    public function getViewData(): array
    {
        abort_unless(static::canView(), 403);

        $user = auth()->user();
        $service = app(PanelDashboardService::class);
        $now = now();
        $today = $now->toDateString();
        $month = [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()];
        $zone = $user->operatorZone();

        $subscribers = $service->subscribers($user)->toBase()
            ->selectRaw("COUNT(CASE WHEN status = 'active' AND NOT is_locked THEN 1 END) AS active_count")
            ->selectRaw("COUNT(CASE WHEN is_online AND status = 'active' AND NOT is_locked THEN 1 END) AS online_count")
            ->selectRaw('COUNT(CASE WHEN is_online THEN 1 END) AS online_total')
            ->selectRaw("COUNT(CASE WHEN is_online AND (is_locked OR status IN ('expired', 'disabled')) THEN 1 END) AS restricted_online")
            ->selectRaw('COUNT(CASE WHEN created_at >= ? THEN 1 END) AS new_count', [$now->copy()->subDays(7)])
            ->selectRaw('COUNT(CASE WHEN is_free THEN 1 END) AS free_count')
            ->selectRaw('COUNT(CASE WHEN is_free AND is_online THEN 1 END) AS free_online')
            ->selectRaw('COUNT(CASE WHEN NOT is_corporate AND balance < 0 THEN 1 END) AS due_count')
            ->selectRaw('SUM(CASE WHEN NOT is_corporate AND balance < 0 THEN -balance ELSE 0 END) AS home_due')
            ->first();

        $tickets = $service->tickets($user)->toBase()
            ->selectRaw("COUNT(*) AS total, COUNT(CASE WHEN status = 'open' THEN 1 END) AS open_count, COUNT(CASE WHEN status = 'closed' THEN 1 END) AS closed_count")->first();
        $sms = $service->smsLogs($user)->whereDate('created_at', $today)->toBase()
            ->selectRaw("COUNT(*) AS total, COUNT(CASE WHEN status = 'sent' THEN 1 END) AS sent_count")->first();

        $homePayments = $service->homePayments($user);
        $corpDue = (float) $service->corporateInvoices($user)->where('due_amount', '>', 0)->sum('due_amount');

        $overview = [
            'activeCount' => (int) $subscribers->active_count,
            'onlineCount' => (int) $subscribers->online_count,
            'newCount' => (int) $subscribers->new_count,
            'homeDue' => (float) $subscribers->home_due,
            'corpDue' => $corpDue,
            'openTickets' => (int) $tickets->open_count,
            'closedTickets' => (int) $tickets->closed_count,
            'totalTickets' => (int) $tickets->total,
            'smsSentToday' => (int) $sms->sent_count,
            'smsTotalToday' => (int) $sms->total,
            'todayCollection' => (float) (clone $homePayments)->whereDate('payment_date', $today)->sum('amount'),
            'monthCollection' => (float) $homePayments->whereBetween('payment_date', $month)->sum('amount'),
            'currentMonthName' => $now->format('F'),
        ];

        if ($user->assignedPanelId() === 'zone') {
            $overview['onlineCount'] = (int) $subscribers->online_total;

            return $overview;
        }

        $corporatePayments = $service->corporatePayments($user);
        $settlements = $service->settlements($user);

        return $overview + [
            'isZoneOperator' => $zone !== null,
            'restrictedOnline' => (int) $subscribers->restricted_online,
            'freeTotal' => (int) $subscribers->free_count,
            'freeOnline' => (int) $subscribers->free_online,
            'dueCustomers' => (int) $subscribers->due_count,
            'corpTodayCollection' => (float) (clone $corporatePayments)->whereDate('date', $today)->sum('amount'),
            'corpPaid' => (float) $corporatePayments->whereBetween('date', $month)->sum('amount'),
            'zoneTodayCollection' => (float) (clone $settlements)->whereDate('payment_date', $today)->sum('amount'),
            'zoneMonthCollection' => (float) $settlements->whereBetween('payment_date', $month)->sum('amount'),
            'zoneBalance' => (float) ($zone?->balance ?? 0),
            'zoneDue' => max(0, -(float) ($zone?->balance ?? 0)),
            'unauthorizedCount' => $service->unauthorizedCustomers($user)->count(),
        ];
    }
}
