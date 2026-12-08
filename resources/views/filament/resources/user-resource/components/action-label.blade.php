@if (isset($icon))
    @include('filament.resources.user-resource.components.icon')
@else
    {{ $text }}
@endif
