<?php

namespace App\Filament\Resources\ChequeRecordResource\Pages;

use App\Filament\Resources\ChequeRecordResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListChequeRecords extends ListRecords
{
    protected static string $resource = ChequeRecordResource::class;

    protected function authorizeAccess(): void
    {
        abort_unless(ChequeRecordResource::canViewAny(), 403);
    }

    public function hydrate(): void
    {
        $this->authorizeAccess();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('New Cheque Entry'),
        ];
    }
}
