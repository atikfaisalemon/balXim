<?php

namespace App\Filament\Resources\ChequeRecordResource\Pages;

use App\Filament\Resources\ChequeRecordResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditChequeRecord extends EditRecord
{
    protected static string $resource = ChequeRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
