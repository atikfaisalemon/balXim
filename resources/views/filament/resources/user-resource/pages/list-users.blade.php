<x-filament-panels::page class="maxim-user-list">
    @include('filament.resources.user-resource.components.list-styles')

    @php
        $tableActions = $this->getTable()->getFlatActions();
        $records = $this->teams ? $this->getTeams() : $this->getTableRecords();
        $pageName = $records->getPageName();
        $roles = \App\Filament\Resources\UserResource::staffRoles();
        $showStaffDetails = \App\Filament\Resources\UserResource::canManageStaff('user_edit_staff');
        $firstColumns = [
            'name' => ['Name', 92], 'username' => ['Username', 130], 'role' => ['ROLE', 80],
            'status' => ['Status', 81], 'mobile' => ['Mobile', 99], 'email' => ['Email', 174],
            'two_factor_enabled' => ['2-FA', 121], 'department' => ['Dept', 70],
            'designation' => ['Desig', 76], 'telegram_id' => ['Telegram', 99], 'salary' => ['Salary', 80],
            'address' => ['Address', 276], 'password' => ['Pass', 72], 'cash_group' => ['Grp', 63],
            'ip_access' => ['IP', 53],
        ];
        if (! $showStaffDetails) {
            unset($firstColumns['salary'], $firstColumns['ip_access']);
        }

        $rowActions = [
            'edit' => 'user-edit', 'menuPermissions' => 'plus-square', 'actionPermissions' => 'plus',
            'accountHeads' => 'book', 'changeRole' => 'user', 'mrBook' => 'money-check',
        ];
        $lastColumns = [
            'edit' => ['', 46], 'menuPermissions' => ['', 39], 'actionPermissions' => ['', 39],
            'accountHeads' => ['', 39], 'changeRole' => ['', 39], 'mrBook' => ['', 46],
            'toggleStatus' => ['', 100], 'loginAsUser' => ['', 66], 'copySettings' => ['Copy', 72],
            'created_at' => ['Created', 91], 'creator.name' => ['Created By', 110],
        ];
        $columns = $this->teams
            ? ['team' => ['Team', 170], 'member' => ['Member', 170], 'remove' => ['', 75]]
            : [...$firstColumns, ...$lastColumns];
    @endphp

    <div class="maxim-user-content">
        <h1>{{ $this->teams ? 'Teams' : 'User List' }}</h1>

        @if ($this->teams)
            <div class="maxim-user-filters">
                <button type="button" class="maxim-user-btn" wire:click="mountAction('assignTeam')">
                    <i class="fas fa-user-plus" aria-hidden="true"></i> Assign user to team
                </button>
                <button type="button" class="maxim-user-btn" wire:click="mountAction('addTeam')">Add Team</button>
                <a class="maxim-user-link" href="{{ static::getUrl() }}">User List</a>
            </div>
        @else
            <div class="maxim-user-filters">
                <label>Role
                    <select aria-label="Role" wire:model.live="tableFilters.role.value">
                        <option value=""></option>
                        @foreach ($roles as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Status
                    <select aria-label="Status" wire:model.live="tableFilters.status.value">
                        <option value="active">Active</option>
                        <option value="deactivated">Deactivated</option>
                    </select>
                </label>
                @if ($this->getAction('roleMenus')->isVisible())
                    <button type="button" wire:click="mountAction('roleMenus')">
                        @include('filament.resources.user-resource.components.icon', ['icon' => 'plus-square']) Menu/Link to Role
                    </button>
                @endif
                @if ($this->getAction('roleActions')->isVisible())
                    <button type="button" wire:click="mountAction('roleActions')">
                        @include('filament.resources.user-resource.components.icon', ['icon' => 'plus']) Action permission to Role
                    </button>
                @endif
                @if ($this->canManageGroups())
                    <a href="{{ static::getUrl(['teams' => true]) }}">
                        @include('filament.resources.user-resource.components.icon', ['icon' => 'users']) Teams
                    </a>
                @endif
            </div>
        @endif

        <div class="maxim-user-toolbar">
            <label>Show
                <select aria-label="Show entries" wire:model.live="tableRecordsPerPage">
                    @foreach ([25, 50, 100] as $size)
                        <option value="{{ $size }}">{{ $size }}</option>
                    @endforeach
                </select>
                entries
            </label>
            <label>Search:
                <input type="search" wire:model.live.debounce.350ms="{{ $this->teams ? 'teamSearch' : 'tableSearch' }}">
            </label>
        </div>

        <div class="maxim-user-scroll" tabindex="0" aria-label="{{ $this->teams ? 'Team members' : 'User list table' }}">
            <table>
                <thead>
                    <tr>
                        @foreach ($columns as $key => [$label, $width])
                            @php
                                $sortable = ! $this->teams && isset($this->getTable()->getColumns()[$key]);
                                $sorted = $sortable && $key === ($this->getTableSortColumn() ?? 'mobile');
                                $direction = $this->getTableSortDirection() ?? 'desc';
                            @endphp
                            <th scope="col" style="min-width: {{ $width }}px"
                                @if ($sorted) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
                                @if ($sortable)
                                    <button type="button" wire:click="sortTable('{{ $key }}')">{{ $label }}</button>
                                @else
                                    {{ $label }}
                                @endif
                                <span class="maxim-user-sort" aria-hidden="true"><span>↑</span><span>↓</span></span>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @if ($this->teams)
                        @forelse ($records as $team)
                            <tr wire:key="team-{{ $team->id }}-{{ $team->member_id }}">
                                <td>{{ $team->name }}</td>
                                <td>{{ $team->member_name }}</td>
                                <td>
                                    @if ($team->member_id)
                                        <button type="button" class="maxim-user-icon" title="Remove team member" aria-label="Remove team member"
                                            wire:click="mountAction('removeTeamMember', { team: {{ $team->id }}, member: {{ $team->member_id }} })">
                                            <i class="fas fa-trash" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="maxim-user-empty">No data available in table</td></tr>
                        @endforelse
                    @else
                        @forelse ($records as $user)
                            <tr wire:key="{{ $this->getId() }}.table.records.{{ $this->getTableRecordKey($user) }}">
                                <td>
                                    @if (\App\Filament\Resources\UserResource::canView($user))
                                        <a class="maxim-user-name" href="{{ \App\Filament\Resources\UserResource::getUrl('view', ['record' => $user]) }}">{{ $user->name }}</a>
                                    @else
                                        {{ $user->name }}
                                    @endif
                                </td>
                                <td>{{ $user->username }}</td>
                                <td>{{ $roles[$user->role] ?? ($user->role === 'admin' ? '' : $user->role) }}</td>
                                <td>{{ ucfirst($user->status) }}</td>
                                <td>{{ $user->mobile }}</td>
                                <td>{{ $user->email }}</td>
                                <td>
                                    @include('filament.resources.user-resource.components.row-action', ['name' => 'toggleTwoFactor', 'class' => 'maxim-user-2fa'.($user->usesTwoFactorAuthentication() ? ' is-on' : '')])
                                    @if ($tableActions['toggleTwoFactor']->isHidden())
                                        <span class="maxim-user-2fa{{ $user->usesTwoFactorAuthentication() ? ' is-on' : '' }}">2-FA {{ $user->usesTwoFactorAuthentication() ? 'ON' : 'OFF' }}</span>
                                    @endif
                                </td>
                                <td>{{ $user->department }}</td>
                                <td>{{ $user->designation }}</td>
                                <td>
                                    {{ $user->telegram_id }}
                                    @include('filament.resources.user-resource.components.row-action', ['name' => 'linkTelegram', 'icon' => 'plus', 'class' => 'maxim-user-telegram'])
                                </td>
                                @if ($showStaffDetails)
                                    <td>{{ number_format((float) $user->salary, ((float) $user->salary * 10 === floor((float) $user->salary * 10)) ? 1 : 2, '.', '') }}</td>
                                @endif
                                <td>{{ $user->address }}</td>
                                <td>
                                    @include('filament.resources.user-resource.components.row-action', ['name' => 'resetPassword', 'icon' => 'key', 'class' => 'maxim-user-icon maxim-user-password'])
                                    @include('filament.resources.user-resource.components.row-action', ['name' => 'viewPassword', 'icon' => 'eye', 'class' => 'maxim-user-icon maxim-user-password'])
                                </td>
                                <td>{{ $user->cash_group }}</td>
                                @if ($showStaffDetails)
                                    <td>
                                        @php($ipLabel = empty($user->allowed_ips) ? 'open' : 'restricted')
                                        @include('filament.resources.user-resource.components.row-action', ['name' => 'allowedIps', 'text' => $ipLabel, 'class' => 'maxim-user-name'])
                                        @if ($tableActions['allowedIps']->isHidden())
                                            {{ $ipLabel }}
                                        @endif
                                    </td>
                                @endif
                                @foreach ($rowActions as $actionName => $actionIcon)
                                    <td>@include('filament.resources.user-resource.components.row-action', ['name' => $actionName, 'icon' => $actionIcon])</td>
                                @endforeach
                                <td>@include('filament.resources.user-resource.components.row-action', ['name' => 'toggleStatus', 'class' => 'maxim-user-btn'])</td>
                                <td>@include('filament.resources.user-resource.components.row-action', ['name' => 'loginAsUser', 'class' => 'maxim-user-btn', 'post' => true])</td>
                                <td>@include('filament.resources.user-resource.components.row-action', ['name' => 'copySettings', 'icon' => 'copy', 'class' => 'maxim-user-btn maxim-user-copy'])</td>
                                <td>{{ $user->created_at?->toDateString() }}</td>
                                <td>{{ $user->creator?->name ?? 'N/A' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($columns) }}" class="maxim-user-empty">No data available in table</td></tr>
                        @endforelse
                    @endif
                </tbody>
            </table>
        </div>

        <div class="maxim-user-footer">
            <span role="status">Showing {{ $records->firstItem() ?? 0 }} to {{ $records->lastItem() ?? 0 }} of {{ $records->total() }} entries</span>
            <nav aria-label="Pagination">
                <button type="button" wire:click="previousPage('{{ $pageName }}')" @disabled($records->onFirstPage())>Previous</button>
                @if ($records->total())
                    @for ($page = max(1, $records->currentPage() - 2); $page <= min($records->lastPage(), $records->currentPage() + 2); $page++)
                        <button type="button" wire:click="gotoPage({{ $page }}, '{{ $pageName }}')"
                            @if ($page === $records->currentPage()) aria-current="page" @endif>{{ $page }}</button>
                    @endfor
                @endif
                <button type="button" wire:click="nextPage('{{ $pageName }}')" @disabled(! $records->hasMorePages())>Next</button>
            </nav>
        </div>

    </div>

    <x-filament-actions::modals />
</x-filament-panels::page>
