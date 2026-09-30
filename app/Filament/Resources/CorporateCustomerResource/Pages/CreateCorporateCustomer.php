<?php

namespace App\Filament\Resources\CorporateCustomerResource\Pages;

use App\Filament\Resources\CorporateCustomerResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCorporateCustomer extends CreateRecord
{
    protected static string $resource = CorporateCustomerResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['is_corporate'] = true;
        if (empty($data['status'])) {
            $data['status'] = 'active';
        }

        return $data;
    }
}
