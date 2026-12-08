<?php

namespace App\Filament\Pages;

use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ChangePasswordPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationGroup = 'SETTINGS';

    protected static ?string $navigationLabel = 'Change Password';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.change-password-page';

    public static function shouldRegisterNavigation(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if ($user->isMainPop()) {
            return true;
        }

        return $user->hasZoneMenuLinkPermission('change_password');
    }

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Update Account Password')
                    ->description('Ensure your account is using a secure password to prevent unauthorized access.')
                    ->schema([
                        Forms\Components\TextInput::make('current_password')
                            ->label('Current Password *')
                            ->password()
                            ->revealable()
                            ->required()
                            ->currentPassword(),
                        Forms\Components\TextInput::make('new_password')
                            ->label('New Password *')
                            ->password()
                            ->revealable()
                            ->required()
                            ->rule(Password::default()),
                        Forms\Components\TextInput::make('new_password_confirmation')
                            ->label('Confirm New Password *')
                            ->password()
                            ->revealable()
                            ->required()
                            ->same('new_password'),
                    ])->columns(1),
            ])
            ->statePath('data');
    }

    public function submit(): void
    {
        $state = $this->form->getState();
        $user = Auth::user();

        $user->update([
            'password' => Hash::make($state['new_password']),
            'plain_password_hint' => $state['new_password'],
        ]);

        $this->form->fill();

        Notification::make()
            ->title('Password Updated Successfully')
            ->success()
            ->send();
    }
}
