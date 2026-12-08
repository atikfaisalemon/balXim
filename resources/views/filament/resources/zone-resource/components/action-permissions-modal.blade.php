@php
    use App\Models\User;
    use App\Support\ZonePermissionCatalog;

    $assigned = $zone->action_permissions ?? $zone->permissions ?? [];
    $rowNumber = 0;
@endphp

<div>
    <h2 class="zone-permission-heading">
        Edit Action Permission.. for {{ $zone->name }}
    </h2>

    <div class="overflow-x-auto">
        <table class="zone-permission-table">
            <colgroup>
                <col style="width: 8.4%">
                <col style="width: 24.2%">
                <col style="width: 51.2%">
                <col style="width: 16.2%">
            </colgroup>
            <thead>
                <tr>
                    @foreach (['SL', 'Group', 'Action Name', 'Allowed'] as $label)
                        <th scope="col">{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach (ZonePermissionCatalog::ACTION_GROUPS as $group => $actions)
                    @foreach ($actions as $key => $label)
                        <tr>
                            <td>{{ ++$rowNumber }}</td>
                            <td>{{ $group }}</td>
                            <td>{{ $label }}</td>
                            <td>
                                <input
                                    type="checkbox"
                                    aria-label="{{ $label }}"
                                    @checked((bool) array_intersect($assigned, User::actionPermissionKeys($key)))
                                    wire:change="setActionPermission({{ $zone->id }}, '{{ $key }}', $event.target.checked)"
                                    wire:loading.attr="disabled"
                                    wire:target="setActionPermission"
                                />
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
</div>
