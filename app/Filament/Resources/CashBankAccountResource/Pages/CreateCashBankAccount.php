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
        if (! $user->isMainPop()) {
            $data['user_id'] = $user->id;
        }

        return $data;
    }
}
