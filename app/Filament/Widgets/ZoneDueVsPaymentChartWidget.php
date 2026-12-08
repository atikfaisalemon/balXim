<?php

namespace App\Filament\Widgets;

use App\Models\Payment;
use App\Services\ZoneDashboardService;
use Filament\Widgets\Widget;

class ZoneDueVsPaymentChartWidget extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = -3;

    protected static string $view = 'filament.widgets.zone-due-vs-payment-chart-widget';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return app(ZoneDashboardService::class)->getActiveZone() !== null;
    }

    public function getViewData(): array
    {
        $service = app(ZoneDashboardService::class);
        $zone = $service->getActiveZone();

        $dueStats = $service->getCustomerDueStats();
        $paymentStats = $service->getCustomerPaymentStats();
        $statusStats = $service->getCustomerStatusStats();

        // Payment methods breakdown for this zone
        $subscriberIds = $service->getSubscribersQuery()->select('id');
        $methodsRaw = Payment::whereIn('subscriber_id', $subscriberIds)
            ->whereMonth('payment_date', now()->month)
            ->whereYear('payment_date', now()->year)
            ->selectRaw('payment_method, sum(amount) as total_amount, count(*) as count')
            ->groupBy('payment_method')
            ->get();

        $methodBreakdown = [];
        foreach ($methodsRaw as $row) {
            $methodBreakdown[$row->payment_method] = [
                'amount' => (float) $row->total_amount,
                'count' => (int) $row->count,
            ];
        }

        $totalCash = $methodBreakdown['cash']['amount'] ?? 0.0;
        $totalDigital = ($methodBreakdown['bkash']['amount'] ?? 0.0)
            + ($methodBreakdown['nagad']['amount'] ?? 0.0)
            + ($methodBreakdown['rocket']['amount'] ?? 0.0)
            + ($methodBreakdown['bank']['amount'] ?? 0.0);

        return [
            'zone' => $zone,
            'dueStats' => $dueStats,
            'paymentStats' => $paymentStats,
            'statusStats' => $statusStats,
            'methodBreakdown' => $methodBreakdown,
            'totalCash' => $totalCash,
            'totalDigital' => $totalDigital,
        ];
    }
}
