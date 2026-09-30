<?php

namespace App\Filament\Resources\DistributionBoxResource\Pages;

use App\Filament\Resources\DistributionBoxResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListDistributionBoxes extends ListRecords
{
    protected static string $resource = DistributionBoxResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Add New Box / Splitter'),
        ];
    }
}
