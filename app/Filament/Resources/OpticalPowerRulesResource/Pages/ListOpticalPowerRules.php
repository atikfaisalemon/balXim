<?php

namespace App\Filament\Resources\OpticalPowerRulesResource\Pages;

use App\Filament\Resources\OpticalPowerRulesResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListOpticalPowerRules extends ListRecords
{
    protected static string $resource = OpticalPowerRulesResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
