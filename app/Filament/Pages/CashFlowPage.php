<?php

namespace App\Filament\Pages;

use App\Models\Pop;
use App\Services\AccountingService;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class CashFlowPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static ?string $navigationGroup = 'ACCOUNTS';

    protected static ?string $navigationLabel = 'Cash Flow';

    protected static ?string $title = 'Cash Flow Statement';

    protected static ?int $navigationSort = 8;

    protected static string $view = 'filament.pages.cash-flow-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('ledgers')) ?? false;
    }

    public ?string $fromDate = null;

    public ?string $toDate = null;

    public ?int $popId = null;

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->endOfDay()->toDateString();

        $user = Auth::user();
        if ($user && ! $user->isMainPop()) {
            $this->popId = $user->pop_id;
        }
    }

    public function getCashFlowDataProperty(): array
    {
        $from = $this->fromDate ?: now()->startOfMonth()->toDateString();
        $to = $this->toDate ?: now()->toDateString();

        return app(AccountingService::class)->getCashFlow($from, $to, $this->popId);
    }

    public function getPopsProperty()
    {
        return Pop::where('is_active', true)->pluck('name', 'id');
    }
}
