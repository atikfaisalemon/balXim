<?php

namespace App\Filament\Resources\CashBankAccountResource\Pages;

use App\Filament\Resources\CashBankAccountResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCashBankAccounts extends ListRecords
{
    protected static string $resource = CashBankAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('New Cash/Bank Account'),
        ];
    }
}
