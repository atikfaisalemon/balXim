<?php

namespace App\Filament\Resources\CorporateInvoiceResource\Pages;

use App\Filament\Resources\CorporateInvoiceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCorporateInvoices extends ListRecords
{
    protected static string $resource = CorporateInvoiceResource::class;

    protected function authorizeAccess(): void
    {
        abort_unless(CorporateInvoiceResource::canViewAny(), 403);
    }

    public function hydrate(): void
    {
        $this->authorizeAccess();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
