<?php

namespace App\Filament\Resources\PaymentResource\Pages;

use App\Filament\Resources\PaymentResource;
use App\Models\Invoice;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CreatePayment extends CreateRecord
{
    protected static string $resource = PaymentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = Auth::user();
        $invoice = Invoice::query()->whereHas('subscriber', fn ($subscriber) => $subscriber->visibleTo($user))
            ->where('subscriber_id', $data['subscriber_id'])->find($data['invoice_id']);

        if (! $invoice) {
            throw ValidationException::withMessages(['data.invoice_id' => 'Select an invoice belonging to this customer.']);
        }

        if (! $user->isMainPop()) {
            $data['received_by'] = $user->name;
            $data['collector_id'] = $user->id;
        }

        return $data;
    }
}
