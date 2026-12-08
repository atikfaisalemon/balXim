<?php

namespace App\Filament\Resources\CorporateCustomerResource\Pages;

use App\Filament\Resources\CorporateCustomerResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCorporateCustomers extends ListRecords
{
    protected static string $resource = CorporateCustomerResource::class;

    protected function authorizeAccess(): void
    {
        abort_unless(CorporateCustomerResource::canViewAny(), 403);
    }

    public function hydrate(): void
    {
        $this->authorizeAccess();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Add Corporate Customer'),
        ];
    }
}
