@php
    $options = $getOptions();
    $statePath = $getStatePath();
    $referenceRows = [];

    foreach ($permissionGroups as $group => $permissions) {
        foreach ($permissions as $permission => $label) {
            $referenceRows[$permission] = [$group, $label];
        }
    }

    $additionalRows = [];

    foreach (array_diff_key($options, $referenceRows) as $permission => $label) {
        $parts = explode(' - ', $label, 2);
        $additionalRows[$permission] = count($parts) === 2 ? $parts : ['General', $label];
    }
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div class="staff-action-permissions overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr>
                    <th scope="col">SL</th>
                    <th scope="col">Group</th>
                    <th scope="col">Action Name</th>
                    <th scope="col">Allowed</th>
                </tr>
            </thead>
            @foreach ([$referenceRows, $additionalRows] as $rows)
                @continue($rows === [])

                <tbody>
                    @if (! $loop->first)
                        <tr><th colspan="4" scope="rowgroup">Additional Signal Icon permissions</th></tr>
                    @endif

                    @foreach ($rows as $permission => [$group, $label])
                        @continue(! array_key_exists($permission, $options))

                        <tr wire:key="{{ $statePath }}.{{ $permission }}">
                            <td>{{ $loop->iteration + ($loop->parent->first ? 0 : count($referenceRows)) }}</td>
                            <td>{{ $group }}</td>
                            <th scope="row">{{ $label }}</th>
                            <td>
                                <x-filament::input.checkbox
                                    :value="$permission"
                                    :aria-label="$label"
                                    :attributes="new \Illuminate\View\ComponentAttributeBag([
                                        $applyStateBindingModifiers('wire:model') => $statePath,
                                        'wire:loading.attr' => 'disabled',
                                    ])"
                                />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            @endforeach
        </table>
    </div>
</x-dynamic-component>
