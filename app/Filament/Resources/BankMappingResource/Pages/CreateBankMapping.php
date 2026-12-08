<?php

namespace App\Filament\Resources\BankMappingResource\Pages;

use App\Filament\Resources\BankMappingResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateBankMapping extends CreateRecord
{
    protected static string $resource = BankMappingResource::class;

    protected static ?string $title = 'Assign Bank/Cash';

    protected function handleRecordCreation(array $data): Model
    {
        return BankMappingResource::saveMapping($data);
    }

    protected function getRedirectUrl(): string
    {
        return BankMappingResource::getUrl('index');
    }
}
