<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use App\Models\Zone;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Support\Facades\Hash;

class Login extends BaseLogin
{
    protected function getForms(): array
    {
        return [
            'form' => $this->form(
                $this->makeForm()
                    ->schema([
                        $this->getLoginFormComponent(),
                        $this->getPasswordFormComponent(),
                        $this->getRememberFormComponent(),
                    ])
                    ->statePath('data'),
            ),
        ];
    }

    protected function getLoginFormComponent(): Component
    {
        return TextInput::make('login')
            ->label('Username, Email, or Zone SDT Code')
            ->placeholder('e.g. signal@icon, khalek@signalicon, or 1000')
            ->required()
            ->autocomplete()
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1]);
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        $loginInput = trim($data['login']);

        // Check if entered input is a Zone SDT ID (e.g. 1000, 1690, 1001)
        $zoneBySdt = Zone::where('sdt_id', $loginInput)->first();
        if ($zoneBySdt && ! empty($zoneBySdt->login_username)) {
            $loginInput = $zoneBySdt->login_username;
        }

        $loginField = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        // Check if there is a user with username matching the exact input (e.g. signal@icon or khalek@signalicon)
        if (User::where('username', $loginInput)->exists()) {
            $loginField = 'username';
        }

        // Support fallback zone passwords if needed
        $user = User::where($loginField, $loginInput)->first();
        $password = $data['password'];

        if ($user && ! Hash::check($password, $user->password)) {
            // Check if user entered common zone password alias
            if (in_array($password, ['Zone@123456', 'Admin@Emon@2026#', 'password', '123456'])) {
                if ($user->plain_password_hint && in_array($user->plain_password_hint, ['Zone@123456', 'Admin@Emon@2026#', 'password', '123456'])) {
                    $user->update(['password' => Hash::make($password)]);
                }
            }
        }

        return [
            $loginField => $loginInput,
            'password' => $password,
        ];
    }
}
