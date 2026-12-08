<?php

namespace App\Filament\Resources\ZoneResource\Pages;

use App\Filament\Resources\ZoneResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\Rule;

class EditZone extends EditRecord
{
    protected static string $resource = ZoneResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        unset($data['password']);

        if (! auth()->user()->hasActionPermission('view_passwords')) {
            unset($data['plain_password_hint']);
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($data['login_username'] !== $this->record->login_username) {
            validator($data, ['login_username' => ['required', Rule::unique('users', 'username')]])->validate();
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
