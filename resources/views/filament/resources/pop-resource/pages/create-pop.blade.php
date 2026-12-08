<x-filament-panels::page>
    @include('filament.resources.pop-resource.components.create-form', [
        'form' => $this->form,
        'submit' => 'create',
    ])
</x-filament-panels::page>
