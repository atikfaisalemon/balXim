<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\DueReportPage;
use App\Filament\Resources\InvoiceResource;
use App\Filament\Resources\PaymentResource;
use App\Filament\Resources\SubscriberResource;
use App\Services\ZoneDashboardService;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ZoneStatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = -4;

    protected static ?string $pollingInterval = '15s';

    public static function canView(): bool
    {
        return app(ZoneDashboardService::class)->getActiveZone() !== null;
    }

    protected function getStats(): array
    {
        $service = app(ZoneDashboardService::class);

        $dueStats = $service->getCustomerDueStats();
        $paymentStats = $service->getCustomerPaymentStats();
        $statusStats = $service->getCustomerStatusStats();

        return [
            Stat::make('Total Customer Due', '৳'.number_format($dueStats['total_due'], 2))
                ->description("👉 {$dueStats['due_customer_count']} customer(s) with due")
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($dueStats['total_due'] > 0 ? 'danger' : 'success')
                ->url(DueReportPage::canAccess() ? route('filament.zone.pages.due-report-page') : '#zone-outstanding-dues'),

            Stat::make('This Month Collection', '৳'.number_format($paymentStats['month_collection'], 2))
                ->description("👉 {$paymentStats['month_payment_count']} payment receipt(s)")
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success')
                ->url(PaymentResource::canViewAny() ? route('filament.zone.resources.payments.index') : null),

            Stat::make("Today's Collection", '৳'.number_format($paymentStats['today_collection'], 2))
                ->description("👉 {$paymentStats['today_payment_count']} payment(s) today")
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('info')
                ->url(PaymentResource::canViewAny() ? route('filament.zone.resources.payments.index') : null),

            Stat::make('Pending Unpaid Invoices', '৳'.number_format($dueStats['unpaid_invoices_amount'], 2))
                ->description("👉 {$dueStats['unpaid_invoices_count']} unpaid invoice(s)")
                ->descriptionIcon('heroicon-m-document-text')
                ->color($dueStats['unpaid_invoices_amount'] > 0 ? 'warning' : 'success')
                ->url(InvoiceResource::canViewAny() ? route('filament.zone.resources.invoices.index', ['tableFilters' => ['status' => ['value' => 'unpaid']]]) : null),

            Stat::make('Monthly Billing Target', '৳'.number_format($paymentStats['expected_monthly_billing'], 2))
                ->description($paymentStats['expected_monthly_billing'] > 0
                    ? "Recovery rate: {$paymentStats['collection_rate']}% of billed"
                    : 'No monthly billing target')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('primary'),

            Stat::make('Active Zone Subscribers', $statusStats['active'])
                ->description("{$statusStats['expiring_soon']} expiring soon, {$statusStats['expired']} expired")
                ->descriptionIcon('heroicon-m-user-group')
                ->color('success')
                ->url(SubscriberResource::canViewAny() ? route('filament.zone.resources.subscribers.index', ['tableFilters' => ['status' => ['value' => 'active']]]) : null),
        ];
    }
}
