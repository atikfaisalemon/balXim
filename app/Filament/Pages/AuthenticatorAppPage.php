<?php

namespace App\Filament\Pages;

use App\Filament\Resources\UserResource;
use App\Models\User;
use App\Support\AuthenticatorCode;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;

class AuthenticatorAppPage extends Page
{
    private const SETUP = 'staff_login.authenticator_setup';

    protected static ?string $navigationIcon = 'heroicon-o-device-phone-mobile';

    protected static ?string $navigationGroup = 'SETTINGS';

    protected static ?string $navigationLabel = 'Authenticator App';

    protected static ?string $title = 'Authenticator App';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.authenticator-app-page';

    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return $user->hasZoneMenuLinkPermission('authenticator_app')
            || $user->hasZoneMenuLinkPermission('change_password');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('enableAuthenticator')
                ->label('Set up authenticator')
                ->authorize(fn (): bool => static::canAccess() && ! UserResource::isStaffPreview() && auth()->user()->authenticator_secret === null)
                ->mountUsing(function (Form $form, AuthenticatorCode $codes): void {
                    session()->put(self::SETUP, [
                        'user' => auth()->id(),
                        'secret' => $codes->newSecret(),
                        'expires_at' => now()->addMinutes(10)->timestamp,
                    ]);
                    $form->fill();
                })
                ->form([
                    Placeholder::make('setup_key')
                        ->label('Setup key')
                        ->helperText('Add a time-based account in your authenticator app and enter this setup key.')
                        ->content(fn (): ?string => $this->pendingSecret()),
                    ...$this->confirmationFields(),
                ])
                ->action(function (array $data, AuthenticatorCode $codes): void {
                    if (! $this->allowVerification()) {
                        return;
                    }

                    $secret = $this->pendingSecret();
                    $step = $secret === null ? null : $codes->matchingStep($secret, $data['code']);
                    if ($step === null) {
                        Notification::make()->title('Invalid or expired setup. Start again with a fresh code.')->danger()->send();

                        return;
                    }

                    $updated = User::query()->whereKey(auth()->id())->whereNull('authenticator_secret')->update([
                        'authenticator_secret' => Crypt::encryptString($secret),
                        'last_authenticator_step' => $step,
                    ]);
                    session()->forget(self::SETUP);
                    abort_unless($updated === 1, 409);
                    RateLimiter::clear($this->rateLimitKey());
                    auth()->user()->refresh();
                    Notification::make()->title('Authenticator app enabled')->success()->send();
                }),
            Action::make('disableAuthenticator')
                ->label('Disable authenticator')
                ->color('danger')
                ->authorize(fn (): bool => static::canAccess() && ! UserResource::isStaffPreview() && auth()->user()->authenticator_secret !== null)
                ->form($this->confirmationFields())
                ->action(function (array $data, AuthenticatorCode $codes): void {
                    if (! $this->allowVerification()) {
                        return;
                    }

                    $user = auth()->user();
                    if (! $codes->consume($user, $data['code'])) {
                        Notification::make()->title('Enter a fresh authenticator code.')->danger()->send();

                        return;
                    }

                    User::query()->whereKey($user->getKey())
                        ->where('authenticator_secret', $user->getRawOriginal('authenticator_secret'))
                        ->update(['authenticator_secret' => null, 'last_authenticator_step' => null]);
                    RateLimiter::clear($this->rateLimitKey());
                    $user->refresh();
                    Notification::make()->title('Authenticator app disabled')->success()->send();
                }),
        ];
    }

    private function confirmationFields(): array
    {
        return [
            TextInput::make('password')->label('Current password')->password()->currentPassword()->required(),
            TextInput::make('code')->label('Authenticator code')->inputMode('numeric')->autocomplete('one-time-code')->rules(['digits:6'])->required(),
        ];
    }

    private function pendingSecret(): ?string
    {
        $setup = session(self::SETUP);

        return ($setup['user'] ?? null) === auth()->id() && $setup['expires_at'] > now()->timestamp
            ? $setup['secret'] : null;
    }

    private function allowVerification(): bool
    {
        if (RateLimiter::tooManyAttempts($this->rateLimitKey(), 5)) {
            Notification::make()->title('Too many attempts. Wait one minute and try again.')->danger()->send();

            return false;
        }

        RateLimiter::hit($this->rateLimitKey(), 60);

        return true;
    }

    private function rateLimitKey(): string
    {
        return 'staff-authenticator:'.auth()->id();
    }
}
