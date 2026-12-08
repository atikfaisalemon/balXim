@php
    $action = $tableActions[$name]->record($user);
    $label = $action->getLabel();
    $url = $action->getUrl();
    $isOwnAccount = $user->is(auth()->user());
    $showOnOwnAccount = in_array($name, ['toggleTwoFactor', 'allowedIps', 'accountHeads'], true);
@endphp

@if (($showOnOwnAccount || ! $isOwnAccount) && $action->isVisible())
    @if ($url && ($post ?? false))
        <form action="{{ $url }}" method="post">
            @csrf
            <button type="submit" class="{{ $class ?? 'maxim-user-icon' }}" title="{{ $label }}" aria-label="{{ $label }}">
                @include('filament.resources.user-resource.components.action-label', ['text' => $text ?? $label])
            </button>
        </form>
    @elseif ($url)
        <a href="{{ $url }}" class="{{ $class ?? 'maxim-user-icon' }}" title="{{ $label }}" aria-label="{{ $label }}">
            @include('filament.resources.user-resource.components.action-label', ['text' => $text ?? $label])
        </a>
    @else
        <button type="button" wire:click="mountTableAction('{{ $name }}', '{{ $user->getKey() }}')"
            class="{{ $class ?? 'maxim-user-icon' }}" title="{{ $label }}" aria-label="{{ $label }}">
            @include('filament.resources.user-resource.components.action-label', ['text' => $text ?? $label])
        </button>
    @endif
@endif
