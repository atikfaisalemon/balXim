<?php

namespace App\Filament\Resources\PopResource\Pages;

use App\Filament\Resources\PopResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;

class CreatePop extends CreateRecord
{
    protected static string $resource = PopResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['code'])) {
            $prefix = ! empty($data['customer_prefix']) ? $data['customer_prefix'] : 'POP';
            $data['code'] = strtoupper($prefix).'-'.strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 5));
        }

        if (! empty($data['manager_id']) && empty($data['manager_name'])) {
            $data['manager_name'] = User::find($data['manager_id'])?->name;
        }

        return $data;
    }
}
