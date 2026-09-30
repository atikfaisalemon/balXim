<?php

namespace App\Filament\Resources\CorporatePackageResource\Pages;

use App\Filament\Resources\CorporatePackageResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCorporatePackages extends ListRecords
{
    protected static string $resource = CorporatePackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
