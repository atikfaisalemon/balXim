<?php

namespace App\Filament\Pages;

use App\Models\SmsLog;
use App\Models\SmsProvider;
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

        return ($user?->isMainPop() || $user?->hasMenuPermission('sms')) ?? false;
    }

    public function getViewData(): array
    {
        $totalSent = SmsLog::where('status', 'sent')->count();
        $totalFailed = SmsLog::where('status', 'failed')->count();
        $totalSms = $totalSent + $totalFailed;
        $deliveryRate = $totalSms > 0 ? round(($totalSent / $totalSms) * 100, 1) : 100.0;

        $todaySent = SmsLog::whereDate('sent_at', today())->where('status', 'sent')->count();
        $monthSent = SmsLog::whereMonth('sent_at', now()->month)->whereYear('sent_at', now()->year)->where('status', 'sent')->count();

        $providers = SmsProvider::all();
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
