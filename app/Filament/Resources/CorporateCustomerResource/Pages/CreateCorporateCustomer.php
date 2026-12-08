<?php

namespace App\Filament\Resources\CorporateCustomerResource\Pages;

use App\Filament\Resources\CorporateCustomerResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateCorporateCustomer extends CreateRecord
{
    protected static string $resource = CorporateCustomerResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['is_corporate'] = true;

        $user = Auth::user();
        if (! $user->isMainPop()) {
            $data['pop_id'] = $user->pop_id;
            $data['zone_id'] = $user->operatorZone()?->id;
            $data['router_id'] = $user->pop?->router_id;
        }

        if (empty($data['status'])) {
            $data['status'] = 'active';
        }

        return $data;
    }
}
