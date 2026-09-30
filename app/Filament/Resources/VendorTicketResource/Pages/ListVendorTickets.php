<?php

namespace App\Filament\Resources\VendorTicketResource\Pages;

use App\Filament\Resources\VendorTicketResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListVendorTickets extends ListRecords
{
    protected static string $resource = VendorTicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Create Vendor Ticket'),
        ];
    }
}
