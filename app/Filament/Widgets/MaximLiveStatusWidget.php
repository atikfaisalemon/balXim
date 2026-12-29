<?php

namespace App\Filament\Widgets;

use App\Models\Subscriber;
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
        $now = $service->reportingNow();
        $today = $service->databaseRange($now->copy()->startOfDay(), $now->copy()->endOfDay());
        $month = $service->databaseRange($now->copy()->startOfMonth(), $now->copy()->endOfMonth());
        $zone = $user->operatorZone();

        $visibleCustomers = Subscriber::visibleTo($user);
        $subscribers = (clone $visibleCustomers)->toBase()
            ->selectRaw("COUNT(CASE WHEN status = 'active' AND NOT is_locked THEN 1 END) AS active_count")
            ->selectRaw("COUNT(CASE WHEN status = 'active' AND NOT is_locked AND zone_id IS NULL THEN 1 END) AS active_main_count")
            ->selectRaw("COUNT(CASE WHEN status = 'active' AND NOT is_locked AND zone_id IS NOT NULL THEN 1 END) AS active_zone_count")
            ->selectRaw("COUNT(CASE WHEN is_online AND status = 'active' AND NOT is_locked THEN 1 END) AS online_count")
            ->selectRaw("COUNT(CASE WHEN is_online AND status = 'active' AND NOT is_locked AND zone_id IS NULL THEN 1 END) AS online_main_ac")
            ->selectRaw("COUNT(CASE WHEN is_online AND status = 'active' AND NOT is_locked AND zone_id IS NOT NULL THEN 1 END) AS online_zone_ac")
            ->selectRaw("COUNT(CASE WHEN is_online AND (status != 'active' OR is_locked) AND zone_id IS NULL THEN 1 END) AS online_main_ed")
            ->selectRaw("COUNT(CASE WHEN is_online AND (status != 'active' OR is_locked) AND zone_id IS NOT NULL THEN 1 END) AS online_zone_ed")
            ->selectRaw('COUNT(CASE WHEN is_online THEN 1 END) AS online_total')
            ->selectRaw('COUNT(CASE WHEN created_at >= ? THEN 1 END) AS new_count', [now()->subDays(7)])
            ->first();

        $tickets = $service->tickets($user)->toBase()
            ->selectRaw("COUNT(*) AS total, COUNT(CASE WHEN status = 'open' THEN 1 END) AS open_count, COUNT(CASE WHEN status = 'closed' THEN 1 END) AS closed_count")->first();
        $sms = $service->smsLogs($user)->whereBetween('sent_at', $today)->toBase()
            ->selectRaw("COUNT(*) AS total, COUNT(CASE WHEN status = 'sent' THEN 1 END) AS sent_count")->first();

        $homePayments = $service->homePayments($user);
        $corpDue = (float) $service->corporateInvoices($user)->where('due_amount', '>', 0)->sum('due_amount');

        $overview = [
            'activeCount' => (int) $subscribers->active_count,
            'onlineCount' => (int) $subscribers->online_count,
            'newCount' => (int) $subscribers->new_count,
            'homeDue' => -(float) $service->homeSubscribers($user)->where('balance', '<', 0)->sum('balance'),
            'corpDue' => $corpDue,
            'openTickets' => (int) $tickets->open_count,
            'closedTickets' => (int) $tickets->closed_count,
            'totalTickets' => (int) $tickets->total,
            'smsSentToday' => (int) $sms->sent_count,
            'smsTotalToday' => (int) $sms->total,
            'todayCollection' => (float) (clone $homePayments)->whereBetween('payment_date', $today)->sum('amount'),
            'monthCollection' => (float) $homePayments->whereBetween('payment_date', $month)->sum('amount'),
            'currentMonthName' => $now->format('F'),
        ];

        if ($user->assignedPanelId() === 'zone') {
            $overview['onlineCount'] = (int) $subscribers->online_total;

            return $overview;
        }

        $corporatePayments = $service->corporatePayments($user);
        $settlements = $service->settlements($user);
        $freeCustomers = $visibleCustomers->freeForCustomerList()->toBase()
            ->selectRaw('COUNT(*) AS total, COUNT(CASE WHEN is_online THEN 1 END) AS online')->first();

        return $overview + [
            'isZoneOperator' => $zone !== null,
            'activeMainCount' => (int) $subscribers->active_main_count,
            'activeZoneCount' => (int) $subscribers->active_zone_count,
            'onlineMainAc' => (int) $subscribers->online_main_ac,
            'onlineZoneAc' => (int) $subscribers->online_zone_ac,
            'onlineMainEd' => (int) $subscribers->online_main_ed,
            'onlineZoneEd' => (int) $subscribers->online_zone_ed,
            'otherOnline' => (int) $subscribers->online_total - (int) $subscribers->online_count,
            'freeTotal' => (int) $freeCustomers->total,
            'freeOnline' => (int) $freeCustomers->online,
            'corpTodayCollection' => (float) (clone $corporatePayments)->whereBetween('date', $today)->sum('amount'),
            'corpPaid' => (float) $corporatePayments->whereBetween('date', $month)->sum('amount'),
            'corpPaidWithoutDatedReceipts' => $service->corporatePaidWithoutDatedReceipts($user),
            'zoneTodayCollection' => (float) (clone $settlements)->whereBetween('payment_date', $today)->sum('amount'),
            'zoneMonthCollection' => (float) $settlements->whereBetween('payment_date', $month)->sum('amount'),
            'zoneBalance' => (float) ($zone?->balance ?? 0),
            'zoneDue' => max(0, -(float) ($zone?->balance ?? 0)),
            'unauthorizedCount' => $service->unauthorizedCustomers($user)->count(),
        ];
    }
}
