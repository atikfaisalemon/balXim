@php
    use App\Support\ZonePermissionCatalog;

    $groupIcons = [
        'ACCOUNTS' => 'fa-calculator', 'CORPORATE' => 'fa-user-tie', 'DASHBOARD' => 'fa-tachometer-alt',
        'FTTH' => 'fa-network-wired', 'HOME / SOHO' => 'fa-home', 'REPORTS' => 'fa-chart-bar',
        'SETTINGS' => 'fa-cogs', 'SMS' => 'fa-envelope', 'TICKETS' => 'fa-ticket-alt',
        'USERS' => 'fa-user-circle', 'VENDOR' => 'fa-list',
    ];
@endphp

<div>
    <h2 class="zone-permission-heading text-center">
        Edit Link Permission for {{ $zone->name }}
    </h2>

    <div class="zone-permission-groups">
        @foreach (ZonePermissionCatalog::MENU_GROUPS as $group => $links)
            <section wire:key="zone-menu-{{ $zone->id }}-{{ $loop->index }}" x-data="{ open: false }">
                <button
                    type="button"
                    class="zone-permission-group"
                    x-on:click="open = !open"
                    :aria-expanded="open.toString()"
                    aria-controls="zone-menu-items-{{ $loop->index }}"
                >
                    <i class="fa {{ $groupIcons[$group] }}" aria-hidden="true"></i>
                    <span class="zone-permission-group-label">{{ $group }}</span>
                    <i class="fa fa-chevron-down" aria-hidden="true"></i>
                </button>
                <div id="zone-menu-items-{{ $loop->index }}" x-show="open" x-cloak class="zone-permission-links">
                    @foreach ($links as $key => $label)
                        <label>
                            <input
                                type="checkbox"
                                @checked(ZonePermissionCatalog::menuLinkEnabled($zone, $key))
                                wire:change="setMenuLinkPermission({{ $zone->id }}, '{{ $key }}', $event.target.checked)"
                                wire:loading.attr="disabled"
                                wire:target="setMenuLinkPermission"
                            />
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>
