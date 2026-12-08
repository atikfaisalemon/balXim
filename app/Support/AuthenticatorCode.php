<?php

namespace App\Support;

use App\Models\User;

class AuthenticatorCode
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function newSecret(): string
    {
        $secret = '';

        foreach (str_split(random_bytes(32)) as $byte) {
            $secret .= self::ALPHABET[ord($byte) & 31];
        }

        return $secret;
    }

    public function matchingStep(#[\SensitiveParameter] string $secret, #[\SensitiveParameter] string $code): ?int
    {
        if (! preg_match('/^[0-9]{6}$/D', $code)) {
            return null;
        }

        $bits = '';
        foreach (str_split($secret) as $character) {
            $position = strpos(self::ALPHABET, $character);
            if ($position === false) {
                return null;
            }
            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }
        $key = implode('', array_map(fn (string $byte): string => chr(bindec($byte)), str_split($bits, 8)));
        $currentStep = intdiv(now()->timestamp, 30);

        foreach ([$currentStep, $currentStep - 1, $currentStep + 1] as $step) {
            $digest = hash_hmac('sha1', pack('J', $step), $key, true);
            $offset = ord($digest[19]) & 15;
            $number = unpack('N', substr($digest, $offset, 4))[1] & 0x7FFFFFFF;

            if (hash_equals(sprintf('%06d', $number % 1_000_000), $code)) {
                return $step;
            }
        }

        return null;
    }

    public function consume(User $user, #[\SensitiveParameter] string $code): bool
    {
        $secret = $user->authenticator_secret;
        $step = $secret === null ? null : $this->matchingStep($secret, $code);

        return $step !== null && User::query()->whereKey($user->getKey())
            ->where('authenticator_secret', $user->getRawOriginal('authenticator_secret'))
            ->where(fn ($users) => $users->whereNull('last_authenticator_step')->orWhere('last_authenticator_step', '<', $step))
            ->update(['last_authenticator_step' => $step]) === 1;
    }
}
