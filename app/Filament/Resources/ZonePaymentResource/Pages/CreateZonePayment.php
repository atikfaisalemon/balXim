<?php

namespace App\Filament\Resources\ZonePaymentResource\Pages;

use App\Filament\Resources\ZonePaymentResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateZonePayment extends CreateRecord
{
    protected static string $resource = ZonePaymentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['entry_by'] = Auth::user()?->name ?? 'Admin';

        return $data;
    }
}
