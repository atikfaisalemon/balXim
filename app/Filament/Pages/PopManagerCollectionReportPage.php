<?php

namespace App\Filament\Pages;

use App\Models\Pop;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class PopManagerCollectionReportPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'REPORTS';

    protected static ?string $navigationLabel = 'POP Manager Coll Summ';

    protected static ?int $navigationSort = 6;

    protected static string $view = 'filament.pages.pop-manager-collection-report-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('pop_manager_collection')) ?? false;
    }

    public function getViewData(): array
    {
        $user = Auth::user();
        $pops = Pop::with([
            'manager',
            'subscribers' => fn ($subscribers) => $subscribers->visibleTo($user)->with('payments'),
        ])->when(! $user->isMainPop(), fn ($pops) => $pops->whereIn('id', $user->operatorZone()?->customerPops()->select('id') ?? []))
            ->get();

        $rows = [];
        $grandTotal = 0;

        foreach ($pops as $pop) {
            $totalCollected = 0;
            $collectorBreakdown = [];

            foreach ($pop->subscribers as $sub) {
                foreach ($sub->payments as $payment) {
                    $amt = (float) $payment->amount;
                    $totalCollected += $amt;
                    $collector = $payment->received_by ?? 'System';
                    $collectorBreakdown[$collector] = ($collectorBreakdown[$collector] ?? 0) + $amt;
                }
            }

            $grandTotal += $totalCollected;

            if (empty($collectorBreakdown)) {
                $collectorBreakdown['None'] = 0;
            }

            foreach ($collectorBreakdown as $collector => $amt) {
                $rows[] = [
                    'manager' => $pop->manager?->name ?? ($pop->manager_name ?? 'Md. Atik Faisal'),
                    'pop' => $pop->name,
                    'received_by' => $collector,
                    'amount' => $amt,
                ];
            }
        }

        return [
            'rows' => $rows,
            'grandTotal' => $grandTotal,
        ];
    }
}
