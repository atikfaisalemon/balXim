<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\InvoiceResource;
use App\Filament\Resources\PaymentResource;
use App\Filament\Resources\RouterResource;
use App\Filament\Resources\SubscriberResource;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Router;
use App\Models\Subscriber;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class IspOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        if (Filament::getCurrentPanel()?->getId() === 'zone' || request()->is('zone*')) {
            return false;
        }

        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if ($user->isMainPop()) {
            return true;
        }

        return $user->hasMenuPermission('dashboard') || $user->hasActionPermission('view_reports');
    }

    protected function getStats(): array
    {
        $activeCount = Subscriber::where('status', 'active')->count();
        $expiringSoonCount = Subscriber::where('status', 'active')
            ->where('expiry_date', '<=', now()->addDays(3))
            ->where('expiry_date', '>=', now())
            ->count();
        $expiredCount = Subscriber::where('status', 'expired')->count();
        $routerCount = Router::where('is_active', true)->count();

        $monthlyCollection = (float) Payment::whereMonth('payment_date', now()->month)
            ->whereYear('payment_date', now()->year)
            ->sum('amount');

        $pendingDues = (float) Invoice::where('status', 'unpaid')->sum('amount');

        return [
            Stat::make('Active Subscribers', $activeCount)
                ->description('👉 Click to view active list')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success')
                ->url(SubscriberResource::getUrl('index', ['tableFilters' => ['status' => ['value' => 'active']]])),

            Stat::make('Expiring in ≤ 3 Days', $expiringSoonCount)
                ->description('👉 Click to view due accounts')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('warning')
                ->url(SubscriberResource::getUrl('index', ['tableFilters' => ['expiring_soon' => ['isActive' => true]]])),

            Stat::make('Expired / Cut-off', $expiredCount)
                ->description('👉 Click to view disconnected')
                ->descriptionIcon('heroicon-m-no-symbol')
                ->color('danger')
                ->url(SubscriberResource::getUrl('index', ['tableFilters' => ['status' => ['value' => 'expired']]])),

            Stat::make('This Month Collection', '৳'.number_format($monthlyCollection, 2))
                ->description('👉 Click to view payment receipts')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success')
                ->url(PaymentResource::getUrl('index')),

            Stat::make('Pending Unpaid Dues', '৳'.number_format($pendingDues, 2))
                ->description('👉 Click to view unpaid invoices')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('danger')
                ->url(InvoiceResource::getUrl('index', ['tableFilters' => ['status' => ['value' => 'unpaid']]])),

            Stat::make('Active BRAS Routers', $routerCount)
                ->description('👉 Click to view router gateways')
                ->descriptionIcon('heroicon-m-server-stack')
                ->color('info')
                ->url(RouterResource::getUrl('index')),
        ];
    }
}
