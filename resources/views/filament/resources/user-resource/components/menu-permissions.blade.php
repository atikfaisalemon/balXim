@php
    $staff = $getRecord();
    $options = $getOptions();
    $referenceGroups = \App\Support\StaffMenuAccess::STAFF_MENU_GROUPS;
    $menuGroups = $referenceGroups + [
        'Additional menus' => array_diff_key($options, array_merge(...array_values($referenceGroups))),
    ];
    $icons = [
        'ACCOUNTS' => 'heroicon-o-calculator',
        'DASHBOARD' => 'heroicon-o-chart-pie',
        'HOME / SOHO' => 'heroicon-o-home',
        'REPORTS' => 'heroicon-o-chart-bar',
        'SDT / ZONE' => 'heroicon-o-user-group',
        'SETTINGS' => 'heroicon-o-cog-6-tooth',
        'TICKETS' => 'heroicon-o-ticket',
        'USERS' => 'heroicon-o-user-circle',
        'Additional menus' => 'heroicon-o-squares-plus',
    ];
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div class="staff-menu-permissions mx-auto">
        @foreach ($menuGroups as $group => $links)
            @php($rows = array_intersect_key($links, $options + ['logout' => 'Logout']))
            @continue($rows === [])

            <details wire:ignore.self wire:key="staff-menu-{{ $staff->getKey() }}-{{ $loop->iteration }}">
                <summary>
                    <x-filament::icon :icon="$icons[$group]" class="h-5 w-5" />
                    <span>{{ $group }}</span>
                    <x-filament::icon icon="heroicon-m-chevron-down" class="staff-menu-chevron h-4 w-4" />
                </summary>

                @foreach ($rows as $link => $label)
                    @php($allowed = $link === 'logout' || $staff->hasZoneMenuLinkPermission($link, $link === 'online_customers' && $staff->hasZoneMenuLinkPermission('list_customers')))
                    <label class="staff-menu-option" wire:key="staff-menu-link-{{ $staff->getKey() }}-{{ $link }}">
                        <x-filament::input.checkbox
                            :checked="$allowed"
                            :disabled="$link === 'logout'"
                            wire:change="setStaffMenuLinkPermission('{{ $link }}', $event.target.checked)"
                            wire:loading.attr="disabled"
                            wire:target="setStaffMenuLinkPermission"
                        />
                        <span>{{ $label }}</span>
                        @if ($link === 'logout')
                            <span class="staff-menu-note">Always available</span>
                        @endif
                    </label>
                @endforeach
            </details>
        @endforeach
    </div>
</x-dynamic-component>
