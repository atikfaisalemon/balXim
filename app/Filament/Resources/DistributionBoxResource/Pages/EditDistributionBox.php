<?php

namespace App\Filament\Resources\DistributionBoxResource\Pages;

use App\Filament\Resources\DistributionBoxResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDistributionBox extends EditRecord
{
    protected static string $resource = DistributionBoxResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
