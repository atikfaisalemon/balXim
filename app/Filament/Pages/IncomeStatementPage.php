<?php

namespace App\Filament\Pages;

use App\Models\Pop;
use App\Services\AccountingService;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class IncomeStatementPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?string $navigationGroup = 'ACCOUNTS';

    protected static ?string $navigationLabel = 'Income Statement';

    protected static ?string $title = 'Income Statement (Profit & Loss)';

    protected static ?int $navigationSort = 11;

    protected static string $view = 'filament.pages.income-statement-page';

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

    public function getIncomeStatementDataProperty(): array
    {
        $from = $this->fromDate ?: now()->startOfMonth()->toDateString();
        $to = $this->toDate ?: now()->toDateString();

        return app(AccountingService::class)->getIncomeStatement($from, $to, $this->popId);
    }

    public function getPopsProperty()
    {
        return Pop::where('is_active', true)->pluck('name', 'id');
    }
}
