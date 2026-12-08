<?php

namespace App\Filament\Widgets;

use App\Services\ZoneDashboardService;
use Filament\Widgets\Widget;

class ZoneContextWidget extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = -5;

    protected static string $view = 'filament.widgets.zone-context-widget';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return app(ZoneDashboardService::class)->getActiveZone() !== null;
    }

    public function getViewData(): array
    {
        $service = app(ZoneDashboardService::class);
        $zone = $service->getActiveZone();

        $zoneBalance = $zone ? (float) $zone->balance : 0.0;
        $overdraftLimit = $zone?->effectiveOverdraftLimit() ?? 0.0;
        $availableOverdraft = $overdraftLimit + $zoneBalance;

        $dueStats = $service->getCustomerDueStats();
        $paymentStats = $service->getCustomerPaymentStats();

        return [
            'zone' => $zone,
            'zoneBalance' => $zoneBalance,
            'overdraftLimit' => $overdraftLimit,
            'availableOverdraft' => $availableOverdraft,
            'dueStats' => $dueStats,
            'paymentStats' => $paymentStats,
        ];
    }
}
