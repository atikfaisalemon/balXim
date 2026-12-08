<?php

namespace App\Filament\Resources\VoucherResource\Pages;

use App\Filament\Resources\VoucherResource;
use App\Models\CashBankAccount;
use App\Models\Subscriber;
use App\Models\Zone;
use App\Services\AccountingService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CreateVoucher extends CreateRecord
{
    protected static string $resource = VoucherResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $user = Auth::user();
        if (! $user->isMainPop()) {
            $data['pop_id'] = $user->pop_id;
            $data['status'] = 'raw';
        }

        $allowed = [
            'from_account_id' => CashBankAccount::active()->availableTo($user, 'can_withdraw'),
            'to_account_id' => CashBankAccount::active()->availableTo($user, 'can_deposit'),
            'subscriber_id' => Subscriber::visibleTo($user),
            'zone_id' => Zone::visibleTo($user),
        ];

        foreach ($allowed as $field => $query) {
            if (! empty($data[$field]) && ! $query->whereKey($data[$field])->exists()) {
                throw ValidationException::withMessages(["data.{$field}" => 'The selected record is unavailable.']);
            }
        }

        if (! $user->isMainPop() && empty($data['from_account_id']) && empty($data['to_account_id'])) {
            throw ValidationException::withMessages(['data.to_account_id' => 'Select a permitted cash or bank account.']);
        }

        return app(AccountingService::class)->createVoucher($data);
    }
}
