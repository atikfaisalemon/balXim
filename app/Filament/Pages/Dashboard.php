<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\MaximLiveStatusWidget;
use App\Filament\Widgets\PanelDashboardChart;
use App\Filament\Widgets\ZoneCustomerDueTableWidget;
use App\Filament\Widgets\ZoneRecentPaymentsTableWidget;
use App\Services\ZoneDashboardService;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static ?string $navigationGroup = 'DASHBOARD';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?int $navigationSort = 1;

    public function getTitle(): string|Htmlable
    {
        if (Filament::getCurrentPanel()?->getId() === 'zone') {
            $zone = app(ZoneDashboardService::class)->getActiveZone();

            return $zone ? "{$zone->name} Dashboard" : 'Zone Dashboard';
        }

        return 'Signal Icon Dashboard';
    }

    public static function shouldRegisterNavigation(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return $user->managedZone !== null || $user->hasZoneMenuLinkPermission('dashboard_page');
    }

    public function getWidgets(): array
    {
        $user = Auth::user();
        if ($user && ! $user->managedZone && ! $user->hasZoneMenuLinkPermission('dashboard_page')) {
            return [];
        }

        if (Filament::getCurrentPanel()?->getId() === 'zone') {
            return [
                MaximLiveStatusWidget::class,
                PanelDashboardChart::make(['report' => 'tickets']),
                PanelDashboardChart::make(['report' => 'disconnects']),
                PanelDashboardChart::make(['report' => 'revenue']),
                PanelDashboardChart::make(['report' => 'sms']),
            ];
        }

        return [
            MaximLiveStatusWidget::class,
            PanelDashboardChart::make(['report' => 'users']),
            PanelDashboardChart::make(['report' => 'revenue']),
            PanelDashboardChart::make(['report' => 'sms']),
            PanelDashboardChart::make(['report' => 'tickets']),
            ZoneCustomerDueTableWidget::class,
            ZoneRecentPaymentsTableWidget::class,
        ];
    }

    public static function getNavigationItems(): array
    {
        $items = parent::getNavigationItems();

        if (Filament::getCurrentPanel()?->getId() === 'zone') {
            $items[] = NavigationItem::make('Chart & Report')
                ->group(static::getNavigationGroup())
                ->icon('heroicon-o-chart-pie')
                ->sort(7)
                ->url(static::getUrl().'#dashboard-reports');
        }

        return $items;
    }

    public function getColumns(): int|string|array
    {
        return 2;
    }
}
