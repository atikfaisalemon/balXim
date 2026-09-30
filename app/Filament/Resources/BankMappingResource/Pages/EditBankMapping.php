<?php

namespace App\Filament\Resources\BankMappingResource\Pages;

use App\Filament\Resources\BankMappingResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditBankMapping extends EditRecord
{
    protected static string $resource = BankMappingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
