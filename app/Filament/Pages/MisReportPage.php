<?php

namespace App\Filament\Pages;

use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\Subscriber;
use Filament\Pages\Page;

class MisReportPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationGroup = 'DASHBOARD';

    protected static ?string $navigationLabel = 'MIS Report';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.mis-report-page';

    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if ($user->isMainPop()) {
            return true;
        }

        return $user->hasMenuPermission('dashboard') || $user->hasMenuPermission('reports') || $user->hasActionPermission('view_reports');
    }

    public function getViewData(): array
    {
        $totalCustomers = Subscriber::count();
        $activeCustomers = Subscriber::where('status', 'active')->count();
        $expiredCustomers = Subscriber::where('status', 'expired')->count();

        $monthlyBilled = (float) Invoice::whereMonth('created_at', now()->month)->sum('amount');
        $monthlyCollected = (float) Payment::whereMonth('payment_date', now()->month)->sum('amount');
        $arpu = $activeCustomers > 0 ? round($monthlyCollected / $activeCustomers, 2) : 0;

        $packageBreakdown = Package::withCount('subscribers')->get();
        $popBreakdown = Pop::withCount('subscribers')->get();

        return [
            'totalCustomers' => $totalCustomers,
            'activeCustomers' => $activeCustomers,
            'expiredCustomers' => $expiredCustomers,
            'monthlyBilled' => $monthlyBilled,
            'monthlyCollected' => $monthlyCollected,
            'arpu' => $arpu,
            'packageBreakdown' => $packageBreakdown,
            'popBreakdown' => $popBreakdown,
        ];
    }
}
