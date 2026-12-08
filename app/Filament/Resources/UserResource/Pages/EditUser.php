<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $assignable = [
            'menu_permissions' => UserResource::assignableMenuPermissions(),
            'action_permissions' => UserResource::assignableActionPermissions(),
            'account_heads' => UserResource::assignableAccountHeads(),
        ];

        foreach ($assignable as $field => $options) {
            if (isset($data[$field])) {
                $data[$field] = array_values(array_intersect($data[$field], array_keys($options)));
            }
        }

        if (isset($data['role']) && $data['role'] !== $this->getRecord()->role) {
            abort_unless(UserResource::canSetStaffPermission($this->getRecord(), 'edit_role'), 403);
            $data = array_replace($data, UserResource::assignableRoleDefaults($data['role']));
        }

        if (isset($data['password'])) {
            $data['plain_password_hint'] = UserResource::canRevealStaffPassword($this->getRecord()) ? $data['password'] : null;
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
