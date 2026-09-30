<?php

namespace App\Filament\Resources\CorporateCustomerResource\Pages;

use App\Filament\Resources\CorporateCustomerResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCorporateCustomer extends EditRecord
{
    protected static string $resource = CorporateCustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
