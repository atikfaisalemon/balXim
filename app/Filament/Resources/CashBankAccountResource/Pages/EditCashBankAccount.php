<?php

namespace App\Filament\Resources\CashBankAccountResource\Pages;

use App\Filament\Resources\CashBankAccountResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCashBankAccount extends EditRecord
{
    protected static string $resource = CashBankAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
