<?php

namespace App\Filament\Pages;

use App\Models\Pop;
use App\Models\Subscriber;
use App\Models\Zone;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class CustomerAnalyticsPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-pie';

    protected static ?string $navigationGroup = 'HOME / SOHO';

    protected static ?string $navigationLabel = 'Customer Analytics';

    protected static ?string $title = 'Customer Analytics & POP Breakdown';

    protected static ?int $navigationSort = 11;

    protected static string $view = 'filament.pages.customer-analytics-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('reports') || $user?->hasActionPermission('view_reports')) ?? false;
    }

    public function getViewData(): array
    {
        $user = Auth::user();
        $isMainPop = $user?->isMainPop() ?? true;

        $subQuery = Subscriber::query();
        if (! $isMainPop) {
            $subQuery->where('pop_id', $user->pop_id);
        }

        $activeCount = (clone $subQuery)->where('status', 'active')->where('is_locked', false)->count();
        $inactiveCount = (clone $subQuery)->where(function ($q) {
            $q->where('status', '!=', 'active')->orWhere('expiry_date', '<', now());
        })->count();
        $newCount = (clone $subQuery)->where('created_at', '>=', now()->startOfMonth())->count();
        $unauthCount = (clone $subQuery)->where('is_locked', true)->count();
        $totalDue = abs((clone $subQuery)->where('balance', '<', 0)->sum('balance'));

        // POP breakdown
        $popQuery = Pop::query()->withCount([
            'subscribers as total_count',
            'subscribers as active_count' => fn (Builder $q) => $q->where('status', 'active')->where('is_locked', false),
            'subscribers as inactive_count' => fn (Builder $q) => $q->where('status', '!=', 'active')->orWhere('expiry_date', '<', now()),
            'subscribers as locked_count' => fn (Builder $q) => $q->where('is_locked', true),
            'subscribers as new_count' => fn (Builder $q) => $q->where('created_at', '>=', now()->startOfMonth()),
        ]);

        if (! $isMainPop) {
            $popQuery->where('id', $user->pop_id);
        }

        $pops = $popQuery->get()->map(function ($pop) {
            $due = abs($pop->subscribers()->where('balance', '<', 0)->sum('balance'));
            $pop->total_due = $due;

            return $pop;
        });

        // Zone breakdown
        $zoneQuery = Zone::query()->withCount([
            'subscribers as total_count',
            'subscribers as active_count' => fn (Builder $q) => $q->where('status', 'active'),
            'subscribers as inactive_count' => fn (Builder $q) => $q->where('status', '!=', 'active'),
        ]);

        if (! $isMainPop) {
            $zoneQuery->where('pop_id', $user->pop_id);
        }

        $zones = $zoneQuery->get();

        return [
            'activeCount' => $activeCount,
            'inactiveCount' => $inactiveCount,
            'newCount' => $newCount,
            'unauthCount' => $unauthCount,
            'totalDue' => $totalDue,
            'pops' => $pops,
            'zones' => $zones,
        ];
    }
}
