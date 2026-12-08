<x-filament-panels::page>
    <x-filament::section>
        @if (auth()->user()->authenticator_secret !== null)
            Your authenticator app is enabled. Use the code it generates when signing in.
        @else
            Set up an authenticator app to generate a verification code when signing in.
        @endif
    </x-filament::section>
</x-filament-panels::page>
