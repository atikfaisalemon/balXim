<?php

namespace App\Filament\Resources\CashBankAccountResource\Pages;

use App\Filament\Resources\CashBankAccountResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateCashBankAccount extends CreateRecord
{
    protected static string $resource = CashBankAccountResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = Auth::user();
        $data['is_default'] = false;

        if (! $user->isMainPop()) {
            $zone = $user->operatorZone();
            $data['user_id'] = $user->id;
            $data['zone_id'] = $zone?->id;
            $data['pop_id'] = $data['pop_id'] ?? $zone?->pop_id ?? $user->pop_id;
        } else {
            $data['zone_id'] = null;
        }

        return $data;
    }
}
