<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use App\Models\Zone;
use App\Support\AuthenticatorCode;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Facades\Filament;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class Login extends BaseLogin
{
    private const TWO_FACTOR_CHALLENGE = 'staff_login.two_factor_challenge';

    public static function canSendVerificationCode(): bool
    {
        return ! in_array(config('mail.mailers.'.config('mail.default').'.transport'), [null, 'log', 'array'], true)
            || app()->environment('testing');
    }

    public function getHeading(): string
    {
        return 'Sign in to Signal Icon';
    }

    public function mount(): void
    {
        $user = Filament::auth()->user();
        if ($user instanceof User) {
            $this->redirectRoute('filament.'.$user->assignedPanelId().'.pages.dashboard');

            return;
        }

        $this->form->fill();
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();
        $guard = Filament::auth();
        $challengeSent = false;
        $authenticated = $guard->attemptWhen($this->getCredentialsFromFormData($data), function (User $user) use ($data, &$challengeSent): bool {
            if (! $user->canAccessPanel(Filament::getPanel($user->assignedPanelId())) || ! $user->isIpAllowed(request()->ip())) {
                return false;
            }

            if (! $user->usesTwoFactorAuthentication()) {
                return true;
            }

            $challengeSent = ! $this->verifyTwoFactor($user, $data['verification_code'] ?? null);

            return ! $challengeSent;
        }, $data['remember'] ?? false);

        if ($challengeSent) {
            return null;
        }

        if (! $authenticated) {
            $this->throwFailureValidationException();
        }

        $panel = Filament::getPanel($guard->user()->assignedPanelId());
        $session = session();
        $session->forget(self::TWO_FACTOR_CHALLENGE);
        $session->forget(['impersonated_from_admin_id', 'impersonated_zone_id', 'impersonated_zone_name', 'impersonated_from_staff_id']);
        $intended = $session->get('url.intended');
        $dashboard = $panel->route('pages.dashboard');
        if ($intended !== $dashboard && (! is_string($intended) || ! str_starts_with($intended, $dashboard.'/'))) {
            $session->put('url.intended', $dashboard);
        }

        $session->regenerate();
        Filament::setCurrentPanel($panel);

        return app(LoginResponse::class);
    }

    private function verifyTwoFactor(User $user, ?string $code): bool
    {
        $session = session();
        $challenge = $session->get(self::TWO_FACTOR_CHALLENGE);
        $identity = hash('sha256', $user->getKey().'|'.$user->email.'|'.$user->password);

        if ($user->authenticator_secret !== null) {
            if (($challenge['identity'] ?? null) !== $identity || ($challenge['method'] ?? null) !== 'app' || $challenge['expires_at'] <= now()->timestamp) {
                $session->put(self::TWO_FACTOR_CHALLENGE, [
                    'identity' => $identity,
                    'method' => 'app',
                    'expires_at' => now()->addMinutes(5)->timestamp,
                ]);
                $this->data['verification_code'] = null;

                return false;
            }

            if ($code === null || ! app(AuthenticatorCode::class)->consume($user, $code)) {
                throw ValidationException::withMessages(['data.verification_code' => 'Enter a fresh code from your authenticator app.']);
            }

            return true;
        }

        if (($challenge['identity'] ?? null) === $identity && isset($challenge['digest']) && $challenge['expires_at'] > now()->timestamp) {
            if ($code === null || ! hash_equals($challenge['digest'], $this->codeDigest($code))) {
                throw ValidationException::withMessages([
                    'data.verification_code' => 'Enter the verification code sent to your email.',
                ]);
            }

            $session->forget(self::TWO_FACTOR_CHALLENGE);

            return true;
        }

        if (! self::canSendVerificationCode()) {
            throw ValidationException::withMessages([
                'data.login' => 'Verification email delivery is unavailable. Contact your administrator.',
            ]);
        }

        $code = (string) random_int(100000, 999999);
        try {
            Mail::raw("Your Signal Icon sign-in code is {$code}. It expires in five minutes.", function ($message) use ($user): void {
                $message->to($user->email)->subject('Signal Icon sign-in code');
            });
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'data.login' => 'The verification email could not be sent. Please try again.',
            ]);
        }

        $session->put(self::TWO_FACTOR_CHALLENGE, [
            'identity' => $identity,
            'digest' => $this->codeDigest($code),
            'expires_at' => now()->addMinutes(5)->timestamp,
        ]);
        $this->data['verification_code'] = null;

        return false;
    }

    private function codeDigest(string $code): string
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }

    protected function getForms(): array
    {
        return [
            'form' => $this->form(
                $this->makeForm()
                    ->schema([
                        $this->getLoginFormComponent(),
                        $this->getPasswordFormComponent(),
                        TextInput::make('verification_code')
                            ->label('Verification code')
                            ->helperText(fn (): string => session(self::TWO_FACTOR_CHALLENGE.'.method') === 'app'
                                ? 'Enter the six-digit code from your authenticator app.'
                                : 'Enter the six-digit code sent to your email.')
                            ->autocomplete('one-time-code')
                            ->inputMode('numeric')
                            ->rule('digits:6')
                            ->visible(fn (): bool => session()->has(self::TWO_FACTOR_CHALLENGE)),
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
            ->placeholder('Enter your Main or Zone login')
            ->required()
            ->autocomplete()
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1]);
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        $loginInput = trim($data['login']);

        $loginField = 'username';
        if (! User::where('username', $loginInput)->exists()) {
            $zoneUsername = Zone::where('sdt_id', $loginInput)->value('login_username');
            if (filled($zoneUsername)) {
                $loginInput = $zoneUsername;
            } elseif (filter_var($loginInput, FILTER_VALIDATE_EMAIL)) {
                $loginField = 'email';
            }
        }

        return [
            $loginField => $loginInput,
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.login' => __('filament-panels::pages/auth/login.messages.failed'),
        ]);
    }
}
