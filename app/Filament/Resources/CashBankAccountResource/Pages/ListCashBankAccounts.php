<?php

namespace App\Filament\Resources\CashBankAccountResource\Pages;

use App\Filament\Pages\LedgerReportPage;
use App\Filament\Resources\CashBankAccountResource;
use App\Models\CashBankAccount;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListCashBankAccounts extends ListRecords
{
    protected static string $resource = CashBankAccountResource::class;

    protected function authorizeAccess(): void
    {
        abort_unless(CashBankAccountResource::canViewAny(), 403);
    }

    public function hydrate(): void
    {
        $this->authorizeAccess();
    }

    public function getView(): string
    {
        return 'filament.pages.reseller-cash-bank-list';
    }

    protected function getViewData(): array
    {
        $user = Auth::user();

        return [
            'accounts' => CashBankAccountResource::getEloquentQuery()->active()->orderBy('name')->get(),
            'withdrawable' => CashBankAccountResource::canAccessCashEntries()
                ? CashBankAccount::active()->availableTo($user, 'can_withdraw')->pluck('id')->flip()
                : collect(),
            'showCashIn' => $user->isMainPop(),
            'depositable' => CashBankAccountResource::canAccessCashIn()
                ? CashBankAccount::active()->availableTo($user, 'can_deposit')->pluck('id')->flip()
                : collect(),
            'showLedger' => LedgerReportPage::canAccess(),
        ];
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
