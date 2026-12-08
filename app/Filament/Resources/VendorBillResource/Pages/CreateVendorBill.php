<?php

namespace App\Filament\Resources\VendorBillResource\Pages;

use App\Filament\Resources\VendorBillResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateVendorBill extends CreateRecord
{
    protected static string $resource = VendorBillResource::class;

    protected static ?string $title = 'Invoice Entry';

    protected static bool $canCreateAnother = false;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('billList')
                ->label('Bill List')
                ->icon('heroicon-o-list-bullet')
                ->url(VendorBillResource::getUrl()),
        ];
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Submit');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = Auth::user();
        $data['created_by'] = $user->id;

        if (! $user->isMainPop()) {
            $data['pop_id'] = $user->pop_id;
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return VendorBillResource::getUrl();
    }
}
