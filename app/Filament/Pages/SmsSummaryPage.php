<?php

namespace App\Filament\Pages;

use App\Models\SmsProvider;
use App\Services\PanelDashboardService;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class SmsSummaryPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?string $navigationGroup = 'SMS';

    protected static ?string $navigationLabel = 'Summary Report';

    protected static ?int $navigationSort = 6;

    protected static string $view = 'filament.pages.sms-summary-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user?->hasZoneMenuLinkPermission('sms_summary') ?? false;
    }

    public function getViewData(): array
    {
        $user = Auth::user();
        $dashboard = app(PanelDashboardService::class);
        $logs = $dashboard->smsLogs($user);
        $totalSent = (clone $logs)->where('status', 'sent')->count();
        $totalFailed = (clone $logs)->where('status', 'failed')->count();
        $totalSms = $totalSent + $totalFailed;
        $deliveryRate = $totalSms > 0 ? round(($totalSent / $totalSms) * 100, 1) : 100.0;

        $now = $dashboard->reportingNow();
        $todayRange = $dashboard->databaseRange($now->copy()->startOfDay(), $now->copy()->endOfDay());
        $monthRange = $dashboard->databaseRange($now->copy()->startOfMonth(), $now->copy()->endOfMonth());

        $todaySent = (clone $logs)->whereBetween('sent_at', $todayRange)->where('status', 'sent')->count();
        $monthSent = (clone $logs)->whereBetween('sent_at', $monthRange)->where('status', 'sent')->count();

        $providers = $user->isMainPop() ? SmsProvider::all() : collect();
        $totalBalance = $providers->sum('balance');

        return [
            'totalSent' => $totalSent,
            'totalFailed' => $totalFailed,
            'deliveryRate' => $deliveryRate,
            'todaySent' => $todaySent,
            'monthSent' => $monthSent,
            'totalBalance' => $totalBalance,
            'providers' => $providers,
        ];
    }
}
