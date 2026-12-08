<?php

namespace App\Filament\Pages;

use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\Subscriber;
use App\Services\PanelDashboardService;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;

class MisReportPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationGroup = 'DASHBOARD';

    protected static ?string $navigationLabel = 'MIS Report';

    protected static ?int $navigationSort = 3;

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

        return $user->hasZoneMenuLinkPermission('mis_report', $user->hasActionPermission('view_reports'));
    }

    public function getViewData(): array
    {
        $user = auth()->user();
        $isReseller = $user->assignedPanelId() === 'zone';
        $subscribers = $isReseller ? app(PanelDashboardService::class)->subscribers($user) : Subscriber::query();
        $subscriberIds = (clone $subscribers)->select('id');
        $scopeSubscribers = fn (Builder $query): Builder => $query->when($isReseller, fn (Builder $query) => $query->whereIn('subscribers.id', $subscriberIds));
        $month = [now()->startOfMonth(), now()->endOfMonth()];

        $totalCustomers = (clone $subscribers)->count();
        $activeCustomers = (clone $subscribers)->where('status', 'active')->count();
        $expiredCustomers = (clone $subscribers)->where('status', 'expired')->count();

        $monthlyBilled = (float) Invoice::query()
            ->when($isReseller, fn (Builder $query) => $query->whereIn('subscriber_id', $subscriberIds))
            ->whereBetween('created_at', $month)->sum('amount');
        $monthlyCollected = (float) Payment::query()
            ->when($isReseller, fn (Builder $query) => $query->whereIn('subscriber_id', $subscriberIds))
            ->whereBetween('payment_date', $month)->sum('amount');
        $arpu = $activeCustomers > 0 ? round($monthlyCollected / $activeCustomers, 2) : 0;

        $packageBreakdown = Package::withCount(['subscribers' => $scopeSubscribers])
            ->when($isReseller, fn (Builder $query) => $query->whereHas('subscribers', $scopeSubscribers))->get();
        $popBreakdown = Pop::withCount(['subscribers' => $scopeSubscribers])
            ->when($isReseller, fn (Builder $query) => $query->whereHas('subscribers', $scopeSubscribers))->get();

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
