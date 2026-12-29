<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Support\StaffRolePermissions;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Form;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected static ?string $title = 'Add User';

    public function form(Form $form): Form
    {
        return parent::form($form)->schema([
            Wizard::make(UserResource::staffCreationSteps())
                ->submitAction($this->getSubmitFormAction())
                ->cancelAction($this->getCancelFormAction()),
        ])->columns(1);
    }

    public function getFormActions(): array
    {
        return [];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = Auth::user();
        $data['created_by'] = $user->id;

        $rolePermissions = StaffRolePermissions::forRole($user, $data['role']);
        $assignable = [
            'menu_permissions' => UserResource::assignableMenuPermissions(),
            'action_permissions' => UserResource::assignableActionPermissions(),
        ];

        foreach ($assignable as $attribute => $options) {
            $permissions = $data[$attribute] ?? $rolePermissions[$attribute];
            $data[$attribute] = array_values(array_intersect($permissions, array_keys($options)));
        }

        if ($user->hasActionPermission('view_passwords')) {
            $data['plain_password_hint'] = $data['password'];
        }

        if (! $user->isMainPop()) {
            $zone = $user->operatorZone();
            $data['pop_id'] = $zone?->pop_id ?? $user->pop_id;
            $data['reseller_staff'] = true;
            $data['staff_zone_id'] = $zone?->id;
            $data['account_heads'] = [];
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
