<?php

namespace App\Filament\Resources\BankMappingResource\Pages;

use App\Filament\Resources\BankMappingResource;
use App\Models\BankMapping;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditBankMapping extends EditRecord
{
    protected static string $resource = BankMappingResource::class;

    /** @param BankMapping $record */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return BankMappingResource::saveMapping($data, $record);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
