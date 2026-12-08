<?php

namespace App\Filament\Resources\VendorBillResource\Pages;

use App\Filament\Resources\VendorBillResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListVendorBills extends ListRecords
{
    protected static string $resource = VendorBillResource::class;

    protected static ?string $title = 'Bill List';

    protected function authorizeAccess(): void
    {
        abort_unless(VendorBillResource::canViewAny(), 403);
    }

    public function hydrate(): void
    {
        $this->authorizeAccess();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('New Bill Entry'),
        ];
    }
}
