<?php

namespace App\Filament\Pages;

use App\Models\Pop;
use App\Services\AccountingService;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class BalanceSheetPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-scale';

    protected static ?string $navigationGroup = 'ACCOUNTS';

    protected static ?string $navigationLabel = 'Balance Sheet';

    protected static ?string $title = 'Balance Sheet Statement';

    protected static ?int $navigationSort = 10;

    protected static string $view = 'filament.pages.balance-sheet-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('ledgers')) ?? false;
    }

    public ?string $startDate = null;

    public ?string $endDate = null;

    public ?int $popId = null;

    public function mount(): void
    {
        $this->startDate = now()->startOfMonth()->toDateString();
        $this->endDate = now()->endOfDay()->toDateString();

        $user = Auth::user();
        if ($user && ! $user->isMainPop()) {
            $this->popId = $user->pop_id;
        }
    }

    public function getBalanceSheetDataProperty(): array
    {
        $d1 = $this->startDate ?: now()->startOfMonth()->toDateString();
        $d2 = $this->endDate ?: now()->toDateString();

        return app(AccountingService::class)->getBalanceSheet($d1, $d2, $this->popId);
    }

    public function getPopsProperty()
    {
        return Pop::where('is_active', true)->pluck('name', 'id');
    }
}
