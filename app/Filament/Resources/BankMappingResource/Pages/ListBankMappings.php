<?php

namespace App\Filament\Resources\BankMappingResource\Pages;

use App\Filament\Resources\BankMappingResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListBankMappings extends ListRecords
{
    protected static string $resource = BankMappingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Assign Bank/Cash to User'),
        ];
    }
}
