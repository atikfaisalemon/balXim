<?php

namespace App\Filament\Resources\ChequeRecordResource\Pages;

use App\Filament\Resources\ChequeRecordResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListChequeRecords extends ListRecords
{
    protected static string $resource = ChequeRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('New Cheque Entry'),
        ];
    }
}
